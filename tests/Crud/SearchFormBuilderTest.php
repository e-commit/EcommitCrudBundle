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

use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\QueryBuilder;
use Ecommit\CrudBundle\Crud\Crud;
use Ecommit\CrudBundle\Crud\CrudFilters;
use Ecommit\CrudBundle\Crud\SearchFormBuilder;
use Ecommit\CrudBundle\Form\Filter\FilterInterface;
use Ecommit\CrudBundle\Form\Searcher\SearcherInterface;
use Ecommit\CrudBundle\Form\Type\SearchFormType;
use Ecommit\CrudBundle\Tests\Functional\App\Form\Filter\MyFilter;
use Ecommit\CrudBundle\Tests\Functional\App\Form\Searcher\EntityToManyToOneSearcher;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Component\DependencyInjection\ServiceLocator;
use Symfony\Component\Form\Extension\Core\Type\FormType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\Form\FormFactoryInterface;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\Form\FormTypeInterface;
use Symfony\Component\Form\FormView;

/**
 * @phpstan-import-type CommonFilterResolvedOptions from FilterInterface
 */
class SearchFormBuilderTest extends AbstractCrudTestCase
{
    /**
     * @param class-string<FormTypeInterface<*>>|null $type
     * @param class-string<FormTypeInterface<*>> $expectedType
     */
    #[DataProvider('getTestCreateFormBuilderProvider')]
    public function testCreateFormBuilder(?string $type, string $expectedName, string $expectedType): void
    {
        $searchFormBuilder = $this->createSearchFormBuilder(type: $type);
        $this->assertSame($expectedName, $searchFormBuilder->getFormBuilder()->getFormConfig()->getName());
        $this->assertInstanceOf($expectedType, $searchFormBuilder->getFormBuilder()->getFormConfig()->getType()->getInnerType());
    }

    /**
     * @return array<array<mixed>>
     */
    public static function getTestCreateFormBuilderProvider(): array
    {
        return [
            [null, 'crud_search_session_name', SearchFormType::class],
            [FormType::class, 'form', FormType::class],
        ];
    }

    /**
     * @param class-string<FormTypeInterface<*>>|null $type
     */
    #[DataProvider('getTestCreateFormBuilderProvider')]
    public function testCreateFormBuilderWithFormOptions(?string $type, string $expectedName, string $expectedType): void
    {
        $searchFormBuilder = $this->createSearchFormBuilder(type: $type, options: [
            'form_options' => [
                'attr' => ['class' => 'myclass'],
            ],
        ]);
        $this->assertSame(['class' => 'myclass'], $searchFormBuilder->getFormBuilder()->getFormConfig()->getOption('attr'));
    }

    /**
     * @param class-string<FormTypeInterface<*>>|null $type
     */
    #[DataProvider('getTestCreateFormBuilderProvider')]
    public function testCreateFormBuilderWithValidationGroups(?string $type, string $expectedName, string $expectedType): void
    {
        $searchFormBuilder = $this->createSearchFormBuilder(type: $type, options: [
            'validation_groups' => ['my_group'],
        ]);
        $this->assertSame(['my_group'], $searchFormBuilder->getFormBuilder()->getFormConfig()->getOption('validation_groups'));
    }

    /**
     * @param class-string<FormTypeInterface<*>>|null $type
     */
    #[DataProvider('getTestCreateFormBuilderProvider')]
    public function testCreateFormBuilderWithValidationGroupsAndFormOptions(?string $type, string $expectedName, string $expectedType): void
    {
        $searchFormBuilder = $this->createSearchFormBuilder(type: $type, options: [
            'validation_groups' => ['my_group1'],
            'form_options' => [
                'validation_groups' => ['my_group2'],
            ],
        ]);
        $this->assertSame(['my_group2'], $searchFormBuilder->getFormBuilder()->getFormConfig()->getOption('validation_groups'));
    }

    public function testAddFilterFormAlreadyCreated(): void
    {
        $this->expectException(\Exception::class);
        $this->expectExceptionMessage('The "addFilter" method cannot be called after the form creation');

        $this->createSearchFormBuilder()
            ->createForm()
            ->addFilter('property', MyFilter::class);
    }

    public function testAddFilterNotExists(): void
    {
        $this->expectException(\Exception::class);
        $this->expectExceptionMessage(\sprintf('The filter "%s" does not exist', MyFilter::class));

        $this->createSearchFormBuilder(filters: [])->addFilter('property', MyFilter::class);
    }

