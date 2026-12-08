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

use Ecommit\CrudBundle\Form\Filter\DateFilter;
use Symfony\Component\OptionsResolver\Exception\MissingOptionsException;

class DateFilterTest extends AbstractFilterTestCase
{
    public function testOptionsAreRequired(): void
    {
        $this->expectException(MissingOptionsException::class);

        $crud = $this->createCrud($this->createCrudConfig('e.createdAt'));
        $this->getSearchFormBuilder($crud)->addFilter('propertyName', DateFilter::class);
    }

    /**
     * @dataProvider getTestViewAndQueryBuilderProvider
     *
     * @param DateFilter::GREATER_*|DateFilter::SMALLER_*|DateFilter::EQUAL $comparator
     * @param array<string, mixed>                                          $expectedViewData
     * @param array<string, mixed>                                          $parametersExpected
     */
    public function testViewAndQueryBuilder(?\DateTimeInterface $modelData, bool $withTime, string $comparator, array $expectedViewData, ?string $whereExpected, array $parametersExpected): void
    {
        $crud = $this->createCrud($this->createCrudConfig('e.createdAt', $modelData));
        $this->getSearchFormBuilder($crud)->addFilter('propertyName', DateFilter::class, [
            'comparator' => $comparator,
            'with_time' => $withTime,
        ]);
        $view = $this->createFormAndGetFormView($crud);

        $this->assertSame($expectedViewData, $this->getVars($view->children['propertyName'])['value']);

        $this->checkQueryBuilder($crud, $whereExpected, $parametersExpected);
    }

