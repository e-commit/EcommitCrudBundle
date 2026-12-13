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

use Ecommit\CrudBundle\Form\Filter\Comparator;
use Ecommit\CrudBundle\Form\Filter\DateFilter;
use Ecommit\CrudBundle\Form\Filter\DatePrecision;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Component\OptionsResolver\Exception\InvalidOptionsException;
use Symfony\Component\OptionsResolver\Exception\MissingOptionsException;

class DateFilterTest extends AbstractFilterTestCase
{
    public function testOptionsAreRequired(): void
    {
        $this->expectException(MissingOptionsException::class);

        $crud = $this->createCrud($this->createCrudConfig('e.createdAt'));
        $this->getSearchFormBuilder($crud)->addFilter('propertyName', DateFilter::class);
    }

    #[DataProvider('getTestPrecisionInTypeOptionsProvider')]
    public function testPrecisionInTypeOptions(string $option): void
    {
        $this->expectException(InvalidOptionsException::class);
        $this->expectExceptionMessage(\sprintf('The option "%s" cannot be used in "type_options" of DateFilter: use the option "precision".', $option));

        $crud = $this->createCrud($this->createCrudConfig('e.createdAt'));
        $this->getSearchFormBuilder($crud)->addFilter('propertyName', DateFilter::class, [
            'comparator' => Comparator::GreaterThan,
            'precision' => DatePrecision::Minute,
            'type_options' => [
                $option => true,
            ],
        ]);
    }

    /**
     * @return array<array<mixed>>
     */
    public static function getTestPrecisionInTypeOptionsProvider(): array
    {
        return [
            ['with_seconds'],
            ['with_minutes'],
        ];
    }