    public function testAddFilter(): void
    {
        $searchFormBuilder = $this->createSearchFormBuilder();
        $this->assertSame($searchFormBuilder, $searchFormBuilder->addFilter('property', MyFilter::class));
        $filters = $this->getFilters($searchFormBuilder);
        $this->assertCount(1, $filters);
        $this->assertArrayHasKey('property', $filters);
        $this->assertSame(MyFilter::class, $filters['property']['name']);
    }

    public function testAddFilterAutovalidateDefaultValueFromBuilder(): void
    {
        $searchFormBuilder = $this->createSearchFormBuilder(options: [
            'autovalidate' => false,
        ])
            ->addFilter('property', MyFilter::class);
        $filters = $this->getFilters($searchFormBuilder);
        $this->assertFalse($filters['property']['options']['autovalidate']);
    }

    public function testAddFilterValidationGroupsDefaultValueFromBuilder(): void
    {
        $searchFormBuilder = $this->createSearchFormBuilder(options: [
            'validation_groups' => ['my_group1'],
        ])
            ->addFilter('property', MyFilter::class);
        $filters = $this->getFilters($searchFormBuilder);
        $this->assertSame(['my_group1'], $filters['property']['options']['validation_groups']);
    }

    public function testAddFilterSearchAlias(): void
    {
        $crudConfig = $this->createValidCrudConfig()
            ->addColumn(id: 'column1', alias: 'alias1')
            ->addColumn(id: 'column2', alias: 'alias2', searchAlias: 'custom_alias2')
            ->addVirtualColumn('virtual1', 'virtualalias1');
        $crud = $this->createCrud($crudConfig);
        $searchFormBuilder = $this->createSearchFormBuilder(crud: $crud)
            ->addFilter('column1', MyFilter::class)
            ->addFilter('column2', MyFilter::class)
            ->addFilter('virtual1', MyFilter::class);
        $filters = $this->getFilters($searchFormBuilder);
        $this->assertSame('alias1', $filters['column1']['options']['search_alias']);
        $this->assertSame('custom_alias2', $filters['column2']['options']['search_alias']);
        $this->assertSame('virtualalias1', $filters['virtual1']['options']['search_alias']);
    }

    public function testAddFilterLabel(): void
    {
        $crudConfig = $this->createValidCrudConfig()
            ->addColumn(id: 'column1', alias: 'alias1', label: 'label1')
            ->addVirtualColumn(id: 'virtual1', alias: 'virtualalias1');
        $crud = $this->createCrud($crudConfig);
        $searchFormBuilder = $this->createSearchFormBuilder(crud: $crud)
            ->addFilter('column1', MyFilter::class)
            ->addFilter('virtual1', MyFilter::class);
        $filters = $this->getFilters($searchFormBuilder);
        $this->assertSame('label1', $filters['column1']['options']['label']);
        $this->assertNull($filters['virtual1']['options']['label']);
    }

    public function testAddField(): void
    {
        $searchFormBuilder = $this->createSearchFormBuilder();
        $this->assertSame($searchFormBuilder, $searchFormBuilder->addField('property', TextType::class, [
            'label' => 'my_label',
        ]));
        $form = $searchFormBuilder->getFormBuilder();
        $this->assertCount(1, $form);
        $this->assertTrue($form->has('property'));
        $field = $form->get('property');
        $this->assertInstanceOf(TextType::class, $field->getFormConfig()->getType()->getInnerType());
        $this->assertSame('my_label', $field->getFormConfig()->getOption('label'));
    }

    public function testGetField(): void
    {
        $searchFormBuilder = $this->createSearchFormBuilder()
            ->addField('property', TextType::class);
        $this->assertInstanceOf(FormBuilderInterface::class, $searchFormBuilder->getField('property'));
    }

    public function testGetFieldAfterCreateForm(): void
    {
        $searchFormBuilder = $this->createSearchFormBuilder()
            ->addField('property', TextType::class)
            ->createForm();

        $this->expectException(\Exception::class);
        $this->expectExceptionMessage('The method "SearchFormBuilder::getField" cannot be used after the call of the method "SearchFormBuilder::createForm"');
        $searchFormBuilder->getField('property');
    }

    public function testCreateFormColumnNotExists(): void
    {
        $searchFormBuilder = $this->createSearchFormBuilder()
            ->addFilter('column1', MyFilter::class);

        $this->expectException(\Exception::class);
        $this->expectExceptionMessage('The column "column1" does not exist');

        $searchFormBuilder->createForm();
    }

