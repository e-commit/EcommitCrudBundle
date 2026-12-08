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
use Symfony\Contracts\Translation\TranslatableInterface;

final class CrudConfig implements \ArrayAccess
{
    protected array $options = [];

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
     * @param string|array|null                 $sortAlias          Column(s) SQL alias (string or array of strings), used during sorting. Default: $alias
     * @param string|null                       $searchAlias        Column SQL alias, used during searches. Default: $alias
     */
    public function addColumn(string $id, string $alias, string|TranslatableInterface|null $label = null, bool $sortable = true, bool $displayedByDefault = true, string|array|null $sortAlias = null, ?string $searchAlias = null): self
    {
        $this->options['columns'][] = $this->removeNullValues([
            'id' => $id,
            'alias' => $alias,
            'label' => $label,
            'sortable' => $sortable,
            'displayed_by_default' => $displayedByDefault,
            'sort_alias' => $sortAlias,
            'search_alias' => $searchAlias,
        ]);

        return $this;
    }

    /**
     * @param string      $id          Column id (used everywhere inside the crud)
     * @param string      $alias       Column SQL alias
     * @param string|null $searchAlias Column SQL alias, used during searches. Default: $alias
     */
    public function addVirtualColumn(string $id, string $alias, ?string $searchAlias = null): self
    {
        $this->options['virtual_columns'][] = $this->removeNullValues([
            'id' => $id,
            'alias' => $alias,
            'search_alias' => $searchAlias,
        ]);

        return $this;
    }

    /**
     * Null: default value of CrudColumn.
     */
    protected function removeNullValues(array $options): array
    {
        return array_filter($options, static fn (mixed $value): bool => null !== $value);
    }

    public function setMaxPerPage(array $choices, int $defaultValue): self
    {
        $this->options['max_per_page_choices'] = $choices;
        $this->options['default_max_per_page'] = $defaultValue;

        return $this;
    }

    /**
     * Set the default sort.
     *
     * @param string $sort          Column id
     * @param string $sortDirection Sort direction (Crud::ASC / Crud::DESC)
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
     * @param array $criteria Criteria:
     *                        If key is defined: Key = Sort  Value = Sort direction
     *                        If key is not defined: Value = Sort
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

    public function setRoute(string $name, array $parameters = []): self
    {
        $this->options['route_name'] = $name;
        $this->options['route_parameters'] = $parameters;

        return $this;
    }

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

    public function setTwigFunctionsConfiguration(array $value): self
    {
        $this->options['twig_functions_configuration'] = $value;

        return $this;
    }

    public function resetOptions(string|array|null $options = null): self
    {
        if (null === $options) {
            $this->options = [];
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
        /** @psalm-suppress PossiblyNullArrayOffset */
        $this->options[$offset] = $value;
    }

    public function offsetUnset(mixed $offset): void
    {
        unset($this->options[$offset]);
    }

    public function getOptions(): array
    {
        return $this->options;
    }
}