    /**
     * Default widget: "single_text" (field of the browser).
     *
     * @param array<string, mixed> $parametersExpected
     */
    #[DataProvider('getTestViewAndQueryBuilderProvider')]
    public function testViewAndQueryBuilder(?\DateTimeInterface $modelData, DatePrecision $precision, Comparator $comparator, string $expectedViewData, ?string $whereExpected, array $parametersExpected): void
    {
        $crud = $this->createCrud($this->createCrudConfig('e.createdAt', $modelData));
        $this->getSearchFormBuilder($crud)->addFilter('propertyName', DateFilter::class, [
            'comparator' => $comparator,
            'precision' => $precision,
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
            [null, DatePrecision::Day, Comparator::GreaterThan, '', null, []],
            [null, DatePrecision::Day, Comparator::GreaterThanOrEqual, '', null, []],
            [null, DatePrecision::Day, Comparator::LessThan, '', null, []],
            [null, DatePrecision::Day, Comparator::LessThanOrEqual, '', null, []],
            [null, DatePrecision::Day, Comparator::Equal, '', null, []],

            [null, DatePrecision::Minute, Comparator::GreaterThan, '', null, []],
            [null, DatePrecision::Minute, Comparator::GreaterThanOrEqual, '', null, []],
            [null, DatePrecision::Minute, Comparator::LessThan, '', null, []],
            [null, DatePrecision::Minute, Comparator::LessThanOrEqual, '', null, []],
            [null, DatePrecision::Minute, Comparator::Equal, '', null, []],

            [null, DatePrecision::Second, Comparator::Equal, '', null, []],
        ];

        // Not empty value
        foreach ([new \DateTimeImmutable('2021-04-01 13:10:20'), new \DateTime('2021-04-01 13:10:20')] as $inputDate) {
            $data = array_merge($data, [
                [$inputDate, DatePrecision::Day, Comparator::GreaterThan, '2021-04-01', 'e.createdAt >= :value_date_inf_propertyName', ['value_date_inf_propertyName' => '2021-04-02']],
                [$inputDate, DatePrecision::Day, Comparator::GreaterThanOrEqual, '2021-04-01', 'e.createdAt >= :value_date_inf_propertyName', ['value_date_inf_propertyName' => '2021-04-01']],
                [$inputDate, DatePrecision::Day, Comparator::LessThan, '2021-04-01', 'e.createdAt < :value_date_sup_propertyName', ['value_date_sup_propertyName' => '2021-04-01']],
                [$inputDate, DatePrecision::Day, Comparator::LessThanOrEqual, '2021-04-01', 'e.createdAt < :value_date_sup_propertyName', ['value_date_sup_propertyName' => '2021-04-02']],
                [$inputDate, DatePrecision::Day, Comparator::Equal, '2021-04-01', 'e.createdAt >= :value_date_inf_propertyName AND e.createdAt < :value_date_sup_propertyName', ['value_date_inf_propertyName' => '2021-04-01', 'value_date_sup_propertyName' => '2021-04-02']],

                [$inputDate, DatePrecision::Minute, Comparator::GreaterThan, '2021-04-01T13:10', 'e.createdAt >= :value_date_inf_propertyName', ['value_date_inf_propertyName' => '2021-04-01 13:11:00']],
                [$inputDate, DatePrecision::Minute, Comparator::GreaterThanOrEqual, '2021-04-01T13:10', 'e.createdAt >= :value_date_inf_propertyName', ['value_date_inf_propertyName' => '2021-04-01 13:10:00']],
                [$inputDate, DatePrecision::Minute, Comparator::LessThan, '2021-04-01T13:10', 'e.createdAt < :value_date_sup_propertyName', ['value_date_sup_propertyName' => '2021-04-01 13:10:00']],
                [$inputDate, DatePrecision::Minute, Comparator::LessThanOrEqual, '2021-04-01T13:10', 'e.createdAt < :value_date_sup_propertyName', ['value_date_sup_propertyName' => '2021-04-01 13:11:00']],
                [$inputDate, DatePrecision::Minute, Comparator::Equal, '2021-04-01T13:10', 'e.createdAt >= :value_date_inf_propertyName AND e.createdAt < :value_date_sup_propertyName', ['value_date_inf_propertyName' => '2021-04-01 13:10:00', 'value_date_sup_propertyName' => '2021-04-01 13:11:00']],

                [$inputDate, DatePrecision::Second, Comparator::GreaterThan, '2021-04-01T13:10:20', 'e.createdAt >= :value_date_inf_propertyName', ['value_date_inf_propertyName' => '2021-04-01 13:10:21']],
                [$inputDate, DatePrecision::Second, Comparator::LessThan, '2021-04-01T13:10:20', 'e.createdAt < :value_date_sup_propertyName', ['value_date_sup_propertyName' => '2021-04-01 13:10:20']],
                [$inputDate, DatePrecision::Second, Comparator::Equal, '2021-04-01T13:10:20', 'e.createdAt >= :value_date_inf_propertyName AND e.createdAt < :value_date_sup_propertyName', ['value_date_inf_propertyName' => '2021-04-01 13:10:20', 'value_date_sup_propertyName' => '2021-04-01 13:10:21']],
            ]);
        }

        return $data;
    }

    /**
     * @param array<string, mixed> $expectedViewData
     */
    #[DataProvider('getTestViewWithChoiceWidgetProvider')]
    public function testViewWithChoiceWidget(DatePrecision $precision, array $expectedViewData): void
    {
        $crud = $this->createCrud($this->createCrudConfig('e.createdAt', new \DateTime('2021-04-01 13:10:20')));
        $this->getSearchFormBuilder($crud)->addFilter('propertyName', DateFilter::class, [
            'comparator' => Comparator::GreaterThan,
            'precision' => $precision,
            'type_options' => [
                'widget' => 'choice',
            ],
        ]);
        $view = $this->createFormAndGetFormView($crud);

        $this->assertSame($expectedViewData, $this->getVars($view->children['propertyName'])['value']);
    }

    /**
     * @return array<array<mixed>>
     */
    public static function getTestViewWithChoiceWidgetProvider(): array
    {
        return [
            [DatePrecision::Day, ['year' => '2021', 'month' => '4', 'day' => '1']],
            [DatePrecision::Second, ['date' => ['year' => '2021', 'month' => '4', 'day' => '1'], 'time' => ['hour' => '13', 'minute' => '10', 'second' => '20']]],
        ];
    }

    /**
     * @param array<int> $expectedIds
     */
    #[DataProvider('getTestResultsProvider')]
    public function testResults(Comparator $comparator, array $expectedIds): void
    {
        $connection = $this->em->getConnection();
        $connection->executeStatement('CREATE TEMPORARY TABLE test_date (id INTEGER, date DATE, datetime DATETIME)');
        $connection->executeStatement("INSERT INTO test_date VALUES (1, '2021-03-31', '2021-03-31 23:59:59'), (2, '2021-04-01', '2021-04-01 00:00:00'), (3, '2021-04-01', '2021-04-01 23:59:59'), (4, '2021-04-02', '2021-04-02 00:00:00'), (5, '2021-04-01', '2021-04-01 23:59:59.5')");

        foreach (['date', 'datetime'] as $column) {
            $queryBuilder = $connection->createQueryBuilder()
                ->select('t.id')
                ->from('test_date', 't')
                ->orderBy('t.id');
            (new DateFilter())->updateQueryBuilder($queryBuilder, 'propertyName', new \DateTime('2021-04-01 10:00:00'), [ // @phpstan-ignore argument.type (Only the used options)
                'comparator' => $comparator,
                'precision' => DatePrecision::Day,
                'search_alias' => 't.'.$column,
            ]);

            $this->assertEquals($expectedIds, $queryBuilder->executeQuery()->fetchFirstColumn(), $column);
        }
    }

    /**
     * The entered minute is a period: the seconds are ignored.
     *
     * @param array<int> $expectedIds
     */
    #[DataProvider('getTestResultsProvider')]
    public function testResultsWithTime(Comparator $comparator, array $expectedIds): void
    {
        $connection = $this->em->getConnection();
        $connection->executeStatement('CREATE TEMPORARY TABLE test_date (id INTEGER, datetime DATETIME)');
        $connection->executeStatement("INSERT INTO test_date VALUES (1, '2021-04-01 13:09:59'), (2, '2021-04-01 13:10:00'), (3, '2021-04-01 13:10:59'), (4, '2021-04-01 13:11:00'), (5, '2021-04-01 13:10:59.5')");

        $queryBuilder = $connection->createQueryBuilder()
            ->select('t.id')
            ->from('test_date', 't')
            ->orderBy('t.id');
        (new DateFilter())->updateQueryBuilder($queryBuilder, 'propertyName', new \DateTime('2021-04-01 13:10:20'), [ // @phpstan-ignore argument.type (Only the used options)
            'comparator' => $comparator,
            'precision' => DatePrecision::Minute,
            'search_alias' => 't.datetime',
        ]);

        $this->assertEquals($expectedIds, $queryBuilder->executeQuery()->fetchFirstColumn());
    }

    /**
     * @return array<array<mixed>>
     */
    public static function getTestResultsProvider(): array
    {
        // Row 5: fraction of second at the end of the period
        return [
            [Comparator::Equal, [2, 3, 5]],
            [Comparator::GreaterThanOrEqual, [2, 3, 4, 5]],
            [Comparator::GreaterThan, [4]],
            [Comparator::LessThanOrEqual, [1, 2, 3, 5]],
            [Comparator::LessThan, [1]],
        ];
    }

    /**
     * Two filters whose names could give the same parameter name ("created" with the "inf_" prefix, "inf_created").
     */
    public function testParameterNamesOfTwoFilters(): void
    {
        $connection = $this->em->getConnection();
        $connection->executeStatement('CREATE TEMPORARY TABLE test_date (id INTEGER, date DATE)');
        $connection->executeStatement("INSERT INTO test_date VALUES (1, '2021-03-31'), (2, '2021-04-01'), (3, '2021-04-02')");

        $queryBuilder = $connection->createQueryBuilder()
            ->select('t.id')
            ->from('test_date', 't')
            ->orderBy('t.id');
        foreach (['created' => [Comparator::Equal, '2021-04-01'], 'inf_created' => [Comparator::GreaterThanOrEqual, '2021-03-01']] as $property => [$comparator, $date]) {
            (new DateFilter())->updateQueryBuilder($queryBuilder, $property, new \DateTime($date), [ // @phpstan-ignore argument.type (Only the used options)
                'comparator' => $comparator,
                'precision' => DatePrecision::Day,
                'search_alias' => 't.date',
            ]);
        }

        $this->assertCount(3, $queryBuilder->getParameters());
        $this->assertEquals([2], $queryBuilder->executeQuery()->fetchFirstColumn());
    }

    /**
     * Last period of the year 9999: there is no next period (the year 10000 is not a valid date in SQL).
     *
     * @param array<int> $expectedIds
     */
    #[DataProvider('getTestResultsWithLastPeriodOfYear9999Provider')]
    public function testResultsWithLastPeriodOfYear9999(DatePrecision $precision, Comparator $comparator, array $expectedIds): void
    {
        $connection = $this->em->getConnection();
        $connection->executeStatement('CREATE TEMPORARY TABLE test_date (id INTEGER, datetime DATETIME)');
        $connection->executeStatement("INSERT INTO test_date VALUES (1, '2020-01-01 00:00:00'), (2, '9999-12-31 00:00:00'), (3, '9999-12-31 23:59:59'), (4, NULL)");

        $queryBuilder = $connection->createQueryBuilder()
            ->select('t.id')
            ->from('test_date', 't')
            ->orderBy('t.id');
        (new DateFilter())->updateQueryBuilder($queryBuilder, 'propertyName', new \DateTime('9999-12-31 23:59:59'), [ // @phpstan-ignore argument.type (Only the used options)
            'comparator' => $comparator,
            'precision' => $precision,
            'search_alias' => 't.datetime',
        ]);

        $this->assertEquals($expectedIds, $queryBuilder->executeQuery()->fetchFirstColumn());
    }

    /**
     * @return array<array<mixed>>
     */
    public static function getTestResultsWithLastPeriodOfYear9999Provider(): array
    {
        return [
            [DatePrecision::Day, Comparator::Equal, [2, 3]],
            [DatePrecision::Day, Comparator::GreaterThanOrEqual, [2, 3]],
            [DatePrecision::Day, Comparator::GreaterThan, []],
            [DatePrecision::Day, Comparator::LessThanOrEqual, [1, 2, 3]],
            [DatePrecision::Day, Comparator::LessThan, [1]],

            [DatePrecision::Second, Comparator::Equal, [3]],
            [DatePrecision::Second, Comparator::GreaterThanOrEqual, [3]],
            [DatePrecision::Second, Comparator::GreaterThan, []],
            [DatePrecision::Second, Comparator::LessThanOrEqual, [1, 2, 3]],
            [DatePrecision::Second, Comparator::LessThan, [1, 2]],
        ];
    }

    /**
     * @param array<string>|string $modelData
     */
    #[DataProvider('getTestInvalidInputProvider')]
    public function testInvalidInput(array|string $modelData): void
    {
        $crud = $this->createCrud($this->createCrudConfig('e.name', $modelData));
        $this->getSearchFormBuilder($crud)->addFilter('propertyName', DateFilter::class, [
            'comparator' => Comparator::GreaterThan,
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

    #[DataProvider('getTestSubmitProvider')]
    public function testSubmit(DatePrecision $precision, ?string $submittedData, ?\DateTime $expectedModelData, string $expectedViewData): void
    {
        $crud = $this->createCrud($this->createCrudConfig('e.name'));
        $this->getSearchFormBuilder($crud)->addFilter('propertyName', DateFilter::class, [
            'comparator' => Comparator::GreaterThan,
            'precision' => $precision,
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
            [DatePrecision::Day, null, null, ''],
            [DatePrecision::Day, '', null, ''],
            [DatePrecision::Day, '2021-04-01', new \DateTime('2021-04-01 00:00:00'), '2021-04-01'],

            // With time
            [DatePrecision::Minute, null, null, ''],
            [DatePrecision::Minute, '', null, ''],
            [DatePrecision::Minute, '2021-04-01T13:10', new \DateTime('2021-04-01 13:10:00'), '2021-04-01T13:10'],

            // With seconds
            [DatePrecision::Second, '2021-04-01T13:10:20', new \DateTime('2021-04-01 13:10:20'), '2021-04-01T13:10:20'],
        ];
    }

    /**
     * @param array<string, string>|string $submittedData
     */
    #[DataProvider('getTestSubmitInvalidFormatProvider')]
    public function testSubmitInvalidFormat(array|string $submittedData): void
    {
        $crud = $this->createCrud($this->createCrudConfig('e.name'));
        $this->getSearchFormBuilder($crud)->addFilter('propertyName', DateFilter::class, [
            'comparator' => Comparator::GreaterThan,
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
     * @param array<string, mixed> $parametersExpected
     */
    #[DataProvider('getTestViewAndQueryBuilderWithSingleTextWidgetProvider')]
    public function testViewAndQueryBuilderWithSingleTextWidget(?\DateTime $modelData, DatePrecision $precision, Comparator $comparator, string $expectedViewData, ?string $whereExpected, array $parametersExpected): void
    {
        $crud = $this->createCrud($this->createCrudConfig('e.createdAt', $modelData));
        $this->getSearchFormBuilder($crud)->addFilter('propertyName', DateFilter::class, [
            'comparator' => $comparator,
            'precision' => $precision,
            'type_options' => [
                'widget' => 'single_text',
                'format' => (DatePrecision::Minute === $precision) ? 'dd/MM/yyyy HH:mm' : 'dd/MM/yyyy',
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
            [null, DatePrecision::Day, Comparator::GreaterThan, '', null, []],
            [null, DatePrecision::Minute, Comparator::GreaterThan, '', null, []],

            // Not empty value
            [$inputValue, DatePrecision::Day, Comparator::GreaterThan, '01/04/2021', 'e.createdAt >= :value_date_inf_propertyName', ['value_date_inf_propertyName' => '2021-04-02']],
            [$inputValue, DatePrecision::Minute, Comparator::GreaterThan, '01/04/2021 13:10', 'e.createdAt >= :value_date_inf_propertyName', ['value_date_inf_propertyName' => '2021-04-01 13:11:00']],
        ];
    }

    #[DataProvider('getTestSubmitWithSingleTextWidgetProvider')]
    public function testSubmitWithSingleTextWidget(DatePrecision $precision, ?string $submittedData, ?\DateTime $expectedModelData, string $expectedViewData): void
    {
        $crud = $this->createCrud($this->createCrudConfig('e.name'));
        $this->getSearchFormBuilder($crud)->addFilter('propertyName', DateFilter::class, [
            'comparator' => Comparator::GreaterThan,
            'precision' => $precision,
            'type_options' => [
                'widget' => 'single_text',
                'format' => (DatePrecision::Minute === $precision) ? 'dd/MM/yyyy HH:mm' : 'dd/MM/yyyy',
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
            [DatePrecision::Day, null, null, ''],
            [DatePrecision::Day, '', null, ''],
            [DatePrecision::Day, '01/04/2021', new \DateTime('2021-04-01 00:00:00'), '01/04/2021'],

            // With time
            [DatePrecision::Minute, null, null, ''],
            [DatePrecision::Minute, '', null, ''],
            [DatePrecision::Minute, '01/04/2021 13:10', new \DateTime('2021-04-01 13:10:00'), '01/04/2021 13:10'],
        ];
    }
}