    public function testCreateForm(): void
    {
        $defaultData = $this->createMock(SearcherInterface::class);
        $defaultData->expects($this->once())->method('buildForm');

        $searchFormBuilder = $this->createSearchFormBuilder(defaultData: $defaultData);
        $this->assertSame($searchFormBuilder, $searchFormBuilder->createForm());
    }

    public function testCreateFormWithDefaultColumnId(): void
    {
        $filter = $this->createMock(FilterInterface::class);
        $invokedCount = 0;
        $filter->expects($this->exactly(2))->method('buildForm')->willReturnCallback(static function ($searchFormBuilder, $property, $options) use (&$invokedCount): void {
            self::assertInstanceOf(SearchFormBuilder::class, $searchFormBuilder);
            if (0 === $invokedCount) {
                self::assertSame('column1', $property);
            } elseif (1 === $invokedCount) {
                self::assertSame('virtual1', $property);
            }
            ++$invokedCount;
            self::assertIsArray($options);
        });
        $crudConfig = $this->createValidCrudConfig()
            ->addColumn(id: 'column1', alias: 'alias1')
            ->addVirtualColumn(id: 'virtual1', alias: 'alias1');
        $crud = $this->createCrud($crudConfig);
        $this->createSearchFormBuilder(filters: [MyFilter::class => $filter], crud: $crud)
            ->addFilter('column1', MyFilter::class)
            ->addFilter('virtual1', MyFilter::class)
            ->createForm();
    }

    public function testCreateFormWithColumnIdOption(): void
    {
        $filter = $this->createMock(FilterInterface::class);
        $invokedCount = 0;
        $filter->expects($this->exactly(2))->method('buildForm')->willReturnCallback(static function ($searchFormBuilder, $property, $options) use (&$invokedCount): void {
            self::assertInstanceOf(SearchFormBuilder::class, $searchFormBuilder);
            if (0 === $invokedCount) {
                self::assertSame('property1', $property);
            } elseif (1 === $invokedCount) {
                self::assertSame('property2', $property);
            }
            ++$invokedCount;
            self::assertIsArray($options);
        });
        $crudConfig = $this->createValidCrudConfig()
            ->addColumn(id: 'column1', alias: 'alias1')
            ->addVirtualColumn(id: 'virtual1', alias: 'alias1');
        $crud = $this->createCrud($crudConfig);
        $this->createSearchFormBuilder(filters: [MyFilter::class => $filter], crud: $crud)
            ->addFilter('property1', MyFilter::class, [
                'column_id' => 'column1',
            ])
            ->addFilter('property2', MyFilter::class, [
                'column_id' => 'virtual1',
            ])
            ->createForm();
    }

    public function testActionAfterCreateForm(): void
    {
        $searchFormBuilder = $this->createSearchFormBuilder();
        $searchFormBuilder->createForm();
        $this->assertSame('/user/ajax-crud?param1=val1&search=1', $searchFormBuilder->getForm()->getConfig()->getAction());
    }

    public function testCreateFormView(): void
    {
        $searchFormBuilder = $this->createSearchFormBuilder()->createForm();
        $this->assertSame($searchFormBuilder, $searchFormBuilder->createFormView());
    }

    public function testGetFormMethods(): void
    {
        $searchFormBuilder = $this->createSearchFormBuilder();
        $this->assertInstanceOf(FormBuilderInterface::class, $searchFormBuilder->getFormBuilder());

        $searchFormBuilder->createForm();
        $this->assertInstanceOf(FormInterface::class, $searchFormBuilder->getForm());

        $searchFormBuilder->createFormView();
        $this->assertInstanceOf(FormView::class, $searchFormBuilder->getFormView());
    }

    public function testGetFormBuilderAfterCreateForm(): void
    {
        $searchFormBuilder = $this->createSearchFormBuilder();
        $searchFormBuilder->createForm();

        $this->expectException(\Exception::class);
        $this->expectExceptionMessage('The object "FormBuilderInterface" cannot be used after the call of the method "SearchFormBuilder::createForm"');
        $searchFormBuilder->getFormBuilder();
    }

    public function testGetFormBeforeCreateForm(): void
    {
        $searchFormBuilder = $this->createSearchFormBuilder();

        $this->expectException(\Exception::class);
        $this->expectExceptionMessage('The object "FormInterface" exists only after the call of the method "SearchFormBuilder::createForm"');
        $searchFormBuilder->getForm();
    }

