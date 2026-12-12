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

use Ecommit\DoctrineUtils\QueryBuilderFilter;
use Ecommit\ScalarValues\ScalarValues;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * @phpstan-import-type CommonFilterResolvedOptions from FilterInterface
 *
 * @phpstan-type CollectionFilterOptions array{
 *     multiple?: bool,
 *     min_elements?: int<0, max>|null,
 *     max_elements?: int<0, max>,
 * }
 * @phpstan-type CollectionFilterResolvedOptions array{
 *     multiple: bool,
 *     min_elements: int<0, max>|null,
 *     max_elements: int<0, max>,
 *     ...<string, mixed>
 * }
 */
trait CollectionFilterTrait
{
    /**
     * @param CommonFilterResolvedOptions&CollectionFilterResolvedOptions $options
     *
     * @return array<string, mixed>
     */
    protected function getCollectionTypeOptions(array $options): array
    {
        $constraints = [];
        if ($options['multiple']) {
            $constraints = [
                new Assert\Count(
                    min: $options['min_elements'],
                    max: $options['max_elements'],
                ),
            ];
        }

        return [
            'multiple' => $options['multiple'],
            'constraints' => $constraints,
        ];
    }

    /**
     * @param \Doctrine\ORM\QueryBuilder|\Doctrine\DBAL\Query\QueryBuilder $queryBuilder
     * @param CommonFilterResolvedOptions&CollectionFilterResolvedOptions  $options
     */
    protected function updateCollectionQueryBuilder(mixed $queryBuilder, string $property, mixed $value, array $options): void
    {
        if (null === $value || '' === $value || [] === $value) {
            return;
        }

        $parameterName = $this->getParameterName('value_collection', $property);

        if ($options['multiple']) {
            if (!\is_array($value)) {
                $value = [$value];
            }
            $value = ScalarValues::filterScalarValues(array_map($this->convertCollectionValue(...), $value));
            if (\count($value) > $options['max_elements'] || 0 === \count($value)) {
                return;
            }
            if ($options['min_elements'] && \count($value) < $options['min_elements']) {
                return;
            }
            QueryBuilderFilter::addMultiFilter($queryBuilder, QueryBuilderFilter::SELECT_IN, $value, $options['search_alias'], $parameterName);
        } else {
            $value = $this->convertCollectionValue($value);
            if (!\is_scalar($value)) {
                return;
            }
            $queryBuilder->andWhere(\sprintf('%s = :%s', $options['search_alias'], $parameterName))
                ->setParameter($parameterName, $value);
        }
    }

    /**
     * Enum (e.g. "choices" => MyEnum::cases(), EnumType): its value is used. A pure enum has no value: it is refused.
     */
    private function convertCollectionValue(mixed $value): mixed
    {
        if ($value instanceof \BackedEnum) {
            return $value->value;
        }
        if ($value instanceof \UnitEnum) {
            throw new \InvalidArgumentException(\sprintf('The enum "%s" is not a backed enum: it cannot be used to filter.', $value::class));
        }

        return $value;
    }

    protected function configureCollectionOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'multiple' => false,
            'min_elements' => null,
            'max_elements' => 1000,
        ]);
        $resolver->setAllowedTypes('multiple', 'bool');
        $resolver->setAllowedTypes('min_elements', ['null', 'int']);
        $resolver->setAllowedValues('min_elements', static fn (?int $value): bool => null === $value || $value >= 0);
        $resolver->setAllowedTypes('max_elements', 'int');
        $resolver->setAllowedValues('max_elements', static fn (int $value): bool => $value >= 0);
    }
}
