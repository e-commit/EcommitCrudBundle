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

use Doctrine\ORM\Query\Expr\OrderBy;
use Doctrine\ORM\QueryBuilder;
use Ecommit\CrudBundle\Crud\Crud;
use Ecommit\CrudBundle\Crud\CrudColumn;
use Ecommit\CrudBundle\Crud\CrudConfig;
use Ecommit\CrudBundle\Crud\CrudSession;
use Ecommit\CrudBundle\Crud\QueryBuilderInterface;
use Ecommit\CrudBundle\Crud\SearchFormBuilder;
use Ecommit\CrudBundle\Form\Searcher\SearcherInterface;
use Ecommit\CrudBundle\Tests\Functional\App\Form\Searcher\NestedSearcher;
use Ecommit\CrudBundle\Tests\Functional\App\Form\Searcher\UserSearcher;
use Ecommit\DoctrineUtils\Paginator\DoctrineORMPaginator;
use Ecommit\Paginator\PaginatorInterface;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Component\Form\Extension\Core\Type\FormType;
use Symfony\Component\Form\FormView;
use Symfony\Component\OptionsResolver\Exception\InvalidOptionsException;
use Symfony\Component\OptionsResolver\Exception\MissingOptionsException;
use Symfony\Component\Validator\Exception\ValidationFailedException;

class CrudTest extends AbstractCrudTestCase
{
    /**
     * @param class-string<\Throwable> $expectedException
     */
    #[DataProvider('getTestCrudWithInvalidSessionNameProvider')]
    public function testCrudWithInvalidSessionName(mixed $sessionName, string $expectedException, string $expectedExceptionMessage): void
    {
        $this->expectException($expectedException);
        $this->expectExceptionMessageMatches($expectedExceptionMessage);

        $crudOptions = $this->createValidCrudConfig();
        $crudOptions['session_name'] = $sessionName;
        $this->createCrud($crudOptions);
    }

    /**
     * @return array<array<mixed>>
     */
    public static function getTestCrudWithInvalidSessionNameProvider(): array
    {
        return [
            ['', InvalidOptionsException::class, '/The option "session_name" with value ".*" is invalid/'],
            ['aa#bb', ValidationFailedException::class, '/Invalid session_name format/'],
            ['aa bb', ValidationFailedException::class, '/Invalid session_name format/'],
            [mb_str_pad('', 101, 'a'), ValidationFailedException::class, '/Invalid session_name format/'],
            [1, InvalidOptionsException::class, '/The option "session_name" with value 1 is expected to be of type "string", but is of type "int"/'],
        ];
    }

    public function testGetSessionName(): void
    {
        $crud = $this->createCrud($this->createValidCrudConfig());
        $this->assertSame('session_name', $crud->getSessionName());
    }

    public function testGetSessionValues(): void
    {
        $crud = $this->createCrud($this->createValidCrudConfig());
        $this->assertInstanceOf(CrudSession::class, $crud->getSessionValues());
    }

    public function testColumns(): void
    {
        $crudConfig = $this->createValidCrudConfig()
            ->resetOptions('columns')
            ->addColumn(id: 'username', alias: 'u.username', label: 'username')
            ->addColumn(
                id: 'firstName',
                alias: 'u.firstName',
                label: 'first_name',
                sortable: false,
                displayedByDefault: false,
                sortAlias: 'sort_alias2',
                searchAlias: 'search_alias2',
            );

        $crud = $this->createCrud($crudConfig);
        $column1 = new CrudColumn(['id' => 'username', 'alias' => 'u.username', 'label' => 'username']);
        $column2 = new CrudColumn(['id' => 'firstName', 'alias' => 'u.firstName', 'label' => 'first_name', 'sortable' => false, 'displayed_by_default' => false, 'search_alias' => 'search_alias2', 'sort_alias' => 'sort_alias2']);
        $this->assertEquals($column1, $crud->getColumn('username'));
        $this->assertEquals($column2, $crud->getColumn('firstName'));
        $columns = [
            'username' => $column1,
            'firstName' => $column2,
        ];
        $this->assertEquals($columns, $crud->getColumns());
    }

    public function testAddColumnWithSortAlias(): void
    {
        $crudConfig = $this->createValidCrudConfig()
            ->addColumn('my_column', 'u.alias', 'My Column', sortAlias: 'u.lastName')
            ->setDefaultSort('my_column', \SortDirection::Ascending);
        $crud = $this->createCrud($crudConfig)->build();

        /** @var QueryBuilder $queryBuilder */
        $queryBuilder = $crud->getQueryBuilder();
        /** @var array<OrderBy> $orderBy */
        $orderBy = $queryBuilder->getDQLPart('orderBy');
        $this->assertSame(['u.lastName ASC'], $orderBy[0]->getParts());
    }

    /**
     * The sort of the CRUD replaces the ORDER BY of the query builder, whatever its definition.
     *
     * @param callable(CrudConfig): CrudConfig $configureSort
     * @param non-empty-string                 $expectedOrderBy
     */
    #[DataProvider('getTestSortReplacesOrderByOfQueryBuilderProvider')]
    public function testSortReplacesOrderByOfQueryBuilder(callable $configureSort, string $expectedOrderBy): void
    {
        $crudConfig = $configureSort($this->createValidCrudConfig());
        /** @var QueryBuilder $queryBuilder */
        $queryBuilder = $crudConfig['query_builder'];
        $queryBuilder->orderBy('u.userId', 'ASC'); // ORDER BY of the application
        $this->createCrud($crudConfig)->build();

        $this->assertStringEndsWith($expectedOrderBy, $queryBuilder->getDQL());
    }

    /**
     * @return array<string, array<mixed>>
     */
    public static function getTestSortReplacesOrderByOfQueryBuilderProvider(): array
    {
        return [
            'sortAlias string' => [
                static fn (CrudConfig $crudConfig) => $crudConfig->addColumn('my_column', 'u.alias', 'My Column', sortAlias: 'u.lastName')
                    ->setDefaultSort('my_column', \SortDirection::Ascending),
                ' ORDER BY u.lastName ASC',
            ],
            'sortAlias array' => [
                static fn (CrudConfig $crudConfig) => $crudConfig->addColumn('my_column', 'u.alias', 'My Column', sortAlias: ['u.lastName', 'u.firstName'])
                    ->setDefaultSort('my_column', \SortDirection::Ascending),
                ' ORDER BY u.lastName ASC, u.firstName ASC',
            ],
            'default personalized sort' => [
                static fn (CrudConfig $crudConfig) => $crudConfig->setDefaultPersonalizedSort(['u.lastName' => \SortDirection::Ascending, 'u.firstName']),
                ' ORDER BY u.lastName ASC, u.firstName DESC',
            ],
        ];
    }