    public function testGetFormAfterCreateFormView(): void
    {
        $searchFormBuilder = $this->createSearchFormBuilder();
        $searchFormBuilder->createForm();
        $searchFormBuilder->createFormView();

        $this->expectException(\Exception::class);
        $this->expectExceptionMessage('The object "FormInterface" no longer exists since the call of the method "SearchFormBuilder::createFormView"');
        $searchFormBuilder->getForm();
    }

    public function testGetFormViewBeforeCreateForm(): void
    {
        $searchFormBuilder = $this->createSearchFormBuilder();

        $this->expectException(\Exception::class);
        $this->expectExceptionMessage('The object "FormView" exists only after the call of the method "SearchFormBuilder::createFormView".');
        $searchFormBuilder->getFormView();
    }

    public function testGetFormViewBeforeCreateFormView(): void
    {
        $searchFormBuilder = $this->createSearchFormBuilder();
        $searchFormBuilder->createForm();

        $this->expectException(\Exception::class);
        $this->expectExceptionMessage('The object "FormView" exists only after the call of the method "SearchFormBuilder::createFormView".');
        $searchFormBuilder->getFormView();
    }

    public function testGetDefaultData(): void
    {
        $defaultData = $this->createMock(SearcherInterface::class);
        $searchFormBuilder = $this->createSearchFormBuilder(defaultData: $defaultData);
        $this->assertSame($defaultData, $searchFormBuilder->getDefaultData());
    }

    public function testSetDataWithFormBuilder(): void
    {
        $data = $this->createMock(SearcherInterface::class);
        $searchFormBuilder = $this->createSearchFormBuilder();
        $searchFormBuilder->setData($data);

        $this->assertSame($data, $searchFormBuilder->getFormBuilder()->getData());
    }

    public function testSetDataWithForm(): void
    {
        $data = $this->createMock(SearcherInterface::class);
        $searchFormBuilder = $this->createSearchFormBuilder();
        $searchFormBuilder->createForm();
        $searchFormBuilder->setData($data);

        $this->assertSame($data, $searchFormBuilder->getForm()->getData());
    }

    public function testSetDataWithSubmittedForm(): void
    {
        $data = $this->createMock(SearcherInterface::class);
        $searchFormBuilder = $this->createSearchFormBuilder();
        $searchFormBuilder->createForm();
        $searchFormBuilder->setData($this->createMock(SearcherInterface::class));
        $searchFormBuilder->getForm()->submit([]);
        $searchFormBuilder->setData($data); // E.g. Crud::reset after a search

        $this->assertFalse($searchFormBuilder->getForm()->isSubmitted());
        $this->assertSame($data, $searchFormBuilder->getForm()->getData());
    }

    public function testSetDataWithFormView(): void
    {
        $data = $this->createMock(SearcherInterface::class);
        $searchFormBuilder = $this->createSearchFormBuilder();
        $searchFormBuilder->createForm();
        $searchFormBuilder->createFormView();

        $this->expectException(\Exception::class);
        $this->expectExceptionMessage('The method "SearchFormBuilder::setData" cannot be called after "SearchFormBuilder::createFormView"');
        $searchFormBuilder->setData($data);
    }

    public function testUpdateQueryBuilder(): void
    {
        $queryBuilder = $this->createMock(QueryBuilder::class);

        $filter = $this->createMock(FilterInterface::class);
        $filter->expects($this->once())->method('updateQueryBuilder')->with(
            self::equalTo($queryBuilder),
            'propertyName',
            'value',
            self::callback(static fn ($value): bool => \is_array($value))
        );
        $filter->expects($this->once())->method('supportsQueryBuilder')->with($queryBuilder)->willReturn(true);

        $crudConfig = $this->createValidCrudConfig()
            ->addColumn(id: 'column1', alias: 'alias1');
        $crud = $this->createCrud($crudConfig);
        $searchFormBuilder = $this->createSearchFormBuilder(filters: [MyFilter::class => $filter], crud: $crud)
            ->addFilter('propertyName', MyFilter::class, [
                'column_id' => 'column1',
            ]);

        $searcherData = new EntityToManyToOneSearcher();
        $searcherData->propertyName = 'value';
        $this->assertSame($searchFormBuilder, $searchFormBuilder->updateQueryBuilder($queryBuilder, $searcherData));
    }

