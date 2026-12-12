<?php

declare(strict_types=1);

/*
 * This file is part of the EcommitCrudBundle package.
 *
 * (c) E-commit <contact@e-commit.fr>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace Ecommit\CrudBundle\Form\Filter;

use Ecommit\CrudBundle\Crud\SearchFormBuilder;
use Symfony\Component\Form\Extension\Core\Type\DateTimeType;
use Symfony\Component\Form\Extension\Core\Type\DateType;
use Symfony\Component\OptionsResolver\Exception\InvalidOptionsException;
use Symfony\Component\OptionsResolver\Options;
use Symfony\Component\OptionsResolver\OptionsResolver;

/**
 * @phpstan-type DateFilterOptions array{
 *     comparator: Comparator,
 *     precision?: DatePrecision,
 * }
 * @phpstan-type DateFilterResolvedOptions array{
 *     comparator: Comparator,
 *     precision: DatePrecision,
 *     ...<string, mixed>
 * }
 *
 * @template TOptions of array<string, mixed> = array{}
 * @template TResolvedOptions = array<string, mixed>
 *
 * @extends AbstractFilter<
 *     \Doctrine\ORM\QueryBuilder|\Doctrine\DBAL\Query\QueryBuilder,
 *     DateFilterOptions|TOptions,
 *     DateFilterResolvedOptions&TResolvedOptions
 * >
 */
class DateFilter extends AbstractFilter
{
    public function buildForm(SearchFormBuilder $builder, string $property, array $options): void
    {
        $filterTypeOptions = [
            'input' => 'datetime',
            // Field of the browser. The drop-down lists ("choice") limit the years to the current year ± 5 by default
            'widget' => 'single_text',
        ];
        $type = DateType::class;
        if (DatePrecision::Day !== $options['precision']) {
            $type = DateTimeType::class;
            $filterTypeOptions['with_seconds'] = DatePrecision::Second === $options['precision'];
        }
        $builder->addField($property, $type, $this->getTypeOptions($options, $filterTypeOptions));
    }

    public function updateQueryBuilder(mixed $queryBuilder, string $property, mixed $value, array $options): void
    {
        if (null === $value || '' === $value || !$value instanceof \DateTimeInterface) {
            return;
        }

        $parameterName = $this->getParameterName('value_date_', $property);
        // The entered value is a period (a day, a minute or a second)
        [$start, $end] = $this->getPeriod($value, $options['precision']);

        switch ($options['comparator']) {
            case Comparator::SmallerThan:
            case Comparator::GreaterEqual:
                $queryBuilder->andWhere(
                    \sprintf('%s %s :%s', $options['search_alias'], $options['comparator']->value, $parameterName)
                )
                    ->setParameter($parameterName, $start);
                break;
            case Comparator::SmallerEqual:
            case Comparator::GreaterThan:
                $queryBuilder->andWhere(
                    \sprintf('%s %s :%s', $options['search_alias'], $options['comparator']->value, $parameterName)
                )
                    ->setParameter($parameterName, $end);
                break;
            default:
                $parameterNameInf = $this->getParameterName('value_date_inf_', $property);
                $parameterNameSup = $this->getParameterName('value_date_sup_', $property);
                $queryBuilder->andWhere(
                    \sprintf(
                        '%s >= :%s AND %s <= :%s',
                        $options['search_alias'],
                        $parameterNameInf,
                        $options['search_alias'],
                        $parameterNameSup
                    )
                )
                    ->setParameter($parameterNameInf, $start)
                    ->setParameter($parameterNameSup, $end);
                break;
        }
    }

    /**
     * Start and end of the period entered (the hidden part of the value is ignored, e.g. the seconds of a default value).
     *
     * @return array{string, string}
     */
    private function getPeriod(\DateTimeInterface $value, DatePrecision $precision): array
    {
        return match ($precision) {
            // Start of the day: without time, because SQLite compares strings ("2020-01-10" < "2020-01-10 00:00:00")
            DatePrecision::Day => [$value->format('Y-m-d'), $value->format('Y-m-d 23:59:59')],
            DatePrecision::Minute => [$value->format('Y-m-d H:i:00'), $value->format('Y-m-d H:i:59')],
            DatePrecision::Second => [$value->format('Y-m-d H:i:s'), $value->format('Y-m-d H:i:s')],
        };
    }

    public function supportsQueryBuilder(object $queryBuilder): bool
    {
        return $queryBuilder instanceof \Doctrine\ORM\QueryBuilder || $queryBuilder instanceof \Doctrine\DBAL\Query\QueryBuilder;
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'precision' => DatePrecision::Day,
        ]);

        $resolver->setRequired([
            'comparator',
        ]);

        $resolver->setAllowedTypes('comparator', Comparator::class);
        $resolver->setAllowedTypes('precision', DatePrecision::class);

        // Only one source for the precision of the field and of the search: the "precision" option
        $resolver->addNormalizer('type_options', static function (Options $options, array $value): array {
            foreach (['with_minutes', 'with_seconds'] as $option) {
                if (\array_key_exists($option, $value)) {
                    throw new InvalidOptionsException(\sprintf('The option "%s" cannot be used in "type_options" of DateFilter: use the option "precision".', $option));
                }
            }

            return $value;
        });
    }
}
