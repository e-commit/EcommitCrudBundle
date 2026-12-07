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
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraint;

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

    public function supportsQueryBuilder(object $queryBuilder): bool
    {
        return $queryBuilder instanceof \Doctrine\ORM\QueryBuilder || $queryBuilder instanceof \Doctrine\DBAL\Query\QueryBuilder;
    }

    public static function getName(): string
    {
        return static::class;
    }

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
            // The constraints of the filter must be checked whatever the validation groups
            $groups = $typeOptions['validation_groups'] ?? null;
            if ((\is_string($groups) || \is_array($groups)) && !\in_array($groups, ['', []], true) && !\is_callable($groups)) {
                foreach ($filterConstraints as $constraint) {
                    if ([Constraint::DEFAULT_GROUP] === $constraint->groups) {
                        $constraint->groups = (array) $groups;
                    }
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
        return \is_object($constraints) ? [$constraints] : (array) $constraints;
    }
}