    /**
     * Configuration errors detected at the creation of the CRUD (before: ignored, or detected later).
     *
     * @param callable(CrudConfig): CrudConfig $configure
     */
    #[DataProvider('getTestInvalidConfigurationProvider')]
    public function testInvalidConfiguration(callable $configure, string $expectedMessage): void
    {
        $crudConfig = $configure($this->createValidCrudConfig());

        $this->expectException(InvalidOptionsException::class);
        $this->expectExceptionMessage($expectedMessage);
        $this->createCrud($crudConfig);
    }

    /**
     * @return array<string, array<mixed>>
     */
    public static function getTestInvalidConfigurationProvider(): array
    {
        return [
            'default number of results per page not in the choices' => [
                static fn (CrudConfig $crudConfig) => $crudConfig->setMaxPerPage([10, 50], 25),
                'The default number of results per page (25) must be one of the choices (10, 50).',
            ],
            'default sort on an unknown column' => [
                static fn (CrudConfig $crudConfig) => $crudConfig->setDefaultSort('unknown', \SortDirection::Ascending),
                'The default sort "unknown" is not a column of the CRUD.',
            ],
            'empty default personalized sort' => [
                static fn (CrudConfig $crudConfig) => $crudConfig->setDefaultPersonalizedSort([]),
                'The default personalized sort should contain 1 criterion or more.',
            ],
            'empty sort alias (array)' => [
                static fn (CrudConfig $crudConfig) => $crudConfig->addColumn('my_column', 'u.username', 'My column', sortAlias: []),
                'The "sort_alias" option of the column "my_column" must be a non-empty string or a non-empty array of non-empty strings.',
            ],
            'empty sort alias (string)' => [
                static fn (CrudConfig $crudConfig) => $crudConfig->addColumn('my_column', 'u.username', 'My column', sortAlias: ''),
                'The "sort_alias" option of the column "my_column" must be',
            ],
            'sort alias that is not a string' => [
                static fn (CrudConfig $crudConfig) => $crudConfig->addColumn('my_column', 'u.username', 'My column', sortAlias: ['u.username', 5]), // @phpstan-ignore argument.type (Bad value)
                'The option "sort_alias" with value array is expected to be of type "string" or "string[]"',
            ],
            'id of the search area that starts with a digit' => [
                static fn (CrudConfig $crudConfig) => $crudConfig->setSearchDivId('1search'),
                'The "search_div_id" option must start with a letter',
            ],
            'id of the list area with a dot' => [
                static fn (CrudConfig $crudConfig) => $crudConfig->setListDivId('list.users'),
                'The "list_div_id" option must start with a letter and contain only letters, digits, "_" and "-".',
            ],
            'unknown Twig function' => [
                static fn (CrudConfig $crudConfig) => $crudConfig->setTwigFunctionsConfiguration(['crud_tdd' => []]), // @phpstan-ignore argument.type (Bad value)
                'The Twig function(s) "crud_tdd" cannot be configured in the options of the CRUD.',
            ],
            'paginator_links (not linked to a CRUD)' => [
                static fn (CrudConfig $crudConfig) => $crudConfig->setTwigFunctionsConfiguration(['paginator_links' => []]), // @phpstan-ignore argument.type (Bad value)
                'The Twig function(s) "paginator_links" cannot be configured in the options of the CRUD.',
            ],
        ];
    }

    #[DataProvider('getTestAddColumnAlreadyExistsProvider')]
    public function testAddColumnAlreadyExists(callable $callback): void
    {
        $crudConfig = $this->createValidCrudConfig();
        $callback($crudConfig);

        $this->expectException(\Exception::class);
        $this->expectExceptionMessage('The column "column1" already exists');
        $this->createCrud($crudConfig);
    }

    /**
     * @return array<array<mixed>>
     */
    public static function getTestAddColumnAlreadyExistsProvider(): array
    {
        return [
            [static function (CrudConfig $crudConfig): void {
                $crudConfig->addColumn(id: 'column1', alias: 'alias1')
                    ->addColumn(id: 'column1', alias: 'alias1');
            }],
            [static function (CrudConfig $crudConfig): void {
                $crudConfig->addVirtualColumn(id: 'column1', alias: 'alias1')
                    ->addVirtualColumn(id: 'column1', alias: 'alias1');
            }],
            [static function (CrudConfig $crudConfig): void {
                $crudConfig->addColumn(id: 'column1', alias: 'alias1')
                    ->addVirtualColumn(id: 'column1', alias: 'alias1');
            }],
            [static function (CrudConfig $crudConfig): void {
                $crudConfig->addVirtualColumn(id: 'column1', alias: 'alias1')
                    ->addColumn(id: 'column1', alias: 'alias1');
            }],
        ];
    }

    public function testAddBadColumns(): void
    {
        $crudConfig = $this->createValidCrudConfig();
        $crudConfig['columns'] = 'bad';

        $this->expectException(InvalidOptionsException::class);
        $this->expectExceptionMessage('The option "columns" with value "bad" is expected to be of type "array"');
        $this->createCrud($crudConfig);
    }

    public function testAddBadColumn(): void
    {
        $crudConfig = $this->createValidCrudConfig();
        $crudConfig['columns'] = ['bad_value'];

        $this->expectException(\Exception::class);
        $this->expectExceptionMessage('A column must be an array or a CrudColum instance');
        $this->createCrud($crudConfig);
    }

    public function testNoColumn(): void
    {
        $crudConfig = $this->createValidCrudConfig();
        $crudConfig['columns'] = [];

        $this->expectException(ValidationFailedException::class);
        $this->expectExceptionMessage('The CRUD should contain 1 column or more');
        $this->createCrud($crudConfig);
    }

    public function testGetColumnNotExists(): void
    {
        $crud = $this->createCrud($this->createValidCrudConfig());

        $this->expectException(\Exception::class);
        $this->expectExceptionMessage('The column "invalid" does not exist');
        $crud->getColumn('invalid');
    }

    public function testGetDefaultDisplayedColumns(): void
    {
        $crud = $this->createCrud($this->createValidCrudConfig());

        $this->assertSame(['firstName'], $crud->getDefaultDisplayedColumns());
    }