    /**
     * @return array<array<mixed>>
     */
    public static function getTestViewAndQueryBuilderProvider(): array
    {
        $data = [
            // Null value
            [null, false, DateFilter::GREATER_THAN, ['year' => '', 'month' => '', 'day' => ''], null, []],
            [null, false, DateFilter::GREATER_EQUAL, ['year' => '', 'month' => '', 'day' => ''], null, []],
            [null, false, DateFilter::SMALLER_THAN, ['year' => '', 'month' => '', 'day' => ''], null, []],
            [null, false, DateFilter::SMALLER_EQUAL, ['year' => '', 'month' => '', 'day' => ''], null, []],
            [null, false, DateFilter::EQUAL, ['year' => '', 'month' => '', 'day' => ''], null, []],

            [null, true, DateFilter::GREATER_THAN, ['date' => ['year' => '', 'month' => '', 'day' => ''], 'time' => ['hour' => '', 'minute' => '']], null, []],
            [null, true, DateFilter::GREATER_EQUAL, ['date' => ['year' => '', 'month' => '', 'day' => ''], 'time' => ['hour' => '', 'minute' => '']], null, []],
            [null, true, DateFilter::SMALLER_THAN, ['date' => ['year' => '', 'month' => '', 'day' => ''], 'time' => ['hour' => '', 'minute' => '']], null, []],
            [null, true, DateFilter::SMALLER_EQUAL, ['date' => ['year' => '', 'month' => '', 'day' => ''], 'time' => ['hour' => '', 'minute' => '']], null, []],
            [null, true, DateFilter::EQUAL, ['date' => ['year' => '', 'month' => '', 'day' => ''], 'time' => ['hour' => '', 'minute' => '']], null, []],
        ];

        // Not empty value
        foreach ([new \DateTimeImmutable('2021-04-01 13:10:20'), new \DateTime('2021-04-01 13:10:20')] as $inputDate) {
            $data = array_merge($data, [
                [$inputDate, false, DateFilter::GREATER_THAN, ['year' => '2021', 'month' => '4', 'day' => '1'], 'e.createdAt > :value_date_propertyName', ['value_date_propertyName' => '2021-04-01 23:59:59']],
                [$inputDate, false, DateFilter::GREATER_EQUAL, ['year' => '2021', 'month' => '4', 'day' => '1'], 'e.createdAt >= :value_date_propertyName', ['value_date_propertyName' => '2021-04-01']],
                [$inputDate, false, DateFilter::SMALLER_THAN, ['year' => '2021', 'month' => '4', 'day' => '1'], 'e.createdAt < :value_date_propertyName', ['value_date_propertyName' => '2021-04-01']],
                [$inputDate, false, DateFilter::SMALLER_EQUAL, ['year' => '2021', 'month' => '4', 'day' => '1'], 'e.createdAt <= :value_date_propertyName', ['value_date_propertyName' => '2021-04-01 23:59:59']],
                [$inputDate, false, DateFilter::EQUAL, ['year' => '2021', 'month' => '4', 'day' => '1'], 'e.createdAt >= :value_date_inf_propertyName AND e.createdAt <= :value_date_sup_propertyName', ['value_date_inf_propertyName' => '2021-04-01', 'value_date_sup_propertyName' => '2021-04-01 23:59:59']],

                [$inputDate, true, DateFilter::GREATER_THAN, ['date' => ['year' => '2021', 'month' => '4', 'day' => '1'], 'time' => ['hour' => '13', 'minute' => '10']], 'e.createdAt > :value_date_propertyName', ['value_date_propertyName' => '2021-04-01 13:10:20']],
                [$inputDate, true, DateFilter::GREATER_EQUAL, ['date' => ['year' => '2021', 'month' => '4', 'day' => '1'], 'time' => ['hour' => '13', 'minute' => '10']], 'e.createdAt >= :value_date_propertyName', ['value_date_propertyName' => '2021-04-01 13:10:20']],
                [$inputDate, true, DateFilter::SMALLER_THAN, ['date' => ['year' => '2021', 'month' => '4', 'day' => '1'], 'time' => ['hour' => '13', 'minute' => '10']], 'e.createdAt < :value_date_propertyName', ['value_date_propertyName' => '2021-04-01 13:10:20']],
                [$inputDate, true, DateFilter::SMALLER_EQUAL, ['date' => ['year' => '2021', 'month' => '4', 'day' => '1'], 'time' => ['hour' => '13', 'minute' => '10']], 'e.createdAt <= :value_date_propertyName', ['value_date_propertyName' => '2021-04-01 13:10:20']],
                [$inputDate, true, DateFilter::EQUAL, ['date' => ['year' => '2021', 'month' => '4', 'day' => '1'], 'time' => ['hour' => '13', 'minute' => '10']], 'e.createdAt >= :value_date_inf_propertyName AND e.createdAt <= :value_date_sup_propertyName', ['value_date_inf_propertyName' => '2021-04-01 13:10:20', 'value_date_sup_propertyName' => '2021-04-01 13:10:20']],
            ]);
        }

        return $data;
    }

    /**
     * @dataProvider getTestResultsProvider
     *
     * @param array<int> $expectedIds
     */
    public function testResults(string $comparator, array $expectedIds): void
    {
        $connection = $this->em->getConnection();
        $connection->executeStatement('CREATE TEMPORARY TABLE test_date (id INTEGER, date DATE, datetime DATETIME)');
        $connection->executeStatement("INSERT INTO test_date VALUES (1, '2021-03-31', '2021-03-31 23:59:59'), (2, '2021-04-01', '2021-04-01 00:00:00'), (3, '2021-04-01', '2021-04-01 23:59:59'), (4, '2021-04-02', '2021-04-02 00:00:00')");

        foreach (['date', 'datetime'] as $column) {
            $queryBuilder = $connection->createQueryBuilder()
                ->select('t.id')
                ->from('test_date', 't')
                ->orderBy('t.id');
            (new DateFilter())->updateQueryBuilder($queryBuilder, 'propertyName', new \DateTime('2021-04-01 10:00:00'), [ // @phpstan-ignore argument.type (Only the used options)
                'comparator' => $comparator,
                'with_time' => false,
                'search_alias' => 't.'.$column,
            ]);

            $this->assertEquals($expectedIds, $queryBuilder->executeQuery()->fetchFirstColumn(), $column);
        }
    }

