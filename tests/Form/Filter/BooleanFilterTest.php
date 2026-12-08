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

namespace Ecommit\CrudBundle\Tests\Form\Filter;

use Ecommit\CrudBundle\Form\Filter\BooleanFilter;

class BooleanFilterTest extends AbstractFilterTestCase
{
    /**
     * @dataProvider getTestViewAndQueryBuilderProvider
     *
     * @param array<string, mixed> $parametersExpected
     */
    public function testViewAndQueryBuilder(?string $modelData, string $expectedViewData, ?string $whereExpected, array $parametersExpected): void
    {
        $crud = $this->createCrud($this->createCrudConfig('e.name', $modelData));
        $this->getSearchFormBuilder($crud)->addFilter('propertyName', BooleanFilter::class);
        $view = $this->createFormAndGetFormView($crud);

        $this->assertSame($expectedViewData, $this->getVars($view->children['propertyName'])['value']);

        $this->checkQueryBuilder($crud, $whereExpected, $parametersExpected);
    }

    /**
     * @return array<array<mixed>>
     */
    public static function getTestViewAndQueryBuilderProvider(): array
    {
        return [
            [null, '', null, []],
            ['', '', null, []],
            ['T', 'T', 'e.name = :value_boolean_true_propertyName', ['value_boolean_true_propertyName' => 1]],
            ['F', 'F', 'e.name = :value_boolean_false_propertyName OR e.name IS NULL', ['value_boolean_false_propertyName' => 0]],
        ];
    }

    /**
     * @dataProvider getTestResultsWithDbalQueryBuilderProvider
     *
     * @param array{value_false?: int|null, not_null_is_true?: bool, null_is_false?: bool} $options
     * @param array<int>                                                                   $expectedIds
     */
    public function testResultsWithDbalQueryBuilder(string $value, array $options, array $expectedIds): void
    {
        $connection = $this->em->getConnection();
        $connection->executeStatement('CREATE TEMPORARY TABLE test_boolean (id INTEGER, active INTEGER)');
        $connection->executeStatement('INSERT INTO test_boolean VALUES (1, 1), (2, 0), (3, NULL), (4, 5), (11, 1), (12, 0), (13, NULL), (14, 5)');

        $queryBuilder = $connection->createQueryBuilder()
            ->select('t.id')
            ->from('test_boolean', 't')
            ->where('t.id < 10') // Checks operator precedence
            ->orderBy('t.id');
        (new BooleanFilter())->updateQueryBuilder($queryBuilder, 'propertyName', $value, array_merge([ // @phpstan-ignore argument.type (Only the used options)
            'value_true' => 1,
            'value_false' => 0,
            'not_null_is_true' => false,
            'null_is_false' => true,
            'search_alias' => 't.active',
        ], $options));

        $this->assertEquals($expectedIds, $queryBuilder->executeQuery()->fetchFirstColumn());
    }

    /**
     * @return array<array<mixed>>
     */
    public static function getTestResultsWithDbalQueryBuilderProvider(): array
    {
        return [
            ['', [], [1, 2, 3, 4]],
            ['T', [], [1]],
            ['T', ['not_null_is_true' => true], [1, 4]],
            ['T', ['not_null_is_true' => true, 'value_false' => null], [1, 2, 4]],
            ['F', [], [2, 3]],
            ['F', ['null_is_false' => false], [2]],
            ['F', ['value_false' => null], [3]],
        ];
    }

    public function testInvalidInput(): void
    {
        $crud = $this->createCrud($this->createCrudConfig('e.name', 'bad-value'));
        $this->getSearchFormBuilder($crud)->addFilter('propertyName', BooleanFilter::class);

        $this->checkQueryBuilder($crud, null, []);
    }

