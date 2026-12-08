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

use Ecommit\CrudBundle\Form\Filter\IntegerFilter;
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
     * @dataProvider getTestViewAndQueryBuilderProvider
     *
     * @param IntegerFilter::GREATER_*|IntegerFilter::SMALLER_*|IntegerFilter::EQUAL $comparator
     * @param array<string, mixed>                                                   $parametersExpected
     */
    public function testViewAndQueryBuilder(string|int|float|null $modelData, string $comparator, string $expectedViewData, ?string $whereExpected, array $parametersExpected): void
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
            [null, IntegerFilter::GREATER_THAN, '', null, []],
            [null, IntegerFilter::GREATER_EQUAL, '', null, []],
            [null, IntegerFilter::SMALLER_THAN, '', null, []],
            [null, IntegerFilter::SMALLER_EQUAL, '', null, []],
            [null, IntegerFilter::EQUAL, '', null, []],

            // String value
            ['5', IntegerFilter::GREATER_THAN, '5', 'e.name > :value_integer_propertyName', ['value_integer_propertyName' => '5']],
            ['5', IntegerFilter::GREATER_EQUAL, '5', 'e.name >= :value_integer_propertyName', ['value_integer_propertyName' => '5']],
            ['5', IntegerFilter::SMALLER_THAN, '5', 'e.name < :value_integer_propertyName', ['value_integer_propertyName' => '5']],
            ['5', IntegerFilter::SMALLER_EQUAL, '5', 'e.name <= :value_integer_propertyName', ['value_integer_propertyName' => '5']],
            ['5', IntegerFilter::EQUAL, '5', 'e.name = :value_integer_propertyName', ['value_integer_propertyName' => '5']],

            // Int value
            [5, IntegerFilter::GREATER_THAN, '5', 'e.name > :value_integer_propertyName', ['value_integer_propertyName' => '5']],
            [5, IntegerFilter::GREATER_EQUAL, '5', 'e.name >= :value_integer_propertyName', ['value_integer_propertyName' => '5']],
            [5, IntegerFilter::SMALLER_THAN, '5', 'e.name < :value_integer_propertyName', ['value_integer_propertyName' => '5']],
            [5, IntegerFilter::SMALLER_EQUAL, '5', 'e.name <= :value_integer_propertyName', ['value_integer_propertyName' => '5']],
            [5, IntegerFilter::EQUAL, '5', 'e.name = :value_integer_propertyName', ['value_integer_propertyName' => '5']],
        ];
    }

    public function testInvalidInput(): void
    {
        $crud = $this->createCrud($this->createCrudConfig('e.name', ['not-scalar']));
        $this->getSearchFormBuilder($crud)->addFilter('propertyName', static::TEST_FILTER, [
            'comparator' => IntegerFilter::GREATER_THAN,
        ]);

        $this->checkQueryBuilder($crud, null, []);
    }

    /**
     * @dataProvider getTestSubmitProvider
     */
    public function testSubmit(?string $submittedData, int|float|null $expectedModelData, string $expectedViewData): void
    {
        $crud = $this->createCrud($this->createCrudConfig('e.name'));
        $this->getSearchFormBuilder($crud)->addFilter('propertyName', static::TEST_FILTER, [
            'comparator' => IntegerFilter::GREATER_THAN,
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
     * @dataProvider getTestSubmitInvalidFormatProvider
     *
     * @param array<string>|string $submittedData
     */
    public function testSubmitInvalidFormat(array|string $submittedData): void
    {
        $crud = $this->createCrud($this->createCrudConfig('e.name'));
        $this->getSearchFormBuilder($crud)->addFilter('propertyName', static::TEST_FILTER, [
            'comparator' => IntegerFilter::GREATER_THAN,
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