    public function testGetDefaultDisplayedColumnsEmpty(): void
    {
        $this->expectException(\Exception::class);
        $this->expectExceptionMessage('The CRUD should contain 1 displayed column or more');

        $crudConfig = $this->createValidCrudConfig();
        /** @var array<array<string, mixed>> $columns */
        $columns = $crudConfig['columns'];
        $columns[1]['displayed_by_default'] = false;
        $crudConfig['columns'] = $columns;
        $this->createCrud($crudConfig);
    }

    public function testVirtualColumns(): void
    {
        $crudConfig = $this->createValidCrudConfig()
            ->addVirtualColumn(id: 'columnv1', alias: 'aliasv1')
            ->addVirtualColumn(id: 'columnv2', alias: 'aliasv2', searchAlias: 'search_aliasv2');

        $crud = $this->createCrud($crudConfig);
        $column1 = new CrudColumn(['id' => 'columnv1', 'alias' => 'aliasv1']);
        $column2 = new CrudColumn(['id' => 'columnv2', 'alias' => 'aliasv2', 'search_alias' => 'search_aliasv2']);
        $this->assertEquals($column1, $crud->getVirtualColumn('columnv1'));
        $this->assertEquals($column2, $crud->getVirtualColumn('columnv2'));

        $columns = [
            'columnv1' => $column1,
            'columnv2' => $column2,
        ];
        $this->assertEquals($columns, $crud->getVirtualColumns());
    }

    public function testAddBadVirtualColumns(): void
    {
        $crudConfig = $this->createValidCrudConfig();
        $crudConfig['virtual_columns'] = 'bad';

        $this->expectException(InvalidOptionsException::class);
        $this->expectExceptionMessage('The option "virtual_columns" with value "bad" is expected to be of type "array"');
        $this->createCrud($crudConfig);
    }

    public function testAddBadVirtualColumn(): void
    {
        $crudConfig = $this->createValidCrudConfig();
        $crudConfig['virtual_columns'] = ['bad_value'];

        $this->expectException(\Exception::class);
        $this->expectExceptionMessage('A column must be an array or a CrudColum instance');
        $this->createCrud($crudConfig);
    }

    public function testGetVirtualColumnNotExists(): void
    {
        $this->expectException(\Exception::class);
        $this->expectExceptionMessage('The column "invalid" does not exist');

        $crud = $this->createCrud($this->createValidCrudConfig());
        $crud->getVirtualColumn('invalid');
    }

    #[DataProvider('getTestQueryBuilderProvider')]
    public function testQueryBuilder(\Closure $queryBuilderFactory): void
    {
        /** @var QueryBuilder|\Doctrine\DBAL\Query\QueryBuilder|QueryBuilderInterface $queryBuilder */
        $queryBuilder = $queryBuilderFactory($this);

        $crudConfig = $this->createValidCrudConfig()
            ->setQueryBuilder($queryBuilder);
        $crud = $this->createCrud($crudConfig);
        $this->assertSame($queryBuilder, $crud->getQueryBuilder());
    }

    /**
     * @return array<array<mixed>>
     */
    public static function getTestQueryBuilderProvider(): array
    {
        return [
            [static fn (self $testCase) => $testCase->createMock(\Doctrine\ORM\QueryBuilder::class)],
            [static fn (self $testCase) => $testCase->createMock(\Doctrine\DBAL\Query\QueryBuilder::class)],
            [static fn (self $testCase) => $testCase->createMock(\Ecommit\CrudBundle\Crud\QueryBuilderInterface::class)],
        ];
    }

    public function testSetBadQueryBuilder(): void
    {
        $crudConfig = $this->createValidCrudConfig();
        $crudConfig['query_builder'] = 'bad';

        $this->expectException(InvalidOptionsException::class);
        $this->expectExceptionMessage('The option "query_builder" with value "bad" is expected to be');
        $this->createCrud($crudConfig);
    }

    public function testMaxPerPage(): void
    {
        $crudConfig = $this->createValidCrudConfig()
            ->setMaxPerPage([10, 50, 100], 50);
        $crud = $this->createCrud($crudConfig);

        $this->assertSame([10, 50, 100], $crud->getMaxPerPageChoices());
        $this->assertSame(50, $crud->getDefaultMaxPerPage());
    }

    public function testSetMaxPerPageChoicesWithEmptyArray(): void
    {
        $crudConfig = $this->createValidCrudConfig()
            ->setMaxPerPage([], 50);

        $this->expectException(ValidationFailedException::class);
        $this->expectExceptionMessage('The max_per_page_choices should contain 1 value or more');

        $this->createCrud($crudConfig);
    }

    public function testAddBadMaxPerPageChoices(): void
    {
        $crudConfig = $this->createValidCrudConfig();
        $crudConfig['max_per_page_choices'] = 'bad';

        $this->expectException(InvalidOptionsException::class);
        $this->expectExceptionMessage('The option "max_per_page_choices" with value "bad" is expected to be of type "int[]"');
        $this->createCrud($crudConfig);
    }

    public function testAddBadDefaultMaxPerPage(): void
    {
        $crudConfig = $this->createValidCrudConfig();
        $crudConfig['default_max_per_page'] = 'bad';

        $this->expectException(InvalidOptionsException::class);
        $this->expectExceptionMessage('The option "default_max_per_page" with value "bad" is expected to be of type "int"');
        $this->createCrud($crudConfig);
    }

    public function testDefaultSort(): void
    {
        $crudConfig = $this->createValidCrudConfig()
            ->setDefaultSort('username', \SortDirection::Descending);
        $crud = $this->createCrud($crudConfig);

        $this->assertSame('username', $crud->getDefaultSort());
        $this->assertSame(\SortDirection::Descending, $crud->getDefaultSortDirection());
    }

    public function testAddBadDefaultSort(): void
    {
        $crudConfig = $this->createValidCrudConfig();
        $crudConfig['default_sort'] = 1;

        $this->expectException(InvalidOptionsException::class);
        $this->expectExceptionMessage('The option "default_sort" with value 1 is expected to be of type "string"');
        $this->createCrud($crudConfig);
    }

    public function testAddBadDefaultSortDirection(): void
    {
        $crudConfig = $this->createValidCrudConfig();
        $crudConfig['default_sort_direction'] = 'bad';

        $this->expectException(InvalidOptionsException::class);
        $this->expectExceptionMessage('The option "default_sort_direction" with value "bad" is expected to be of type "SortDirection"');
        $this->createCrud($crudConfig);
    }

