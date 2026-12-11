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
     * @param array<string, mixed> $expectedViewData
     * @param array<string, mixed> $parametersExpected
     */
    #[DataProvider('getTestViewAndQueryBuilderProvider')]
    public function testViewAndQueryBuilder(?\DateTimeInterface $modelData, DatePrecision $precision, Comparator $comparator, array $expectedViewData, ?string $whereExpected, array $parametersExpected): void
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
            [null, DatePrecision::Day, Comparator::GreaterThan, ['year' => '', 'month' => '', 'day' => ''], null, []],
            [null, DatePrecision::Day, Comparator::GreaterEqual, ['year' => '', 'month' => '', 'day' => ''], null, []],
            [null, DatePrecision::Day, Comparator::SmallerThan, ['year' => '', 'month' => '', 'day' => ''], null, []],
            [null, DatePrecision::Day, Comparator::SmallerEqual, ['year' => '', 'month' => '', 'day' => ''], null, []],
            [null, DatePrecision::Day, Comparator::Equal, ['year' => '', 'month' => '', 'day' => ''], null, []],

            [null, DatePrecision::Minute, Comparator::GreaterThan, ['date' => ['year' => '', 'month' => '', 'day' => ''], 'time' => ['hour' => '', 'minute' => '']], null, []],
            [null, DatePrecision::Minute, Comparator::GreaterEqual, ['date' => ['year' => '', 'month' => '', 'day' => ''], 'time' => ['hour' => '', 'minute' => '']], null, []],
            [null, DatePrecision::Minute, Comparator::SmallerThan, ['date' => ['year' => '', 'month' => '', 'day' => ''], 'time' => ['hour' => '', 'minute' => '']], null, []],
            [null, DatePrecision::Minute, Comparator::SmallerEqual, ['date' => ['year' => '', 'month' => '', 'day' => ''], 'time' => ['hour' => '', 'minute' => '']], null, []],
            [null, DatePrecision::Minute, Comparator::Equal, ['date' => ['year' => '', 'month' => '', 'day' => ''], 'time' => ['hour' => '', 'minute' => '']], null, []],

            [null, DatePrecision::Second, Comparator::Equal, ['date' => ['year' => '', 'month' => '', 'day' => ''], 'time' => ['hour' => '', 'minute' => '', 'second' => '']], null, []],
        ];

        // Not empty value
        foreach ([new \DateTimeImmutable('2021-04-01 13:10:20'), new \DateTime('2021-04-01 13:10:20')] as $inputDate) {
            $data = array_merge($data, [
                [$inputDate, DatePrecision::Day, Comparator::GreaterThan, ['year' => '2021', 'month' => '4', 'day' => '1'], 'e.createdAt > :value_date_propertyName', ['value_date_propertyName' => '2021-04-01 23:59:59']],
                [$inputDate, DatePrecision::Day, Comparator::GreaterEqual, ['year' => '2021', 'month' => '4', 'day' => '1'], 'e.createdAt >= :value_date_propertyName', ['value_date_propertyName' => '2021-04-01']],
                [$inputDate, DatePrecision::Day, Comparator::SmallerThan, ['year' => '2021', 'month' => '4', 'day' => '1'], 'e.createdAt < :value_date_propertyName', ['value_date_propertyName' => '2021-04-01']],
                [$inputDate, DatePrecision::Day, Comparator::SmallerEqual, ['year' => '2021', 'month' => '4', 'day' => '1'], 'e.createdAt <= :value_date_propertyName', ['value_date_propertyName' => '2021-04-01 23:59:59']],
                [$inputDate, DatePrecision::Day, Comparator::Equal, ['year' => '2021', 'month' => '4', 'day' => '1'], 'e.createdAt >= :value_date_inf_propertyName AND e.createdAt <= :value_date_sup_propertyName', ['value_date_inf_propertyName' => '2021-04-01', 'value_date_sup_propertyName' => '2021-04-01 23:59:59']],

                [$inputDate, DatePrecision::Minute, Comparator::GreaterThan, ['date' => ['year' => '2021', 'month' => '4', 'day' => '1'], 'time' => ['hour' => '13', 'minute' => '10']], 'e.createdAt > :value_date_propertyName', ['value_date_propertyName' => '2021-04-01 13:10:59']],
                [$inputDate, DatePrecision::Minute, Comparator::GreaterEqual, ['date' => ['year' => '2021', 'month' => '4', 'day' => '1'], 'time' => ['hour' => '13', 'minute' => '10']], 'e.createdAt >= :value_date_propertyName', ['value_date_propertyName' => '2021-04-01 13:10:00']],
                [$inputDate, DatePrecision::Minute, Comparator::SmallerThan, ['date' => ['year' => '2021', 'month' => '4', 'day' => '1'], 'time' => ['hour' => '13', 'minute' => '10']], 'e.createdAt < :value_date_propertyName', ['value_date_propertyName' => '2021-04-01 13:10:00']],
                [$inputDate, DatePrecision::Minute, Comparator::SmallerEqual, ['date' => ['year' => '2021', 'month' => '4', 'day' => '1'], 'time' => ['hour' => '13', 'minute' => '10']], 'e.createdAt <= :value_date_propertyName', ['value_date_propertyName' => '2021-04-01 13:10:59']],
                [$inputDate, DatePrecision::Minute, Comparator::Equal, ['date' => ['year' => '2021', 'month' => '4', 'day' => '1'], 'time' => ['hour' => '13', 'minute' => '10']], 'e.createdAt >= :value_date_inf_propertyName AND e.createdAt <= :value_date_sup_propertyName', ['value_date_inf_propertyName' => '2021-04-01 13:10:00', 'value_date_sup_propertyName' => '2021-04-01 13:10:59']],

                [$inputDate, DatePrecision::Second, Comparator::GreaterThan, ['date' => ['year' => '2021', 'month' => '4', 'day' => '1'], 'time' => ['hour' => '13', 'minute' => '10', 'second' => '20']], 'e.createdAt > :value_date_propertyName', ['value_date_propertyName' => '2021-04-01 13:10:20']],
                [$inputDate, DatePrecision::Second, Comparator::SmallerThan, ['date' => ['year' => '2021', 'month' => '4', 'day' => '1'], 'time' => ['hour' => '13', 'minute' => '10', 'second' => '20']], 'e.createdAt < :value_date_propertyName', ['value_date_propertyName' => '2021-04-01 13:10:20']],
                [$inputDate, DatePrecision::Second, Comparator::Equal, ['date' => ['year' => '2021', 'month' => '4', 'day' => '1'], 'time' => ['hour' => '13', 'minute' => '10', 'second' => '20']], 'e.createdAt >= :value_date_inf_propertyName AND e.createdAt <= :value_date_sup_propertyName', ['value_date_inf_propertyName' => '2021-04-01 13:10:20', 'value_date_sup_propertyName' => '2021-04-01 13:10:20']],
            ]);
        }

        return $data;
    }

    /**
     * @param array<int> $expectedIds
     */
    #[DataProvider('getTestResultsProvider')]
    public function testResults(Comparator $comparator, array $expectedIds): void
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
        $connection->executeStatement("INSERT INTO test_date VALUES (1, '2021-04-01 13:09:59'), (2, '2021-04-01 13:10:00'), (3, '2021-04-01 13:10:59'), (4, '2021-04-01 13:11:00')");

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
        return [
            [Comparator::Equal, [2, 3]],
            [Comparator::GreaterEqual, [2, 3, 4]],
            [Comparator::GreaterThan, [4]],
            [Comparator::SmallerEqual, [1, 2, 3]],
            [Comparator::SmallerThan, [1]],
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

    /**
     * @param array<string, mixed>|null $submittedData
     * @param array<string, mixed>      $expectedViewData
     */
    #[DataProvider('getTestSubmitProvider')]
    public function testSubmit(DatePrecision $precision, ?array $submittedData, ?\DateTime $expectedModelData, array $expectedViewData): void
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
            [DatePrecision::Day, null, null, ['year' => '', 'month' => '', 'day' => '']],
            [DatePrecision::Day, ['year' => '', 'month' => '', 'day' => ''], null, ['year' => '', 'month' => '', 'day' => '']],
            [DatePrecision::Day, ['year' => '2021', 'month' => '4', 'day' => '1'], new \DateTime('2021-04-01 00:00:00'), ['year' => '2021', 'month' => '4', 'day' => '1']],

            // With time
            [DatePrecision::Minute, null, null, ['date' => ['year' => '', 'month' => '', 'day' => ''], 'time' => ['hour' => '', 'minute' => '']]],
            [DatePrecision::Minute, ['date' => ['year' => '', 'month' => '', 'day' => ''], 'time' => ['hour' => '', 'minute' => '']], null, ['date' => ['year' => '', 'month' => '', 'day' => ''], 'time' => ['hour' => '', 'minute' => '']]],
            [DatePrecision::Minute, ['date' => ['year' => '2021', 'month' => '4', 'day' => '1'], 'time' => ['hour' => '13', 'minute' => '10']], new \DateTime('2021-04-01 13:10:00'), ['date' => ['year' => '2021', 'month' => '4', 'day' => '1'], 'time' => ['hour' => '13', 'minute' => '10']]],

            // With seconds
            [DatePrecision::Second, ['date' => ['year' => '2021', 'month' => '4', 'day' => '1'], 'time' => ['hour' => '13', 'minute' => '10', 'second' => '20']], new \DateTime('2021-04-01 13:10:20'), ['date' => ['year' => '2021', 'month' => '4', 'day' => '1'], 'time' => ['hour' => '13', 'minute' => '10', 'second' => '20']]],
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
            [$inputValue, DatePrecision::Day, Comparator::GreaterThan, '01/04/2021', 'e.createdAt > :value_date_propertyName', ['value_date_propertyName' => '2021-04-01 23:59:59']],
            [$inputValue, DatePrecision::Minute, Comparator::GreaterThan, '01/04/2021 13:10', 'e.createdAt > :value_date_propertyName', ['value_date_propertyName' => '2021-04-01 13:10:59']],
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
