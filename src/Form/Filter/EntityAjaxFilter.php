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

use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\QueryBuilder;
use Doctrine\Persistence\ManagerRegistry;
use Ecommit\CrudBundle\Crud\SearchFormBuilder;
use Ecommit\CrudBundle\Form\DataTransformer\Entity\EntitiesToIdsTransformer;
use Ecommit\CrudBundle\Form\DataTransformer\Entity\EntityToIdTransformer;
use Ecommit\CrudBundle\Form\Type\EntityAjaxType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\Form\ReversedTransformer;
use Symfony\Component\OptionsResolver\OptionsResolver;

/**
 * @phpstan-import-type CollectionFilterOptions from CollectionFilterTrait
 * @phpstan-import-type CollectionFilterResolvedOptions from CollectionFilterTrait
 *
 * @phpstan-type EntityAjaxFilterOptions CollectionFilterOptions|array{
 *     class: class-string,
 *     route_name: string,
 *     route_parameters?: array<string, mixed>,
 * }
 * @phpstan-type EntityAjaxFilterResolvedOptions CollectionFilterResolvedOptions&array{
 *     class: class-string,
 *     route_name: string,
 *     route_parameters: array<string, mixed>,
 *     ...<string, mixed>
 * }
 *
 * @template TOptions of array<string, mixed> = array{}
 * @template TResolvedOptions = array<string, mixed>
 *
 * @extends AbstractFilter<
 *     \Doctrine\ORM\QueryBuilder|\Doctrine\DBAL\Query\QueryBuilder,
 *     EntityAjaxFilterOptions|TOptions,
 *     EntityAjaxFilterResolvedOptions&TResolvedOptions
 * >
 */
class EntityAjaxFilter extends AbstractFilter
{
    use CollectionFilterTrait;
    use EntityIdentifierTrait;

    private ?ManagerRegistry $registry = null;

    public function __construct(?ManagerRegistry $registry = null)
    {
        $this->registry = $registry;
    }

    public function buildForm(SearchFormBuilder $builder, string $property, array $options): void
    {
        $typeOptions = $this->getTypeOptions($options, array_merge($this->getCollectionTypeOptions($options), [
            'class' => $options['class'],
            'route_name' => $options['route_name'],
            'route_parameters' => $options['route_parameters'],
            'max_elements' => $options['max_elements'],
        ]));

        $builder->addField($property, EntityAjaxType::class, $typeOptions);

        /** @var FormBuilderInterface<mixed> $field */
        $field = $builder->getField($property);
        /** @var array{query_builder: QueryBuilder, identifier: string, max_elements: int, ...} $typeOptions */
        $typeOptions = $field->getOptions();
        if ($options['multiple']) {
            $field->addModelTransformer(
                new ReversedTransformer(
                    new EntitiesToIdsTransformer($typeOptions['query_builder'], $typeOptions['identifier'], false, $typeOptions['max_elements'])
                )
            );
        } else {
            $field->addModelTransformer(
                new ReversedTransformer(
                    new EntityToIdTransformer($typeOptions['query_builder'], $typeOptions['identifier'], false)
                )
            );
        }
    }

    public function updateQueryBuilder(mixed $queryBuilder, string $property, mixed $value, array $options): void
    {
        /** @var string|null $emName */
        $emName = $options['type_options']['em'] ?? null;
        $em = (null === $emName) ? $this->registry?->getManagerForClass($options['class']) : $this->registry?->getManager($emName);
        if ($em instanceof EntityManagerInterface) {
            /** @var string $identifier */
            $identifier = $options['type_options']['identifier'] ?? $em->getClassMetadata($options['class'])->getIdentifierFieldNames()[0];
            $value = $this->convertIdentifiers($value, $em, $options['class'], $identifier);
        }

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
            'route_parameters' => [],
        ]);
        $resolver->setRequired([
            'class',
            'route_name',
        ]);
        $resolver->setAllowedTypes('class', 'string');
        $resolver->setAllowedValues('class', static fn (string $value): bool => class_exists($value));
        $resolver->setAllowedTypes('route_name', 'string');
        $resolver->setAllowedTypes('route_parameters', 'array');
    }
}
