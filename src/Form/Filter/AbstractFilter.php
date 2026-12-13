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

use Ecommit\CrudBundle\Crud\QueryBuilderInterface;
use Ecommit\CrudBundle\Crud\SearchFormBuilder;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraint;
use Symfony\Component\Validator\Constraints\GroupSequence;

/**
 * @phpstan-import-type CommonFilterResolvedOptions from FilterInterface
 *
 * @template TQueryBuilder of \Doctrine\ORM\QueryBuilder|\Doctrine\DBAL\Query\QueryBuilder|QueryBuilderInterface
 * @template TOptions of array<string, mixed> = array{}
 * @template TResolvedOptions = array<string, mixed>
 *
 * @implements FilterInterface<TQueryBuilder, TOptions, TResolvedOptions>
 */
abstract class AbstractFilter implements FilterInterface
{
    public function buildForm(SearchFormBuilder $builder, string $property, array $options): void
    {
    }

    public function updateQueryBuilder(mixed $queryBuilder, string $property, mixed $value, array $options): void
    {
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
    }

    /**
     * Name of a query parameter, different for each property. The characters not allowed in a parameter name (e.g. "." of
     * a property path, "-", accented letter) are replaced by "_", followed by a hash of the property (otherwise, "a.b" and
     * "a_b" would have the same name). The prefix must not begin another prefix used in the same query.
     */
    protected function getParameterName(string $prefix, string $property): string
    {
        $name = (string) preg_replace('/[^a-zA-Z0-9_]/', '_', $property);
        if ($name !== $property) {
            $name .= '_'.hash('crc32b', $property);
        }

        return $prefix.$name;
    }

    /**
     * @param CommonFilterResolvedOptions $options
     * @param array<string, mixed>        $filterTypeOptions
     *
     * @return array<string, mixed>
     */
    protected function getTypeOptions(array $options, array $filterTypeOptions = []): array
    {
        $filterConstraints = $options['autovalidate'] ? $this->normalizeConstraints($filterTypeOptions['constraints'] ?? []) : [];
        unset($filterTypeOptions['constraints']);

        $typeOptions = array_merge(
            [
                'required' => $options['required'],
                'label' => $options['label'],
            ],
            $filterTypeOptions
        );

        if ($options['autovalidate']) {
            $typeOptions['validation_groups'] = $options['validation_groups'];
        }

        $typeOptions = array_merge(
            $typeOptions,
            $options['type_options']
        );

        if ([] !== $filterConstraints) {
            // The constraints of the filter must be checked whatever the validation groups (one group is enough).
            // Not possible if the groups are defined by a function
            $group = $typeOptions['validation_groups'] ?? null;
            while ($group instanceof GroupSequence || (\is_array($group) && !\is_callable($group))) {
                $groups = $group instanceof GroupSequence ? $group->groups : (array) $group;
                $group = reset($groups);
            }
            if (\is_string($group) && '' !== $group) {
                foreach ($filterConstraints as $constraint) {
                    $constraint->addImplicitGroupName($group);
                }
            }

            // The constraints defined in "type_options" are added to the constraints of the filter
            $typeOptions['constraints'] = array_merge($filterConstraints, $this->normalizeConstraints($typeOptions['constraints'] ?? []));
        }

        return $typeOptions;
    }

    /**
     * @return array<Constraint>
     */
    private function normalizeConstraints(mixed $constraints): array
    {
        /** @var array<Constraint> $constraints */
        $constraints = \is_object($constraints) ? [$constraints] : (array) $constraints;

        return $constraints;
    }
}