    /**
     * @dataProvider getTestValueTrueOptionProvider
     *
     * @param array<string, mixed> $parametersExpected
     */
    public function testValueTrueOption(?string $modelData, ?string $whereExpected, array $parametersExpected): void
    {
        $crud = $this->createCrud($this->createCrudConfig('e.name', $modelData));
        $this->getSearchFormBuilder($crud)->addFilter('propertyName', BooleanFilter::class, [
            'value_true' => 'val',
        ]);

        $this->checkQueryBuilder($crud, $whereExpected, $parametersExpected);
    }

    /**
     * @return array<array<mixed>>
     */
    public static function getTestValueTrueOptionProvider(): array
    {
        return [
            [null, null, []],
            ['', null, []],
            ['T', 'e.name = :value_boolean_true_propertyName', ['value_boolean_true_propertyName' => 'val']],
            ['F', 'e.name = :value_boolean_false_propertyName OR e.name IS NULL', ['value_boolean_false_propertyName' => 0]],
        ];
    }

    /**
     * @dataProvider getTestValueFalseOptionProvider
     *
     * @param array<string, mixed> $parametersExpected
     */
    public function testValueFalseOption(?string $modelData, ?string $whereExpected, array $parametersExpected): void
    {
        $crud = $this->createCrud($this->createCrudConfig('e.name', $modelData));
        $this->getSearchFormBuilder($crud)->addFilter('propertyName', BooleanFilter::class, [
            'value_false' => 'val',
        ]);

        $this->checkQueryBuilder($crud, $whereExpected, $parametersExpected);
    }

    /**
     * @return array<array<mixed>>
     */
    public static function getTestValueFalseOptionProvider(): array
    {
        return [
            [null, null, []],
            ['', null, []],
            ['T', 'e.name = :value_boolean_true_propertyName', ['value_boolean_true_propertyName' => 1]],
            ['F', 'e.name = :value_boolean_false_propertyName OR e.name IS NULL', ['value_boolean_false_propertyName' => 'val']],
        ];
    }

    /**
     * @dataProvider getTestValueFalseNullOptionProvider
     *
     * @param array<string, mixed> $parametersExpected
     */
    public function testValueFalseNullOption(?string $modelData, ?string $whereExpected, array $parametersExpected): void
    {
        $crud = $this->createCrud($this->createCrudConfig('e.name', $modelData));
        $this->getSearchFormBuilder($crud)->addFilter('propertyName', BooleanFilter::class, [
            'value_false' => null,
        ]);

        $this->checkQueryBuilder($crud, $whereExpected, $parametersExpected);
    }

    /**
     * @return array<array<mixed>>
     */
    public static function getTestValueFalseNullOptionProvider(): array
    {
        return [
            [null, null, []],
            ['', null, []],
            ['T', 'e.name = :value_boolean_true_propertyName', ['value_boolean_true_propertyName' => 1]],
            ['F', 'e.name IS NULL', []],
        ];
    }

    /**
     * @dataProvider getTestNotNullIsTrueOptionProvider
     *
     * @param array<string, mixed> $parametersExpected
     */
    public function testNotNullIsTrueOption(bool $notNullIsTrue, ?string $modelData, ?string $whereExpected, array $parametersExpected): void
    {
        $crud = $this->createCrud($this->createCrudConfig('e.name', $modelData));
        $this->getSearchFormBuilder($crud)->addFilter('propertyName', BooleanFilter::class, [
            'not_null_is_true' => $notNullIsTrue,
        ]);

        $this->checkQueryBuilder($crud, $whereExpected, $parametersExpected);
    }

    /**
     * @return array<array<mixed>>
     */
    public static function getTestNotNullIsTrueOptionProvider(): array
    {
        return [
            [false, null, null, []],
            [false, '', null, []],
            [false, 'T', 'e.name = :value_boolean_true_propertyName', ['value_boolean_true_propertyName' => 1]],
            [false, 'F', 'e.name = :value_boolean_false_propertyName OR e.name IS NULL', ['value_boolean_false_propertyName' => 0]],

            [true, null, null, []],
            [true, '', null, []],
            [true, 'T', 'e.name = :value_boolean_true_propertyName OR (e.name IS NOT NULL AND e.name != :value_boolean_false_propertyName)', ['value_boolean_true_propertyName' => 1, 'value_boolean_false_propertyName' => 0]],
            [true, 'F', 'e.name = :value_boolean_false_propertyName OR e.name IS NULL', ['value_boolean_false_propertyName' => 0]],
        ];
    }

