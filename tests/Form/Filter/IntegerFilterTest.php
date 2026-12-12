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
use Ecommit\CrudBundle\Form\Filter\IntegerFilter;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Component\OptionsResolver\Exception\MissingOptionsException;

class IntegerFilterTest extends AbstractFilterTestCase
{
    /** @var class-string<IntegerFilter> */
    public const TEST_FILTER = IntegerFilter::class;

    public function testOptionsAreRequired(): void
    {
        $this->expectException(MissingOptionsException::class);

        $crud = $this->createCrud($this->createCrudConfig('e.name'));
        $this->getSearchFormBuilder($crud)->addFilter('propertyName', static::TEST_FILTER);
    }

    /**
     * @param array<string, mixed> $parametersExpected
     */
    #[DataProvider('getTestViewAndQueryBuilderProvider')]
    public function testViewAndQueryBuilder(string|int|float|null $modelData, Comparator $comparator, string $expectedViewData, ?string $whereExpected, array $parametersExpected): void
    {
        $crud = $this->createCrud($this->createCrudConfig('e.name', $modelData));
        $this->getSearchFormBuilder($crud)->addFilter('propertyName', static::TEST_FILTER, [
            'comparator' => $comparator,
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
        return [
            // Null value
            [null, Comparator::GreaterThan, '', null, []],
            [null, Comparator::GreaterThanOrEqual, '', null, []],
            [null, Comparator::LessThan, '', null, []],
            [null, Comparator::LessThanOrEqual, '', null, []],
            [null, Comparator::Equal, '', null, []],

            // String value
            ['5', Comparator::GreaterThan, '5', 'e.name > :value_integer_propertyName', ['value_integer_propertyName' => '5']],
            ['5', Comparator::GreaterThanOrEqual, '5', 'e.name >= :value_integer_propertyName', ['value_integer_propertyName' => '5']],
            ['5', Comparator::LessThan, '5', 'e.name < :value_integer_propertyName', ['value_integer_propertyName' => '5']],
            ['5', Comparator::LessThanOrEqual, '5', 'e.name <= :value_integer_propertyName', ['value_integer_propertyName' => '5']],
            ['5', Comparator::Equal, '5', 'e.name = :value_integer_propertyName', ['value_integer_propertyName' => '5']],

            // Int value
            [5, Comparator::GreaterThan, '5', 'e.name > :value_integer_propertyName', ['value_integer_propertyName' => '5']],
            [5, Comparator::GreaterThanOrEqual, '5', 'e.name >= :value_integer_propertyName', ['value_integer_propertyName' => '5']],
            [5, Comparator::LessThan, '5', 'e.name < :value_integer_propertyName', ['value_integer_propertyName' => '5']],
            [5, Comparator::LessThanOrEqual, '5', 'e.name <= :value_integer_propertyName', ['value_integer_propertyName' => '5']],
            [5, Comparator::Equal, '5', 'e.name = :value_integer_propertyName', ['value_integer_propertyName' => '5']],
        ];
    }

    public function testInvalidInput(): void
    {
        $crud = $this->createCrud($this->createCrudConfig('e.name', ['not-scalar']));
        $this->getSearchFormBuilder($crud)->addFilter('propertyName', static::TEST_FILTER, [
            'comparator' => Comparator::GreaterThan,
        ]);

        $this->checkQueryBuilder($crud, null, []);
    }

    #[DataProvider('getTestSubmitProvider')]
    public function testSubmit(?string $submittedData, int|float|null $expectedModelData, string $expectedViewData): void
    {
        $crud = $this->createCrud($this->createCrudConfig('e.name'));
        $this->getSearchFormBuilder($crud)->addFilter('propertyName', static::TEST_FILTER, [
            'comparator' => Comparator::GreaterThan,
        ]);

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
            ['5', 5, '5'],
        ];
    }

    /**
     * @param array<string>|string $submittedData
     */
    #[DataProvider('getTestSubmitInvalidFormatProvider')]
    public function testSubmitInvalidFormat(array|string $submittedData): void
    {
        $crud = $this->createCrud($this->createCrudConfig('e.name'));
        $this->getSearchFormBuilder($crud)->addFilter('propertyName', static::TEST_FILTER, [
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
            [['not-scalar']],
            ['aaa'],
        ];
    }
}