    public function testDefaultPersonalizedSort(): void
    {
        $crudConfig = $this->createValidCrudConfig()
            ->setDefaultPersonalizedSort(['u.lastName' => \SortDirection::Ascending, 'u.userId']);
        $crud = $this->createCrud($crudConfig)->build();

        $this->assertSame(['u.lastName' => \SortDirection::Ascending, 'u.userId'], $crud->getDefaultPersonalizedSort());
        $this->assertSame('defaultPersonalizedSort', $crud->getDefaultSort());
        /** @var QueryBuilder $queryBuilder */
        $queryBuilder = $crud->getQueryBuilder();
        $this->assertStringEndsWith('ORDER BY u.lastName ASC, u.userId DESC', $queryBuilder->getDQL());
    }

    #[DataProvider('getTestAddBadDefaultPersonalizedSortProvider')]
    public function testAddBadDefaultPersonalizedSort(mixed $value): void
    {
        $crudConfig = $this->createValidCrudConfig();
        $crudConfig['default_personalized_sort'] = $value;

        $this->expectException(InvalidOptionsException::class);
        $this->expectExceptionMessage('The option "default_personalized_sort" with value ');
        $this->createCrud($crudConfig);
    }

    /**
     * @return array<array<mixed>>
     */
    public static function getTestAddBadDefaultPersonalizedSortProvider(): array
    {
        return [
            ['bad'],
            [[\SortDirection::Ascending]],
            [['u.userId' => 'ASC']],
        ];
    }

    public function testRouting(): void
    {
        $crudConfig = $this->createValidCrudConfig()
            ->setRoute('user_ajax_crud', ['param1' => 'val1']);
        $crud = $this->createCrud($crudConfig);

        $this->assertSame('user_ajax_crud', $crud->getRouteName());
        $this->assertSame(['param1' => 'val1'], $crud->getRouteParameters());
        $this->assertSame('/user/ajax-crud?param1=val1', $crud->getUrl());
        $this->assertSame('/user/ajax-crud?param1=val1&param2=val2', $crud->getUrl(['param2' => 'val2']));
        $this->assertSame('/user/ajax-crud?param1=val1&search=1', $crud->getSearchUrl());
        $this->assertSame('/user/ajax-crud?param1=val1&search=1&param2=val2', $crud->getSearchUrl(['param2' => 'val2']));
    }

    public function testAddBadRouteName(): void
    {
        $crudConfig = $this->createValidCrudConfig();
        $crudConfig['route_name'] = 1;

        $this->expectException(InvalidOptionsException::class);
        $this->expectExceptionMessage('The option "route_name" with value 1 is expected to be of type "string"');
        $this->createCrud($crudConfig);
    }

    public function testAddBadRouteParameters(): void
    {
        $crudConfig = $this->createValidCrudConfig();
        $crudConfig['route_parameters'] = 'bad';

        $this->expectException(InvalidOptionsException::class);
        $this->expectExceptionMessage('The option "route_parameters" with value "bad" is expected to be of type "array"');
        $this->createCrud($crudConfig);
    }

    public function testCreateAndGetSearchFormMethods(): void
    {
        $crudConfig = $this->createValidCrudConfig()
            ->setSearchForm(new UserSearcher());
        $crud = $this->createCrud($crudConfig);

        $this->assertInstanceOf(SearchFormBuilder::class, $crud->getSearchFormBuilder());

        $crud->createView();
        $this->assertInstanceOf(FormView::class, $crud->getSearchForm());
    }

    public function testCreateAndGetNullSearchFormMethods(): void
    {
        $crudConfig = $this->createValidCrudConfig();
        $crudConfig['search_form_data'] = null;
        $crud = $this->createCrud($crudConfig);

        $this->assertNull($crud->getSearchFormBuilder());

        $crud->createView();
        $this->assertNull($crud->getSearchForm());
    }

    public function testGetSearchFormBuilderAfterCreateView(): void
    {
        $crudConfig = $this->createValidCrudConfig()
            ->setSearchForm(new UserSearcher());
        $crud = $this->createCrud($crudConfig);
        $crud->createView();

        $this->expectException(\Exception::class);
        $this->expectExceptionMessage('The object "SearchFormBuilder" no longer exists since the call of the method "Crud::createView"');
        $crud->getSearchFormBuilder();
    }

    public function testGetSearchFormBeforeCreateView(): void
    {
        $crudConfig = $this->createValidCrudConfig()
            ->setSearchForm(new UserSearcher());
        $crud = $this->createCrud($crudConfig);

        $this->expectException(\Exception::class);
        $this->expectExceptionMessage('The object "FormView" exists only after the call of the method "Crud::createView"');
        $crud->getSearchForm();
    }

    public function testAddBadSearchFormData(): void
    {
        $crudConfig = $this->createValidCrudConfig();
        $crudConfig['search_form_data'] = 'bad';

        $this->expectException(InvalidOptionsException::class);
        $this->expectExceptionMessage('The option "search_form_data" with value "bad" is expected to be of type "null" or "Ecommit\CrudBundle\Form\Searcher\SearcherInterface"');
        $this->createCrud($crudConfig);
    }

    public function testCreateSearchFormWithType(): void
    {
        $crudConfig = $this->createValidCrudConfig()
            ->setSearchForm(new UserSearcher(), FormType::class, [
                'form_options' => [
                    'data_class' => UserSearcher::class,
                ],
            ]);
        $crud = $this->createCrud($crudConfig);

        $this->assertInstanceOf(FormType::class, $crud->getSearchFormBuilder()?->getForm()->getConfig()->getType()->getInnerType());
    }

    public function testCreateSearchFormWithBadType(): void
    {
        $crudConfig = $this->createValidCrudConfig();
        $crudConfig['search_form_type'] = 1;

        $this->expectException(InvalidOptionsException::class);
        $this->expectExceptionMessage('The option "search_form_type" with value 1 is expected to be of type "null" or "string"');
        $this->createCrud($crudConfig);
    }

    public function testCreateSearchFormWithOptions(): void
    {
        $crudConfig = $this->createValidCrudConfig()
            ->setSearchForm(new UserSearcher(), null, [
                'validation_groups' => ['MyGroup'],
            ]);
        $crud = $this->createCrud($crudConfig);

        $this->assertSame(['MyGroup'], $crud->getSearchFormBuilder()?->getForm()->getConfig()->getOption('validation_groups'));
    }

    public function testCreateSearchFormWithBadOptions(): void
    {
        $crudConfig = $this->createValidCrudConfig();
        $crudConfig['search_form_options'] = 'bad';

        $this->expectException(InvalidOptionsException::class);
        $this->expectExceptionMessage('The option "search_form_options" with value "bad" is expected to be of type "array"');
        $this->createCrud($crudConfig);
    }

    #[DataProvider('getBoolProvider')]
    public function testSetPersistentSettings(bool $value): void
    {
        $crudConfig = $this->createValidCrudConfig()
            ->setPersistentSettings($value);
        $this->createCrud($crudConfig);
    }