    public function testUpdateQueryBuilderWithUpdateQueryBuilderOption(): void
    {
        $queryBuilder = $this->createMock(QueryBuilder::class);

        $filter = $this->createMock(FilterInterface::class);
        $filter->expects($this->never())->method('updateQueryBuilder');
        $filter->expects($this->never())->method('supportsQueryBuilder');

        $calls = [];
        $crudConfig = $this->createValidCrudConfig()
            ->addColumn(id: 'column1', alias: 'alias1');
        $crud = $this->createCrud($crudConfig);
        $searchFormBuilder = $this->createSearchFormBuilder(filters: [MyFilter::class => $filter], crud: $crud)
            ->addFilter('propertyName', MyFilter::class, [
                'column_id' => 'column1',
                'update_query_builder' => static function (QueryBuilder $queryBuilder, string $property, mixed $value, array $options) use (&$calls): void {
                    $calls[] = [$queryBuilder, $property, $value, $options['column_id']];
                },
            ]);

        $searcherData = new EntityToManyToOneSearcher();
        $searcherData->propertyName = 'value';
        $searchFormBuilder->updateQueryBuilder($queryBuilder, $searcherData);
        $this->assertSame([[$queryBuilder, 'propertyName', 'value', 'column1']], $calls);
    }

    public function testUpdateQueryBuilderNotSuported(): void
    {
        $queryBuilder = new QueryBuilder($this->createMock(EntityManagerInterface::class));

        $filter = $this->createMock(FilterInterface::class);
        $filter->expects($this->never())->method('updateQueryBuilder');
        $filter->expects($this->once())->method('supportsQueryBuilder')->with($queryBuilder)->willReturn(false);

        $crudConfig = $this->createValidCrudConfig()
            ->addColumn(id: 'column1', alias: 'alias1');
        $crud = $this->createCrud($crudConfig);
        $searchFormBuilder = $this->createSearchFormBuilder(filters: [MyFilter::class => $filter], crud: $crud)
            ->addFilter('propertyName', MyFilter::class, [
                'column_id' => 'column1',
            ]);

        $searcherData = new EntityToManyToOneSearcher();
        $searcherData->propertyName = 'value';

        $this->expectException(\Exception::class);
        $this->expectExceptionMessage(\sprintf('The filter "%s" does not support "Doctrine\ORM\QueryBuilder" query builder', MyFilter::class));

        $searchFormBuilder->updateQueryBuilder($queryBuilder, $searcherData);
    }

    /**
     * @param array<string, FilterInterface<*, *, *>> $filters
     *
     * @return ServiceLocator<mixed>
     */
    protected function createCrudContainer(array $filters = []): ServiceLocator
    {
        $crudFilters = new CrudFilters(new ServiceLocator(array_map(
            static fn (FilterInterface $filter): \Closure => static fn (): FilterInterface => $filter,
            $filters
        )));

        return new ServiceLocator([
            'form.factory' => static fn (): FormFactoryInterface => self::getContainer()->get('form.factory'),
            'ecommit_crud.filters' => static fn (): CrudFilters => $crudFilters,
        ]);
    }

    /**
     * @param array<string, FilterInterface<*, *, *>>|null $filters
     * @param SearcherInterface<*, *, *>|null              $defaultData
     * @param class-string<FormTypeInterface<*>>|null $type
     * @param array<string, mixed> $options
     */
    protected function createSearchFormBuilder(?array $filters = null, ?Crud $crud = null, ?SearcherInterface $defaultData = null, ?string $type = null, array $options = []): SearchFormBuilder
    {
        $filters = (null !== $filters) ? $filters : [MyFilter::class => $this->createMock(FilterInterface::class)];
        $crud = ($crud) ?: $this->createCrud($this->createValidCrudConfig());
        $defaultData = ($defaultData) ?: $this->createMock(SearcherInterface::class);

        return new SearchFormBuilder($this->createCrudContainer($filters), $crud, $defaultData, $type, $options);
    }

    /**
     * @return array<string, array{name: string, options: CommonFilterResolvedOptions}>
     */
    protected function getFilters(SearchFormBuilder $searchFormBuilder): array
    {
        /** @var array<string, array{name: string, options: CommonFilterResolvedOptions}> $filters */
        $filters = (new \ReflectionProperty($searchFormBuilder, 'filters'))->getValue($searchFormBuilder);

        return $filters;
    }
}
