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
use Symfony\Component\Form\Extension\Core\Type\IntegerType;
use Symfony\Component\OptionsResolver\OptionsResolver;

/**
 * @phpstan-type IntegerFilterOptions array{
 *     comparator: Comparator,
 * }
 * @phpstan-type IntegerFilterResolvedOptions array{
 *     comparator: Comparator,
 *     ...<string, mixed>
 * }
 *
 * @template TOptions of array<string, mixed> = array{}
 * @template TResolvedOptions = array<string, mixed>
 *
 * @extends AbstractFilter<
 *     \Doctrine\ORM\QueryBuilder|\Doctrine\DBAL\Query\QueryBuilder,
 *     IntegerFilterOptions|TOptions,
 *     IntegerFilterResolvedOptions&TResolvedOptions
 * >
 */
class IntegerFilter extends AbstractFilter
{
    public function buildForm(SearchFormBuilder $builder, string $property, array $options): void
    {
        $typeOptions = $this->getTypeOptions($options);
        $builder->addField($property, IntegerType::class, $typeOptions);
    }

    public function updateQueryBuilder(mixed $queryBuilder, string $property, mixed $value, array $options): void
    {
        if (null === $value || '' === $value || !\is_scalar($value) || !$this->testNumberValue($value)) {
            return;
        }

        $parameterName = $this->getParameterName('value_integer_', $property);

        $queryBuilder->andWhere(\sprintf('%s %s :%s', $options['search_alias'], $options['comparator']->value, $parameterName))
            ->setParameter($parameterName, $value);
    }

    public function supportsQueryBuilder(object $queryBuilder): bool
    {
        return $queryBuilder instanceof \Doctrine\ORM\QueryBuilder || $queryBuilder instanceof \Doctrine\DBAL\Query\QueryBuilder;
    }

    protected function testNumberValue(mixed $value): bool
    {
        return \is_int($value) || (\is_string($value) && preg_match('/^\d+$/', $value));
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setRequired([
            'comparator',
        ]);

        $resolver->setAllowedTypes('comparator', Comparator::class);
    }
}