    public function testSetPersistentSettingsAutoFalse(): void
    {
        $crudConfig = $this->createValidCrudConfig()
            ->setPersistentSettings(true);
        $crud = $this->createCrud($crudConfig);

        $this->assertFalse($crud->getOptions()['persistent_settings']);
    }

    public function testBadSetPersistentSettings(): void
    {
        $crudConfig = $this->createValidCrudConfig();
        $crudConfig['persistent_settings'] = 'bad';

        $this->expectException(InvalidOptionsException::class);
        $this->expectExceptionMessage('The option "persistent_settings" with value "bad" is expected to be of type "bool"');
        $this->createCrud($crudConfig);
    }

    public function testSetBuildPaginatorTrue(): void
    {
        $crudConfig = $this->createValidCrudConfig()
            ->setBuildPaginator(true);
        $crud = $this->createCrud($crudConfig)
            ->build();

        $this->assertInstanceOf(DoctrineORMPaginator::class, $crud->getPaginator());
    }

    public function testSetBuildPaginatorFalse(): void
    {
        $crudConfig = $this->createValidCrudConfig()
            ->setBuildPaginator(false);
        $crud = $this->createCrud($crudConfig)
            ->build();

        $this->assertNull($crud->getPaginator());
    }

    public function testSetBuildPaginatorClosure(): void
    {
        $paginator = $this->createMock(PaginatorInterface::class);
        $crudConfig = $this->createValidCrudConfig()
            ->setBuildPaginator(function (Crud $crud, int $page, int $resultsPerPage) use ($paginator) {
                $this->assertInstanceOf(Crud::class, $crud);
                $this->assertSame(1, $page);
                $this->assertSame(50, $resultsPerPage);

                return $paginator;
            });
        $crud = $this->createCrud($crudConfig)
            ->build();

        $this->assertSame($paginator, $crud->getPaginator());
    }

    public function testSetBadBuildPaginator(): void
    {
        $crudConfig = $this->createValidCrudConfig();
        $crudConfig['build_paginator'] = 'bad';

        $this->expectException(InvalidOptionsException::class);
        $this->expectExceptionMessage('The option "build_paginator" with value "bad" is expected to be of type "bool" or "Closure" or "array"');
        $this->createCrud($crudConfig);
    }

    public function testBuild(): void
    {
        $crud = $this->createCrud($this->createValidCrudConfig());

        $this->assertInstanceOf(Crud::class, $crud->build());
    }

    public function testListDivId(): void
    {
        $crudConfig = $this->createValidCrudConfig()
            ->setListDivId('val');
        $crud = $this->createCrud($crudConfig);

        $this->assertSame('val', $crud->getListDivId());
    }

    public function testSetBadListDivId(): void
    {
        $crudConfig = $this->createValidCrudConfig();
        $crudConfig['list_div_id'] = 1;

        $this->expectException(InvalidOptionsException::class);
        $this->expectExceptionMessage('The option "list_div_id" with value 1 is expected to be of type "string"');
        $this->createCrud($crudConfig);
    }

    public function testSearchDivId(): void
    {
        $crudConfig = $this->createValidCrudConfig()
            ->setSearchDivId('val');
        $crud = $this->createCrud($crudConfig);

        $this->assertSame('val', $crud->getSearchDivId());
    }

    public function testSetBadSearchDivId(): void
    {
        $crudConfig = $this->createValidCrudConfig();
        $crudConfig['search_div_id'] = 1;

        $this->expectException(InvalidOptionsException::class);
        $this->expectExceptionMessage('The option "search_div_id" with value 1 is expected to be of type "string"');
        $this->createCrud($crudConfig);
    }

    public function testDisplayResultsOnlyIfSearch(): void
    {
        $crudConfig = $this->createValidCrudConfig(withSearcher: true)
            ->setDisplayResultsOnlyIfSearch(true);
        $crud = $this->createCrud($crudConfig);
        $this->assertTrue($crud->getDisplayResultsOnlyIfSearch());

        $crud->build();

        $this->assertFalse($crud->getDisplayResults());
        $this->assertNull($crud->getPaginator());
    }

    public function testDisplayResultsOnlyIfSearchWithoutSearcher(): void
    {
        $crudConfig = $this->createValidCrudConfig(withSearcher: false)
            ->setDisplayResultsOnlyIfSearch(true);
        $crud = $this->createCrud($crudConfig);
        $this->assertTrue($crud->getDisplayResultsOnlyIfSearch());

        $crud->build();

        $this->assertTrue($crud->getDisplayResults());
        $this->assertNotNull($crud->getPaginator());
    }

    public function testSetBadDisplayResultsOnlyIfSearch(): void
    {
        $crudConfig = $this->createValidCrudConfig();
        $crudConfig['display_results_only_if_search'] = 'bad';

        $this->expectException(InvalidOptionsException::class);
        $this->expectExceptionMessage('The option "display_results_only_if_search" with value "bad" is expected to be of type "bool"');
        $this->createCrud($crudConfig);
    }

    public function testDisplayResultsTrue(): void
    {
        $crud = $this->createCrud($this->createValidCrudConfig());

        $this->assertTrue($crud->getDisplayResults());
        $this->assertInstanceOf(Crud::class, $crud->setDisplayResults(true));

        $crud->build();

        $this->assertTrue($crud->getDisplayResults());
        $this->assertNotNull($crud->getPaginator());
    }

    public function testDisplayResultsFalse(): void
    {
        $crud = $this->createCrud($this->createValidCrudConfig());

        $this->assertTrue($crud->getDisplayResults());
        $this->assertInstanceOf(Crud::class, $crud->setDisplayResults(false));

        $crud->build();

        $this->assertFalse($crud->getDisplayResults());
        $this->assertNull($crud->getPaginator());
    }

    public function testTwigFunctionsConfiguration(): void
    {
        $config = [
            'crud_td' => ['td_attr' => ['class' => 'my-class']],
        ];

        $crudConfig = $this->createValidCrudConfig()
            ->setTwigFunctionsConfiguration($config);
        $crud = $this->createCrud($crudConfig);

        $this->assertSame($config, $crud->getTwigFunctionsConfiguration());
        $this->assertSame(['td_attr' => ['class' => 'my-class']], $crud->getTwigFunctionConfiguration('crud_td'));
    }

