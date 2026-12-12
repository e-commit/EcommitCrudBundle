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

use Doctrine\DBAL\Query\Expression\CompositeExpression;
use Doctrine\ORM\Query\Expr\Orx;
use Ecommit\CrudBundle\Crud\SearchFormBuilder;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\OptionsResolver\OptionsResolver;

/**
 * @phpstan-type BooleanFilterOptions array{
 *     value_true?: string|int,
 *     value_false?: string|int|null,
 *     not_null_is_true?: bool,
 *     null_is_false?: bool,
 * }
 * @phpstan-type BooleanFilterResolvedOptions array{
 *     value_true: string|int,
 *     value_false: string|int|null,
 *     not_null_is_true: bool,
 *     null_is_false: bool,
 *     ...<string, mixed>
 * }
 *
 * @template TOptions of array<string, mixed> = array{}
 * @template TResolvedOptions = array<string, mixed>
 *
 * @extends AbstractFilter<
 *     \Doctrine\ORM\QueryBuilder|\Doctrine\DBAL\Query\QueryBuilder,
 *     BooleanFilterOptions|TOptions,
 *     BooleanFilterResolvedOptions&TResolvedOptions
 * >
 */
class BooleanFilter extends AbstractFilter
{
    public const VALUE_TRUE = 'T';
    public const VALUE_FALSE = 'F';

    public function buildForm(SearchFormBuilder $builder, string $property, array $options): void
    {
        $typeOptions = $this->getTypeOptions($options, [
            'choices' => [
                'filter.true' => static::VALUE_TRUE,
                'filter.false' => static::VALUE_FALSE,
            ],
            'choice_translation_domain' => 'EcommitCrudBundle',
        ]);
        $builder->addField($property, ChoiceType::class, $typeOptions);
    }

    public function updateQueryBuilder(mixed $queryBuilder, string $property, mixed $value, array $options): void
    {
        if (null === $value || '' === $value || !\is_scalar($value)) {
            return;
        }

        $parameterTrueName = $this->getParameterName('value_boolean_true_', $property);
        $parameterFalseName = $this->getParameterName('value_boolean_false_', $property);

        if (static::VALUE_TRUE === $value) {
            $conditions = [\sprintf('%s = :%s', $options['search_alias'], $parameterTrueName)];
            $queryBuilder->setParameter($parameterTrueName, $options['value_true']);
            if ($options['not_null_is_true'] && null === $options['value_false']) {
                $conditions[] = \sprintf('%s IS NOT NULL', $options['search_alias']);
            } elseif ($options['not_null_is_true']) {
                $conditions[] = \sprintf('%s IS NOT NULL AND %s != :%s', $options['search_alias'], $options['search_alias'], $parameterFalseName);
                $queryBuilder->setParameter($parameterFalseName, $options['value_false']);
            }
            $queryBuilder->andWhere($this->createOr($queryBuilder, $conditions));
        } elseif (static::VALUE_FALSE === $value) {
            if (null === $options['value_false']) {
                $queryBuilder->andWhere(\sprintf('%s IS NULL', $options['search_alias']));

                return;
            }

            $conditions = [\sprintf('%s = :%s', $options['search_alias'], $parameterFalseName)];
            $queryBuilder->setParameter($parameterFalseName, $options['value_false']);
            if ($options['null_is_false']) {
                $conditions[] = \sprintf('%s IS NULL', $options['search_alias']);
            }
            $queryBuilder->andWhere($this->createOr($queryBuilder, $conditions));
        }
    }

    public function supportsQueryBuilder(object $queryBuilder): bool
    {
        return $queryBuilder instanceof \Doctrine\ORM\QueryBuilder || $queryBuilder instanceof \Doctrine\DBAL\Query\QueryBuilder;
    }

    /**
     * @param non-empty-list<string> $conditions
     */
    private function createOr(\Doctrine\ORM\QueryBuilder|\Doctrine\DBAL\Query\QueryBuilder $queryBuilder, array $conditions): Orx|CompositeExpression
    {
        if ($queryBuilder instanceof \Doctrine\ORM\QueryBuilder) {
            return $queryBuilder->expr()->orX(...$conditions);
        }

        // DBAL QueryBuilder (orX method has been removed in DBAL 4)
        return $queryBuilder->expr()->or(...$conditions);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'value_true' => 1,
            'value_false' => 0,
            'not_null_is_true' => false,
            'null_is_false' => true,
        ]);
        $resolver->setAllowedTypes('value_true', ['string', 'integer']);
        $resolver->setAllowedTypes('value_false', ['null', 'string', 'integer']);
        $resolver->setAllowedTypes('not_null_is_true', 'boolean');
        $resolver->setAllowedTypes('null_is_false', 'boolean');
    }
}
