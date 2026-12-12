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

namespace Ecommit\CrudBundle\Tests\Crud;

use Doctrine\ORM\QueryBuilder;
use Ecommit\CrudBundle\Crud\CrudConfig;
use Ecommit\CrudBundle\Form\Searcher\SearcherInterface;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Form\Extension\Core\Type\FormType;

class CrudConfigTest extends TestCase
{
    public function testConstructorWithoutArgument(): void
    {
        $config = new CrudConfig();
        $this->assertSame([], $config->getOptions());
    }

    public function testConstructorWithArgument(): void
    {
        $config = new CrudConfig('session');
        $this->assertSame(['session_name' => 'session'], $config->getOptions());
    }

    public function testSetSessionName(): void
    {
        $config = (new CrudConfig())->setSessionName('session');
        $this->assertSame(['session_name' => 'session'], $config->getOptions());
    }

    public function testAddColumn(): void
    {
        $config = (new CrudConfig())
            ->addColumn('id1', 'alias1')
            ->addColumn('id2', 'alias2', 'label2')
            ->addColumn(id: 'id3', alias: 'alias3', label: 'label3', sortable: false, displayedByDefault: false, sortAlias: ['sort1', 'sort2'], searchAlias: 'search');
        $expected = [
            'columns' => [
                ['id' => 'id1', 'alias' => 'alias1', 'sortable' => true, 'displayed_by_default' => true],
                ['id' => 'id2', 'alias' => 'alias2', 'label' => 'label2', 'sortable' => true, 'displayed_by_default' => true],
                ['id' => 'id3', 'alias' => 'alias3', 'label' => 'label3', 'sortable' => false, 'displayed_by_default' => false, 'sort_alias' => ['sort1', 'sort2'], 'search_alias' => 'search'],
            ],
        ];
        $this->assertSame($expected, $config->getOptions());
    }

    public function testAddVirtualColumn(): void
    {
        $config = (new CrudConfig())
            ->addVirtualColumn('id1', 'alias1')
            ->addVirtualColumn(id: 'id2', alias: 'alias2', searchAlias: 'search');
        $expected = [
            'virtual_columns' => [
                ['id' => 'id1', 'alias' => 'alias1'],
                ['id' => 'id2', 'alias' => 'alias2', 'search_alias' => 'search'],
            ],
        ];
        $this->assertSame($expected, $config->getOptions());
    }

    public function testSetMaxPerPage(): void
    {
        $config = (new CrudConfig())->setMaxPerPage([10, 100], 100);
        $this->assertSame(['max_per_page_choices' => [10, 100], 'default_max_per_page' => 100], $config->getOptions());
    }

    public function testSetDefaultSort(): void
    {
        $config = (new CrudConfig())->setDefaultSort('sort', \SortDirection::Descending);
        $this->assertSame(['default_sort' => 'sort', 'default_sort_direction' => \SortDirection::Descending], $config->getOptions());
    }

    public function testSetDefaultPersonalizedSort(): void
    {
        $config = (new CrudConfig())->setDefaultPersonalizedSort(['crit1', 'crit2']);
        $this->assertSame(['default_sort' => 'defaultPersonalizedSort', 'default_personalized_sort' => ['crit1', 'crit2']], $config->getOptions());
    }

    public function testSetQueryBuilder(): void
    {
        $queryBuilder = $this->createMock(QueryBuilder::class);
        $config = (new CrudConfig())->setQueryBuilder($queryBuilder);
        $this->assertSame(['query_builder' => $queryBuilder], $config->getOptions());
    }

    public function testSetRoute(): void
    {
        $config = (new CrudConfig())->setRoute('route', ['param' => 'value']);
        $this->assertSame(['route_name' => 'route', 'route_parameters' => ['param' => 'value']], $config->getOptions());
    }

    public function testCreateSearchForm(): void
    {
        $searchFormData = $this->createMock(SearcherInterface::class);
        $config = (new CrudConfig())->createSearchForm($searchFormData, FormType::class, ['autovalidate' => false]);
        $this->assertSame(['search_form_data' => $searchFormData, 'search_form_type' => FormType::class, 'search_form_options' => ['autovalidate' => false]], $config->getOptions());
    }

    public function testSetDisplayResultsOnlyIfSearch(): void
    {
        $config = (new CrudConfig())->setDisplayResultsOnlyIfSearch(true);
        $this->assertSame(['display_results_only_if_search' => true], $config->getOptions());
    }

    public function testSetBuildPaginator(): void
    {
        $config = (new CrudConfig())->setBuildPaginator(false);
        $this->assertSame(['build_paginator' => false], $config->getOptions());
    }

    public function testSetPersistentSettings(): void
    {
        $config = (new CrudConfig())->setPersistentSettings(true);
        $this->assertSame(['persistent_settings' => true], $config->getOptions());
    }

    public function testSetSearchDivId(): void
    {
        $config = (new CrudConfig())->setSearchDivId('id');
        $this->assertSame(['search_div_id' => 'id'], $config->getOptions());
    }

    public function testSetListDivId(): void
    {
        $config = (new CrudConfig())->setListDivId('id');
        $this->assertSame(['list_div_id' => 'id'], $config->getOptions());
    }

    public function testSetTwigFunctionsConfiguration(): void
    {
        $config = (new CrudConfig())->setTwigFunctionsConfiguration(['crud_td' => ['td_attr' => ['class' => 'my-class']]]);
        $this->assertSame(['twig_functions_configuration' => ['crud_td' => ['td_attr' => ['class' => 'my-class']]]], $config->getOptions());
    }

    /**
     * @param array<string>|string|null $value
     * @param array<string, string>     $expected
     */
    #[DataProvider('getTestResetOptionsProvider')]
    public function testResetOptions(array|string|null $value, array $expected): void
    {
        $config = (new CrudConfig())
            ->setSessionName('session')
            ->setDefaultSort('sort', \SortDirection::Descending)
            ->resetOptions($value);
        $this->assertSame($expected, $config->getOptions());
    }

    /**
     * @return array<array<mixed>>
     */
    public static function getTestResetOptionsProvider(): array
    {
        return [
            [null, []],
            ['default_sort', ['session_name' => 'session', 'default_sort_direction' => \SortDirection::Descending]],
            [[], ['session_name' => 'session', 'default_sort' => 'sort', 'default_sort_direction' => \SortDirection::Descending]],
            [['default_sort', 'default_sort_direction'], ['session_name' => 'session']],
        ];
    }

    #[DataProvider('getTestOffsetExistsProvider')]
    public function testOffsetExists(string $offset, bool $expected): void
    {
        $config = (new CrudConfig())
            ->setSessionName('session');

        $this->assertSame($expected, $config->offsetExists($offset));
    }

    /**
     * @return array<array<mixed>>
     */
    public static function getTestOffsetExistsProvider(): array
    {
        return [
            ['session_name', true],
            ['bad_offset', false],
        ];
    }

    public function testOffsetGet(): void
    {
        $config = (new CrudConfig())
            ->setSessionName('session');

        $this->assertSame('session', $config->offsetGet('session_name'));
    }

    public function testOffsetSet(): void
    {
        $config = new CrudConfig();
        $config->offsetSet('session_name', 'session');

        $this->assertSame(['session_name' => 'session'], $config->getOptions());
    }

    public function testOffsetUnset(): void
    {
        $config = (new CrudConfig())
            ->setSessionName('session');
        $config->offsetUnset('session_name');

        $this->assertSame([], $config->getOptions());
    }
}