    #[DataProvider('getTestTdEscapeIsForbiddenInTwigFunctionsConfigurationProvider')]
    public function testTdEscapeIsForbiddenInTwigFunctionsConfiguration(?bool $escape): void
    {
        $crudConfig = $this->createValidCrudConfig()
            ->setTwigFunctionsConfiguration(['crud_td' => ['escape' => $escape]]); // @phpstan-ignore argument.type (Forbidden option)

        $this->expectException(InvalidOptionsException::class);
        $this->expectExceptionMessage('The "escape" option of "crud_td" cannot be defined in the options of the CRUD.');
        $this->createCrud($crudConfig);
    }

    /**
     * @return array<array<mixed>>
     */
    public static function getTestTdEscapeIsForbiddenInTwigFunctionsConfigurationProvider(): array
    {
        return [[false], [true], [null]];
    }

    public function testGetTwigFunctionConfigurationNotExists(): void
    {
        $crud = $this->createCrud($this->createValidCrudConfig());

        $this->assertSame([], $crud->getTwigFunctionConfiguration('function1'));
    }

    public function testSetBadDTwigFunctionsConfiguration(): void
    {
        $crudConfig = $this->createValidCrudConfig();
        $crudConfig['twig_functions_configuration'] = 'bad';

        $this->expectException(InvalidOptionsException::class);
        $this->expectExceptionMessage('The option "twig_functions_configuration" with value "bad" is expected to be of type "array"');
        $this->createCrud($crudConfig);
    }

    public function testGetOptions(): void
    {
        $crud = $this->createCrud($this->createValidCrudConfig());

        $this->assertSame('session_name', $crud->getOptions()['session_name']);
    }

    public function testPaginator(): void
    {
        $crud = $this->createCrud($this->createValidCrudConfig());
        $this->assertNull($crud->getPaginator());

        $crud->build();
        $this->assertInstanceOf(PaginatorInterface::class, $crud->getPaginator());

        $this->assertInstanceOf(Crud::class, $crud->setPaginator(null));
        $this->assertNull($crud->getPaginator());

        $this->assertInstanceOf(Crud::class, $crud->setPaginator($this->createMock(PaginatorInterface::class)));
        $this->assertInstanceOf(PaginatorInterface::class, $crud->getPaginator());
    }

    public function testPaginatorWithoutDoctrineAndPaginatorNotDefined(): void
    {
        $crudConfig = $this->createValidCrudConfig()
            ->setQueryBuilder($this->createMock(QueryBuilderInterface::class));
        $crud = $this->createCrud($crudConfig);

        $this->expectException(\Exception::class);
        $this->expectExceptionMessage('Doctrine paginator is not compatible with Ecommit\CrudBundle\Crud\QueryBuilderInterface query builder');
        $crud->build();
    }

    public function testGetDisplaySettingsForm(): void
    {
        $crud = $this->createCrud($this->createValidCrudConfig());
        $crud->createView();
        $this->assertInstanceOf(FormView::class, $crud->getDisplaySettingsForm());
    }

    public function testGetDisplaySettingsFormBeforeCreateView(): void
    {
        $crud = $this->createCrud($this->createValidCrudConfig());

        $this->expectException(\Exception::class);
        $this->expectExceptionMessage('The object "FormView" of the display settings exists only after the call of the method "Crud::createView".');
        $crud->getDisplaySettingsForm();
    }

    #[DataProvider('getTestRequiredOptionsProvider')]
    public function testRequiredOptions(string $option): void
    {
        $crudConfig = $this->createValidCrudConfig();
        unset($crudConfig[$option]);

        $this->expectException(MissingOptionsException::class);
        $this->expectExceptionMessage($option);
        $this->createCrud($crudConfig);
    }

    /**
     * @return array<array<mixed>>
     */
    public static function getTestRequiredOptionsProvider(): array
    {
        return [
            ['session_name'],
            ['columns'],
            ['max_per_page_choices'],
            ['default_max_per_page'],
            ['default_sort'],
            ['query_builder'],
            ['route_name'],
        ];
    }

    public function testReset(): void
    {
        $crud = $this->createCrud($this->createValidCrudConfig());

        $this->assertInstanceOf(Crud::class, $crud->reset());
    }

    public function testResetSort(): void
    {
        $crud = $this->createCrud($this->createValidCrudConfig());

        $this->assertInstanceOf(Crud::class, $crud->resetSort());
    }

    public function testCreateView(): void
    {
        $crud = $this->createCrud($this->createValidCrudConfig());

        $this->assertInstanceOf(Crud::class, $crud->createView());
    }

    public function testCreateViewAlreadyDone(): void
    {
        $crud = $this->createCrud($this->createValidCrudConfig())->createView();

        $this->expectException(\Exception::class);
        $this->expectExceptionMessage('Crud::createView has already been called');
        $crud->createView();
    }

    #[DataProvider('getTestResetAfterCreateViewProvider')]
    public function testResetAfterCreateView(string $method, bool $withSearcher): void
    {
        $crud = $this->createCrud($this->createValidCrudConfig(withSearcher: $withSearcher))->createView();

        $this->expectException(\Exception::class);
        $this->expectExceptionMessage(\sprintf('Crud::%s cannot be called after Crud::createView', $method));
        $crud->{$method}();
    }

    /**
     * @return array<array<mixed>>
     */
    public static function getTestResetAfterCreateViewProvider(): array
    {
        return [
            ['reset', true],
            ['reset', false],
            ['resetSort', true],
            ['resetSort', false],
        ];
    }

    public function testLoadSessionWithSearchForm(): void
    {
        $sessionValue = new CrudSession(10, ['username'], 'firstName', \SortDirection::Ascending, new UserSearcher());
        $crud = $this->createCrud(crudConfig: $this->createValidCrudConfig(withSearcher: true), sessionValue: clone $sessionValue);

        $this->assertEquals($sessionValue, $crud->getSessionValues());
    }

    public function testLoadSessionWithoutSearchForm(): void
    {
        $sessionValue = new CrudSession(10, ['username'], 'firstName', \SortDirection::Ascending);
        $crud = $this->createCrud(crudConfig: $this->createValidCrudConfig(), sessionValue: clone $sessionValue);

        $this->assertEquals($sessionValue, $crud->getSessionValues());
    }

    public function testSessionKeyIsPrefixed(): void
    {
        $request = $this->getCurrentRequest();
        $session = $request->getSession();
        $session->set('_security_main', 'token');
        $crudOptions = $this->createValidCrudConfig(new CrudConfig('_security_main'))->getOptions();
        $crudFactory = static::getContainer()->get('ecommit_crud.factory');

        // Save
        $request->query->set('sort', 'firstName');
        $crudFactory->create($crudOptions);
        $this->assertSame('token', $session->get('_security_main'));
        $this->assertInstanceOf(CrudSession::class, $session->get('ecommit_crud/_security_main'));

        // Load
        $request->query->remove('sort');
        $crud = $crudFactory->create($crudOptions);
        $this->assertSame('firstName', $crud->getSessionValues()->getSort());
    }

