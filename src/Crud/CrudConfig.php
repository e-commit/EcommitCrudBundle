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

namespace Ecommit\CrudBundle\Crud;

use Ecommit\CrudBundle\Form\Searcher\SearcherInterface;
use Ecommit\CrudBundle\Twig\CrudExtension;
use Ecommit\Paginator\PaginatorInterface;
use Symfony\Component\Form\FormTypeInterface;
use Symfony\Contracts\Translation\TranslatableInterface;

/**
 * @phpstan-import-type CrudOptions from Crud
 * @phpstan-import-type PersonalizedSort from Crud
 * @phpstan-import-type CommonSearcherOptions from SearcherInterface
 * @phpstan-import-type TwigFunctionsConfiguration from CrudExtension
 *
 * @implements \ArrayAccess<string, mixed>
 */
final class CrudConfig implements \ArrayAccess
{
    /**
     * @var array<string, mixed>
     */
    private array $options = [];

    public function __construct(?string $sessionName = null)
    {
        if (null !== $sessionName) {
            $this->setSessionName($sessionName);
        }
    }

    public function setSessionName(string $sessionName): self
    {
        $this->options['session_name'] = $sessionName;

        return $this;
    }

    /**
     * @param string                            $id                 Column id (used everywhere inside the crud)
     * @param string                            $alias              Column SQL alias
     * @param string|TranslatableInterface|null $label              Column label (used in the header table). Default: $id
     * @param bool                              $sortable           If the column is sortable
     * @param bool                              $displayedByDefault If the column is displayed, by default
     * @param string|array<string>|null         $sortAlias          Column(s) SQL alias (string or array of strings), used during sorting. Default: $alias
     * @param string|null                       $searchAlias        Column SQL alias, used during searches. Default: $alias
     */
    public function addColumn(string $id, string $alias, string|TranslatableInterface|null $label = null, bool $sortable = true, bool $displayedByDefault = true, string|array|null $sortAlias = null, ?string $searchAlias = null): self
    {
        return $this->addColumnOptions('columns', [
            'id' => $id,
            'alias' => $alias,
            'label' => $label,
            'sortable' => $sortable,
            'displayed_by_default' => $displayedByDefault,
            'sort_alias' => $sortAlias,
            'search_alias' => $searchAlias,
        ]);
    }

    /**
     * @param string      $id          Column id (used everywhere inside the crud)
     * @param string      $alias       Column SQL alias
     * @param string|null $searchAlias Column SQL alias, used during searches. Default: $alias
     */
    public function addVirtualColumn(string $id, string $alias, ?string $searchAlias = null): self
    {
        return $this->addColumnOptions('virtual_columns', [
            'id' => $id,
            'alias' => $alias,
            'search_alias' => $searchAlias,
        ]);
    }

    /**
     * @param array<string, mixed> $columnOptions Null: default value of CrudColumn
     */
    private function addColumnOptions(string $option, array $columnOptions): self
    {
        /** @var array<mixed> $columns */
        $columns = $this->options[$option] ?? [];
        $columns[] = array_filter($columnOptions, static fn (mixed $value): bool => null !== $value);
        $this->options[$option] = $columns;

        return $this;
    }

    /**
     * @param array<int> $choices
     */
    public function setMaxPerPage(array $choices, int $defaultValue): self
    {
        $this->options['max_per_page_choices'] = $choices;
        $this->options['default_max_per_page'] = $defaultValue;

        return $this;
    }

    /**
     * Set the default sort.
     *
     * @param string               $sort          Column id
     * @param Crud::ASC|Crud::DESC $sortDirection Sort direction
     */
    public function setDefaultSort(string $sort, string $sortDirection): self
    {
        $this->options['default_sort'] = $sort;
        $this->options['default_sort_direction'] = $sortDirection;

        return $this;
    }

    /**
     * Set the default personalized sort.
     *
     * @param PersonalizedSort $criteria Criteria:
     *                                   If key is defined: Key = Sort  Value = Sort direction
     *                                   If key is not defined: Value = Sort
     */
    public function setDefaultPersonalizedSort(array $criteria): self
    {
        $this->options['default_sort'] = 'defaultPersonalizedSort';
        $this->options['default_personalized_sort'] = $criteria;

        return $this;
    }

    public function setQueryBuilder(\Doctrine\ORM\QueryBuilder|\Doctrine\DBAL\Query\QueryBuilder|QueryBuilderInterface $queryBuilder): self
    {
        $this->options['query_builder'] = $queryBuilder;

        return $this;
    }

    /**
     * @param array<string, mixed> $parameters
     */
    public function setRoute(string $name, array $parameters = []): self
    {
        $this->options['route_name'] = $name;
        $this->options['route_parameters'] = $parameters;

        return $this;
    }

    /**
     * @template TOptions of array<string, mixed>
     *
     * @param SearcherInterface<*, TOptions, *> $defaultData
     * @param class-string<FormTypeInterface<*>>|null $type
     * @param array<K of key-of<CommonSearcherOptions|TOptions>, (CommonSearcherOptions|TOptions)[K]> $options
     */
    public function createSearchForm(SearcherInterface $defaultData, ?string $type = null, array $options = []): self
    {
        $this->options['search_form_data'] = $defaultData;
        $this->options['search_form_type'] = $type;
        $this->options['search_form_options'] = $options;

        return $this;
    }

    public function setDisplayResultsOnlyIfSearch(bool $value): self
    {
        $this->options['display_results_only_if_search'] = $value;

        return $this;
    }

    /**
     * Enables (or not) the auto build paginator.
     *
     * @param bool|array<string, mixed>|\Closure(Crud, int, int): ?PaginatorInterface<*, *, *> $value
     */
    public function setBuildPaginator(bool|\Closure|array $value): self
    {
        $this->options['build_paginator'] = $value;

        return $this;
    }

    public function setPersistentSettings(bool $value): self
    {
        $this->options['persistent_settings'] = $value;

        return $this;
    }

    public function setSearchDivId(string $value): self
    {
        $this->options['search_div_id'] = $value;

        return $this;
    }

    public function setListDivId(string $value): self
    {
        $this->options['list_div_id'] = $value;

        return $this;
    }

    /**
     * @param TwigFunctionsConfiguration $value
     */
    public function setTwigFunctionsConfiguration(array $value): self
    {
        $this->options['twig_functions_configuration'] = $value;

        return $this;
    }

    /**
     * @param string|array<string>|null $options
     */
    public function resetOptions(string|array|null $options = null): self
    {
        if (null === $options) {
            $this->options = [];

            return $this;
        }

        $options = (\is_array($options)) ? $options : [$options];
        foreach ($options as $option) {
            if (\array_key_exists($option, $this->options)) {
                unset($this->options[$option]);
            }
        }

        return $this;
    }

    public function offsetExists(mixed $offset): bool
    {
        return \array_key_exists($offset, $this->options);
    }

    public function offsetGet(mixed $offset): mixed
    {
        return $this->options[$offset];
    }

    public function offsetSet(mixed $offset, mixed $value): void
    {
        $this->options[(string) $offset] = $value;
    }

    public function offsetUnset(mixed $offset): void
    {
        unset($this->options[$offset]);
    }

    /**
     * @return CrudOptions
     */
    public function getOptions(): array
    {
        return $this->options; // @phpstan-ignore return.type (checked by the OptionsResolver of Crud)
    }
}