    /**
     * @return array<array<mixed>>
     */
    public static function getTestResultsProvider(): array
    {
        return [
            [DateFilter::EQUAL, [2, 3]],
            [DateFilter::GREATER_EQUAL, [2, 3, 4]],
            [DateFilter::GREATER_THAN, [4]],
            [DateFilter::SMALLER_EQUAL, [1, 2, 3]],
            [DateFilter::SMALLER_THAN, [1]],
        ];
    }

    /**
     * @dataProvider getTestInvalidInputProvider
     *
     * @param array<string>|string $modelData
     */
    public function testInvalidInput(array|string $modelData): void
    {
        $crud = $this->createCrud($this->createCrudConfig('e.name', $modelData));
        $this->getSearchFormBuilder($crud)->addFilter('propertyName', DateFilter::class, [
            'comparator' => DateFilter::GREATER_THAN,
        ]);

        $this->checkQueryBuilder($crud, null, []);
    }

    /**
     * @return array<array<mixed>>
     */
    public static function getTestInvalidInputProvider(): array
    {
        return [
            [['not-scalar']],
            ['not-date'],
        ];
    }

    /**
     * @dataProvider getTestSubmitProvider
     *
     * @param array<string, mixed>|null $submittedData
     * @param array<string, mixed>      $expectedViewData
     */
    public function testSubmit(bool $withTime, ?array $submittedData, ?\DateTime $expectedModelData, array $expectedViewData): void
    {
        $crud = $this->createCrud($this->createCrudConfig('e.name'));
        $this->getSearchFormBuilder($crud)->addFilter('propertyName', DateFilter::class, [
            'comparator' => DateFilter::GREATER_THAN,
            'with_time' => $withTime,
        ]);

        $form = $this->createAndGetForm($crud);
        $form->submit([
            'propertyName' => $submittedData,
        ]);

        $field = $form->get('propertyName');
        $this->assertTrue($field->isSynchronized());
        $this->assertTrue($field->isValid());
        $this->assertEquals($expectedModelData, $field->getData());
        $this->assertSame($expectedViewData, $field->getViewData());
    }

    /**
     * @return array<array<mixed>>
     */
    public static function getTestSubmitProvider(): array
    {
        return [
            // Without time
            [false, null, null, ['year' => '', 'month' => '', 'day' => '']],
            [false, ['year' => '', 'month' => '', 'day' => ''], null, ['year' => '', 'month' => '', 'day' => '']],
            [false, ['year' => '2021', 'month' => '4', 'day' => '1'], new \DateTime('2021-04-01 00:00:00'), ['year' => '2021', 'month' => '4', 'day' => '1']],

            // With time
            [true, null, null, ['date' => ['year' => '', 'month' => '', 'day' => ''], 'time' => ['hour' => '', 'minute' => '']]],
            [true, ['date' => ['year' => '', 'month' => '', 'day' => ''], 'time' => ['hour' => '', 'minute' => '']], null, ['date' => ['year' => '', 'month' => '', 'day' => ''], 'time' => ['hour' => '', 'minute' => '']]],
            [true, ['date' => ['year' => '2021', 'month' => '4', 'day' => '1'], 'time' => ['hour' => '13', 'minute' => '10']], new \DateTime('2021-04-01 13:10:00'), ['date' => ['year' => '2021', 'month' => '4', 'day' => '1'], 'time' => ['hour' => '13', 'minute' => '10']]],
        ];
    }

    /**
     * @dataProvider getTestSubmitInvalidFormatProvider
     *
     * @param array<string, string>|string $submittedData
     */
    public function testSubmitInvalidFormat(array|string $submittedData): void
    {
        $crud = $this->createCrud($this->createCrudConfig('e.name'));
        $this->getSearchFormBuilder($crud)->addFilter('propertyName', DateFilter::class, [
            'comparator' => DateFilter::GREATER_THAN,
        ]);

        $form = $this->createAndGetForm($crud);
        $form->submit([
            'propertyName' => $submittedData,
        ]);

        $field = $form->get('propertyName');
        $this->assertFalse($field->isSynchronized());
        $this->assertFalse($field->isValid());
        $this->assertNull($field->getData());
    }