    public function testChangeMaxPerPage(): void
    {
        $crud = $this->createCrud($this->createValidCrudConfig());

        $reflectionMethod = (new \ReflectionClass($crud))->getMethod('changeMaxPerPage');
        $reflectionMethod->invoke($crud, 10);
        $this->assertSame(10, $crud->getSessionValues()->getMaxPerPage());
    }

    public function testChangeMaxPerPageWithBadValue(): void
    {
        $crud = $this->createCrud($this->createValidCrudConfig());

        $reflectionMethod = (new \ReflectionClass($crud))->getMethod('changeMaxPerPage');
        $reflectionMethod->invoke($crud, 99);
        $this->assertSame(50, $crud->getSessionValues()->getMaxPerPage());
    }

    public function testChangeMaxPerPageGoesBackToFirstPage(): void
    {
        $crud = $this->createCrud($this->createValidCrudConfig());
        $reflectionClass = new \ReflectionClass($crud);
        $reflectionClass->getMethod('changePage')->invoke($crud, 3);

        $reflectionClass->getMethod('changeMaxPerPage')->invoke($crud, 50); // Same value
        $this->assertSame(3, $crud->getSessionValues()->getPage());

        $reflectionClass->getMethod('changeMaxPerPage')->invoke($crud, 10);
        $this->assertSame(1, $crud->getSessionValues()->getPage());
    }

    public function testResetDisplaySettingsGoesBackToFirstPage(): void
    {
        $crud = $this->createCrud($this->createValidCrudConfig());
        $reflectionClass = new \ReflectionClass($crud);
        $reflectionClass->getMethod('changePage')->invoke($crud, 3);

        $reflectionClass->getMethod('resetDisplaySettings')->invoke($crud); // Same number of results per page
        $this->assertSame(3, $crud->getSessionValues()->getPage());

        $reflectionClass->getMethod('changeMaxPerPage')->invoke($crud, 10);
        $reflectionClass->getMethod('changePage')->invoke($crud, 3);
        $reflectionClass->getMethod('resetDisplaySettings')->invoke($crud);
        $this->assertSame(50, $crud->getSessionValues()->getMaxPerPage());
        $this->assertSame(1, $crud->getSessionValues()->getPage());
    }

    #[DataProvider('getTestChangePageProvider')]
    public function testChangePage(mixed $value, int $expectedPage): void
    {
        $crud = $this->createCrud($this->createValidCrudConfig());

        $reflectionMethod = (new \ReflectionClass($crud))->getMethod('changePage');
        $reflectionMethod->invoke($crud, 5);
        $this->assertSame(5, $crud->getSessionValues()->getPage());

        $reflectionMethod->invoke($crud, $value);
        $this->assertSame($expectedPage, $crud->getSessionValues()->getPage());
    }

    /**
     * @return array<array<mixed>>
     */
    public static function getTestChangePageProvider(): array
    {
        return [
            [1, 1],
            [2, 2],
            ['2', 2],
            ['1000000000000', 1000000000000],

            // Bad values
            ['1000000000001', 1],
            ['99999999999999999999999', 1],
            [0, 1],
            ['0', 1],
            [-50, 1],
            ['-50', 1],
            ['', 1],
            ['bad', 1],
            ['2bad', 1],
            ['2.5', 1],
            [null, 1],
            [['2'], 1],
            [new \stdClass(), 1],
        ];
    }

    public function testChangeDisplayedColumns(): void
    {
        $crud = $this->createCrud($this->createValidCrudConfig());

        $reflectionMethod = (new \ReflectionClass($crud))->getMethod('changeDisplayedColumns');
        $reflectionMethod->invoke($crud, ['username']);
        $this->assertSame(['username'], $crud->getSessionValues()->getDisplayedColumns());
    }

    /**
     * @param array<string> $value
     */
    #[DataProvider('getTestChangeDisplayedColumnsWithBadValueProvider')]
    public function testChangeDisplayedColumnsWithBadValue(array $value): void
    {
        $crud = $this->createCrud($this->createValidCrudConfig());

        $reflectionMethod = (new \ReflectionClass($crud))->getMethod('changeDisplayedColumns');
        $reflectionMethod->invoke($crud, $value);
        $this->assertSame(['firstName'], $crud->getSessionValues()->getDisplayedColumns());
    }

    /**
     * @return array<array<mixed>>
     */
    public static function getTestChangeDisplayedColumnsWithBadValueProvider(): array
    {
        return [
            [['bad_column']],
            [[]],
        ];
    }

    public function testChangeSort(): void
    {
        $crud = $this->createCrud($this->createValidCrudConfig());

        $reflectionMethod = (new \ReflectionClass($crud))->getMethod('changeSort');
        $reflectionMethod->invoke($crud, 'firstName');
        $this->assertSame('firstName', $crud->getSessionValues()->getSort());
    }

    #[DataProvider('getTestChangeSortWithBadValueProvider')]
    public function testChangeSortWithBadValue(mixed $value): void
    {
        $crudConfig = $this->createValidCrudConfig()
            ->addColumn('column_not_sortable', 'alias', 'label', sortable: false);
        $crud = $this->createCrud($crudConfig);

        $reflectionMethod = (new \ReflectionClass($crud))->getMethod('changeSort');
        $reflectionMethod->invoke($crud, $value);
        $this->assertSame('username', $crud->getSessionValues()->getSort());
    }

    /**
     * @return array<array<mixed>>
     */
    public static function getTestChangeSortWithBadValueProvider(): array
    {
        return [
            [null],
            [['val']], // Not scalar
            ['bad_column'],
            ['column_not_sortable'],
            ['defaultPersonalizedSort'],
        ];
    }

    public function testChangeSortPersonalizedSort(): void
    {
        $crudConfig = $this->createValidCrudConfig()
            ->setDefaultPersonalizedSort(['criteria']);
        $crud = $this->createCrud($crudConfig);

        $reflectionMethod = (new \ReflectionClass($crud))->getMethod('changeSort');
        $reflectionMethod->invoke($crud, 'defaultPersonalizedSort');
        $this->assertSame('defaultPersonalizedSort', $crud->getSessionValues()->getSort());
    }