    /**
     * @dataProvider getTestNullIsFalseOptionProvider
     *
     * @param array<string, mixed> $parametersExpected
     */
    public function testNullIsFalseOption(bool $nullIsFalse, ?string $modelData, ?string $whereExpected, array $parametersExpected): void
    {
        $crud = $this->createCrud($this->createCrudConfig('e.name', $modelData));
        $this->getSearchFormBuilder($crud)->addFilter('propertyName', BooleanFilter::class, [
            'null_is_false' => $nullIsFalse,
        ]);

        $this->checkQueryBuilder($crud, $whereExpected, $parametersExpected);
    }

    /**
     * @return array<array<mixed>>
     */
    public static function getTestNullIsFalseOptionProvider(): array
    {
        return [
            [true, null, null, []],
            [true, '', null, []],
            [true, 'T', 'e.name = :value_boolean_true_propertyName', ['value_boolean_true_propertyName' => 1]],
            [true, 'F', 'e.name = :value_boolean_false_propertyName OR e.name IS NULL', ['value_boolean_false_propertyName' => 0]],

            [false, null, null, []],
            [false, '', null, []],
            [false, 'T', 'e.name = :value_boolean_true_propertyName', ['value_boolean_true_propertyName' => 1]],
            [false, 'F', 'e.name = :value_boolean_false_propertyName', ['value_boolean_false_propertyName' => 0]],
        ];
    }

    /**
     * @dataProvider getTestSubmitProvider
     */
    public function testSubmit(?string $submittedData, ?string $expectedModelData, string $expectedViewData): void
    {
        $crud = $this->createCrud($this->createCrudConfig('e.name'));
        $this->getSearchFormBuilder($crud)->addFilter('propertyName', BooleanFilter::class);

        $form = $this->createAndGetForm($crud);
        $form->submit([
            'propertyName' => $submittedData,
        ]);

        $field = $form->get('propertyName');
        $this->assertTrue($field->isSynchronized());
        $this->assertTrue($field->isValid());
        $this->assertSame($expectedModelData, $field->getData());
        $this->assertSame($expectedViewData, $field->getViewData());
    }

    /**
     * @return array<array<mixed>>
     */
    public static function getTestSubmitProvider(): array
    {
        return [
            [null, null, ''],
            ['', null, ''],
            ['T', 'T', 'T'],
            ['F', 'F', 'F'],
        ];
    }

    public function testSubmitInvalidFormat(): void
    {
        $crud = $this->createCrud($this->createCrudConfig('e.name'));
        $this->getSearchFormBuilder($crud)->addFilter('propertyName', BooleanFilter::class);

        $form = $this->createAndGetForm($crud);
        $form->submit([
            'propertyName' => ['not-scalar'],
        ]);

        $field = $form->get('propertyName');
        $this->assertFalse($field->isSynchronized());
        $this->assertFalse($field->isValid());
        $this->assertNull($field->getData());
    }

    public function testSubmitBadChoice(): void
    {
        $crud = $this->createCrud($this->createCrudConfig('e.name'));
        $this->getSearchFormBuilder($crud)->addFilter('propertyName', BooleanFilter::class);

        $form = $this->createAndGetForm($crud);
        $form->submit([
            'propertyName' => 'bad-value',
        ]);

        $field = $form->get('propertyName');
        $this->assertFalse($field->isSynchronized());
        $this->assertFalse($field->isValid());
        $this->assertNull($field->getData());
    }
}
