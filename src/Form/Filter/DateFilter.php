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

        $parameterNameInf = $this->getParameterName('value_date_inf_', $property);
        $parameterNameSup = $this->getParameterName('value_date_sup_', $property);
        // The entered value is a period (a day, a minute or a second): from its start (included) to the start of the next
        // period (excluded), so that the fractions of seconds are in the period (e.g. 23:59:59.5 for a day)
        [$start, $next] = $this->getPeriod($value, $options['precision']);

        [$operator, $parameterValue] = match ($options['comparator']) {
            Comparator::GreaterThanOrEqual => ['>=', $start], // From the start of the period
            Comparator::LessThan => ['<', $start], // Before the period
            Comparator::GreaterThan => ['>=', $next], // After the period
            Comparator::LessThanOrEqual => ['<', $next], // Until the end of the period
            Comparator::Equal => [null, null], // In the period
        };

        if (null !== $operator) {
            if (null === $parameterValue) {
                // Last period of the year 9999 (no next period): no date after the period, all the dates until its end
                $queryBuilder->andWhere('>=' === $operator ? '1 = 0' : \sprintf('%s IS NOT NULL', $options['search_alias']));

                return;
            }

            $parameterName = ('>=' === $operator) ? $parameterNameInf : $parameterNameSup;
            $queryBuilder->andWhere(\sprintf('%s %s :%s', $options['search_alias'], $operator, $parameterName))
                ->setParameter($parameterName, $parameterValue);

            return;
        }

        if (null === $next) {
            // Last period of the year 9999 (no next period): from the start of the period
            $queryBuilder->andWhere(\sprintf('%s >= :%s', $options['search_alias'], $parameterNameInf))
                ->setParameter($parameterNameInf, $start);

            return;
        }

        $queryBuilder->andWhere(
            \sprintf(
                '%s >= :%s AND %s < :%s',
                $options['search_alias'],
                $parameterNameInf,
                $options['search_alias'],
                $parameterNameSup
            )
        )
            ->setParameter($parameterNameInf, $start)
            ->setParameter($parameterNameSup, $next);
    }

    /**
     * Start of the period entered and start of the next period (the hidden part of the value is ignored, e.g. the seconds
     * of a default value). No next period (null) after the year 9999: the year 10000 is not a valid date in SQL.
     *
     * @return array{string, ?string}
     */
    private function getPeriod(\DateTimeInterface $value, DatePrecision $precision): array
    {
        $value = \DateTimeImmutable::createFromInterface($value);
        [$start, $interval, $format] = match ($precision) {
            // Without time, because SQLite compares strings ("2020-01-10" < "2020-01-10 00:00:00")
            DatePrecision::Day => [$value->setTime(0, 0), 'P1D', 'Y-m-d'],
            DatePrecision::Minute => [$value->setTime((int) $value->format('H'), (int) $value->format('i')), 'PT1M', 'Y-m-d H:i:s'],
            DatePrecision::Second => [$value->setTime((int) $value->format('H'), (int) $value->format('i'), (int) $value->format('s')), 'PT1S', 'Y-m-d H:i:s'],
        };

        $next = $start->add(new \DateInterval($interval));

        return [$start->format($format), (int) $next->format('Y') > 9999 ? null : $next->format($format)];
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