    #[DataProvider('getTestChangeSortPersonalizedSortWithBadValueProvider')]
    public function testChangeSortPersonalizedSortWithBadValue(mixed $value): void
    {
        $crudConfig = $this->createValidCrudConfig()
            ->setDefaultPersonalizedSort(['criteria']);
        $crud = $this->createCrud($crudConfig);

        $reflectionMethod = (new \ReflectionClass($crud))->getMethod('changeSort');
        $reflectionMethod->invoke($crud, $value);
        $this->assertSame('defaultPersonalizedSort', $crud->getSessionValues()->getSort());
    }

    /**
     * @return array<array<mixed>>
     */
    public static function getTestChangeSortPersonalizedSortWithBadValueProvider(): array
    {
        return [
            [null],
            [['val']], // Not scalar
            ['bad_column'],
            ['column_not_sortable'],
        ];
    }

    public function testChangeSortDirection(): void
    {
        $crud = $this->createCrud($this->createValidCrudConfig());

        $reflectionMethod = (new \ReflectionClass($crud))->getMethod('changeSortDirection');
        $reflectionMethod->invoke($crud, 'ASC');
        $this->assertSame(\SortDirection::Ascending, $crud->getSessionValues()->getSortDirection());
    }

    #[DataProvider('getTestChangeSortDirectionWithBadValueProvider')]
    public function testChangeSortDirectionWithBadValue(mixed $value): void
    {
        $crud = $this->createCrud($this->createValidCrudConfig());

        $reflectionMethod = (new \ReflectionClass($crud))->getMethod('changeSortDirection');
        $reflectionMethod->invoke($crud, $value);
        $this->assertSame(\SortDirection::Descending, $crud->getSessionValues()->getSortDirection());
    }

    /**
     * @return array<array<mixed>>
     */
    public static function getTestChangeSortDirectionWithBadValueProvider(): array
    {
        return [
            [null],
            [['val']], // Not scalar
            ['bad_direction'],
        ];
    }

    public function testChangeSearchFormData(): void
    {
        $crud = $this->createCrud($this->createValidCrudConfig(withSearcher: true));

        $value = new UserSearcher();
        $value->username = 'val';

        $reflectionMethod = (new \ReflectionClass($crud))->getMethod('changeSearchFormData');
        $reflectionMethod->invoke($crud, $value);
        $this->assertEquals($value, $crud->getSessionValues()->getSearchFormData());
    }

    #[DataProvider('getTestChangeSearchFormDataWithBadValueProvider')]
    public function testChangeSearchFormDataWithBadValue(\Closure $valueFactory): void
    {
        $value = $valueFactory($this);
        $crud = $this->createCrud($this->createValidCrudConfig(withSearcher: true));

        $reflectionMethod = (new \ReflectionClass($crud))->getMethod('changeSearchFormData');
        $reflectionMethod->invoke($crud, $value);
        $this->assertNotEquals($value, $crud->getSessionValues()->getSearchFormData());
        $this->assertEquals(new UserSearcher(), $crud->getSessionValues()->getSearchFormData());
    }

    /**
     * @return array<array<mixed>>
     */
    public static function getTestChangeSearchFormDataWithBadValueProvider(): array
    {
        return [
            [static fn (self $self) => null],
            [static fn (self $self) => $self->createMock(SearcherInterface::class)],
        ];
    }

    public function testChangeSearchFormDataWithoutSearchForm(): void
    {
        $crud = $this->createCrud($this->createValidCrudConfig());

        $reflectionMethod = (new \ReflectionClass($crud))->getMethod('changeSearchFormData');
        $reflectionMethod->invoke($crud, new UserSearcher());
        $this->assertNull($crud->getSessionValues()->getSearchFormData());
    }

    #[DataProvider('getTestProcessSearchFormWithObjectProvider')]
    public function testProcessSearchFormWithObject(string $lastName, bool $withCsrfToken, ?string $expectedLastName): void
    {
        $crud = static::getContainer()->get('ecommit_crud.factory')->create(
            $this->createValidCrudConfig()->setSearchForm(new NestedSearcher())->getOptions()
        );

        $formName = 'crud_search_session_name';
        $data = ['user' => ['lastName' => $lastName]];
        if ($withCsrfToken) {
            $data['_token'] = static::getContainer()->get('security.csrf.token_manager')->getToken($formName)->getValue();
        }
        $request = $this->getCurrentRequest();
        $request->setMethod('POST');
        $request->request->set($formName, $data);

        $crud->processSearchForm();
        $searchForm = $crud->getSearchFormBuilder()?->getForm();
        $this->assertNotNull($searchForm);
        $this->assertTrue($searchForm->isSubmitted());
        $this->assertSame(null !== $expectedLastName, $searchForm->isValid());
        $crud->build();

        /** @var QueryBuilder $queryBuilder */
        $queryBuilder = $crud->getQueryBuilder();
        $this->assertSame($expectedLastName, $queryBuilder->getParameter('lastName')?->getValue());
        $searchFormData = $crud->getSessionValues()->getSearchFormData();
        $this->assertInstanceOf(NestedSearcher::class, $searchFormData);
        $this->assertSame($expectedLastName, $searchFormData->user->lastName);
    }

    public function testProcessSearchFormWithoutPaginator(): void
    {
        $crud = static::getContainer()->get('ecommit_crud.factory')->create(
            $this->createValidCrudConfig()->setSearchForm(new NestedSearcher())->setBuildPaginator(false)->getOptions()
        );

        $formName = 'crud_search_session_name';
        $request = $this->getCurrentRequest();
        $request->setMethod('POST');
        $request->request->set($formName, [
            'user' => ['lastName' => 'value'],
            '_token' => static::getContainer()->get('security.csrf.token_manager')->getToken($formName)->getValue(),
        ]);

        $crud->processSearchForm();
        $crud->build();

        // The search is saved and applied to the query builder (used by the paginator of the application)
        $this->assertTrue($crud->getSessionValues()->isSearchFormSubmittedAndValid());
        /** @var QueryBuilder $queryBuilder */
        $queryBuilder = $crud->getQueryBuilder();
        $this->assertSame('value', $queryBuilder->getParameter('lastName')?->getValue());
        $this->assertNull($crud->getPaginator());
    }

    /**
     * @return array<array<mixed>>
     */
    public static function getTestProcessSearchFormWithObjectProvider(): array
    {
        return [
            'valid' => ['value', true, 'value'],
            'invalid value' => ['value too long', true, null],
            'without CSRF token' => ['value', false, null],
        ];
    }

    /**
     * @return array<array<mixed>>
     */
    public static function getBoolProvider(): array
    {
        return [
            [true],
            [false],
        ];
    }
}
