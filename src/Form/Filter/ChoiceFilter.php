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
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\FormTypeInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

/**
 * @phpstan-import-type CollectionFilterOptions from CollectionFilterTrait
 * @phpstan-import-type CollectionFilterResolvedOptions from CollectionFilterTrait
 *
 * @phpstan-type ChoiceFilterOptions CollectionFilterOptions|array{
 *     choices?: array<mixed>,
 *     type?: class-string<FormTypeInterface<*>>,
 * }
 * @phpstan-type ChoiceFilterResolvedOptions CollectionFilterResolvedOptions&array{
 *     choices: array<mixed>,
 *     type: class-string<FormTypeInterface<*>>,
 *     ...<string, mixed>
 * }
 *
 * @template TOptions of array<string, mixed> = array{}
 * @template TResolvedOptions = array<string, mixed>
 *
 * @extends AbstractFilter<
 *     \Doctrine\ORM\QueryBuilder|\Doctrine\DBAL\Query\QueryBuilder,
 *     ChoiceFilterOptions|TOptions,
 *     ChoiceFilterResolvedOptions&TResolvedOptions
 * >
 */
class ChoiceFilter extends AbstractFilter
{
    use CollectionFilterTrait;

    public function buildForm(SearchFormBuilder $builder, string $property, array $options): void
    {
        $typeOptions = $this->getTypeOptions($options, array_merge($this->getCollectionTypeOptions($options), [
            'choices' => $options['choices'],
        ]));
        $builder->addField($property, $options['type'], $typeOptions);
    }

    public function updateQueryBuilder(mixed $queryBuilder, string $property, mixed $value, array $options): void
    {
        $this->updateCollectionQueryBuilder($queryBuilder, $property, $value, $options);
    }

    public function supportsQueryBuilder(object $queryBuilder): bool
    {
        return $queryBuilder instanceof \Doctrine\ORM\QueryBuilder || $queryBuilder instanceof \Doctrine\DBAL\Query\QueryBuilder;
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $this->configureCollectionOptions($resolver);
        $resolver->setDefaults([
            'choices' => [],
            'type' => ChoiceType::class,
        ]);
        $resolver->setAllowedTypes('choices', 'array');
        $resolver->setAllowedTypes('type', 'string');
        $resolver->setAllowedValues('type', static fn (string $value): bool => is_a($value, FormTypeInterface::class, true));
    }
}