    /**
     * @return array<array<mixed>>
     */
    public static function getTestSubmitInvalidFormatProvider(): array
    {
        return [
            ['bad-value'],
            [['year' => '2021', 'month' => '2', 'day' => '31']], // the date does not exist
        ];
    }

    /**
     * @dataProvider getTestViewAndQueryBuilderWithSingleTextWidgetProvider
     *
     * @param DateFilter::GREATER_*|DateFilter::SMALLER_*|DateFilter::EQUAL $comparator
     * @param array<string, mixed>                                          $parametersExpected
     */
    public function testViewAndQueryBuilderWithSingleTextWidget(?\DateTime $modelData, bool $withTime, string $comparator, string $expectedViewData, ?string $whereExpected, array $parametersExpected): void
    {
        $crud = $this->createCrud($this->createCrudConfig('e.createdAt', $modelData));
        $this->getSearchFormBuilder($crud)->addFilter('propertyName', DateFilter::class, [
            'comparator' => $comparator,
            'with_time' => $withTime,
            'type_options' => [
                'widget' => 'single_text',
                'format' => ($withTime) ? 'dd/MM/yyyy HH:mm' : 'dd/MM/yyyy',
                'html5' => false,
            ],
        ]);
        $view = $this->createFormAndGetFormView($crud);

        $this->assertSame($expectedViewData, $this->getVars($view->children['propertyName'])['value']);

        $this->checkQueryBuilder($crud, $whereExpected, $parametersExpected);
    }

    /**
     * @return array<array<mixed>>
     */
    public static function getTestViewAndQueryBuilderWithSingleTextWidgetProvider(): array
    {
        $inputValue = new \DateTime('2021-04-01 13:10:20');

        return [
            // Null value
            [null, false, DateFilter::GREATER_THAN, '', null, []],
            [null, true, DateFilter::GREATER_THAN, '', null, []],

            // Not empty value
            [$inputValue, false, DateFilter::GREATER_THAN, '01/04/2021', 'e.createdAt > :value_date_propertyName', ['value_date_propertyName' => '2021-04-01 23:59:59']],
            [$inputValue, true, DateFilter::GREATER_THAN, '01/04/2021 13:10', 'e.createdAt > :value_date_propertyName', ['value_date_propertyName' => '2021-04-01 13:10:20']],
        ];
    }

    /**
     * @dataProvider getTestSubmitWithSingleTextWidgetProvider
     */
    public function testSubmitWithSingleTextWidget(bool $withTime, ?string $submittedData, ?\DateTime $expectedModelData, string $expectedViewData): void
    {
        $crud = $this->createCrud($this->createCrudConfig('e.name'));
        $this->getSearchFormBuilder($crud)->addFilter('propertyName', DateFilter::class, [
            'comparator' => DateFilter::GREATER_THAN,
            'with_time' => $withTime,
            'type_options' => [
                'widget' => 'single_text',
                'format' => ($withTime) ? 'dd/MM/yyyy HH:mm' : 'dd/MM/yyyy',
                'html5' => false,
            ],
        ]);

        $form = $this->createAndGetForm($crud);
        $form->submit([
            'propertyName' => $submittedData,
        ]);

        $field = $form->get('propertyName');
        $this->assertTrue($field->isSynchronized());
        $this->assertTrue($field->isValid());
        $this->assertEquals($expectedModelData, $field->getData());
        $this->assertSame($expectedViewData, $field->getViewData());
    }

    /**
     * @return array<array<mixed>>
     */
    public static function getTestSubmitWithSingleTextWidgetProvider(): array
    {
        return [
            // Without time
            [false, null, null, ''],
            [false, '', null, ''],
            [false, '01/04/2021', new \DateTime('2021-04-01 00:00:00'), '01/04/2021'],

            // With time
            [true, null, null, ''],
            [true, '', null, ''],
            [true, '01/04/2021 13:10', new \DateTime('2021-04-01 13:10:00'), '01/04/2021 13:10'],
        ];
    }
}
