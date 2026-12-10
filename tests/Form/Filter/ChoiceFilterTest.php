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

use Ecommit\CrudBundle\Form\Filter\ChoiceFilter;
use Ecommit\CrudBundle\Tests\Functional\App\Enum\Status;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Component\Form\Extension\Core\Type\LanguageType;

class ChoiceFilterTest extends AbstractFilterTestCase
{
    /**
     * @param array<string>|string|null $modelData
     * @param array<string>|string      $expectedViewData
     * @param array<string, mixed>      $parametersExpected
     */
    #[DataProvider('getTestViewAndQueryBuilderProvider')]
    public function testViewAndQueryBuilder(array|string|null $modelData, bool $multiple, array|string $expectedViewData, ?string $whereExpected, array $parametersExpected): void
    {
        $crud = $this->createCrud($this->createCrudConfig('e.tag', $modelData));
        $this->getSearchFormBuilder($crud)->addFilter('propertyName', ChoiceFilter::class, [
            'choices' => ['val1' => '1', 'val2' => '2'],
            'multiple' => $multiple,
        ]);
        $view = $this->createFormAndGetFormView($crud);

        $this->assertEquals($expectedViewData, $this->getVars($view->children['propertyName'])['value']);

        $this->checkQueryBuilder($crud, $whereExpected, $parametersExpected);
    }

    /**
     * @return array<array<mixed>>
     */
    public static function getTestViewAndQueryBuilderProvider(): array
    {
        return [
            // No multiple
            [null, false, '', null, []],
            ['', false, '', null, []],
            ['2', false, '2', 'e.tag = :value_collectionpropertyName', ['value_collectionpropertyName' => '2']],
            ['5', false, '', 'e.tag = :value_collectionpropertyName', ['value_collectionpropertyName' => '5']], // Not exists

            // Multiple
            [null, true, [], null, []],
            [[], true, [], null, []],
            [['2'], true, ['2'], 'e.tag IN (:value_collectionpropertyName)', ['value_collectionpropertyName' => ['2']]],
            [['5'], true, [], 'e.tag IN (:value_collectionpropertyName)', ['value_collectionpropertyName' => ['5']]], // Not exists
        ];
    }

    /**
     * @param Status|array<Status> $modelData
     * @param array<string, mixed> $parametersExpected
     */
    #[DataProvider('getTestQueryBuilderWithBackedEnumProvider')]
    public function testQueryBuilderWithBackedEnum(Status|array $modelData, bool $multiple, string $whereExpected, array $parametersExpected): void
    {
        $crud = $this->createCrud($this->createCrudConfig('e.tag', $modelData));
        $this->getSearchFormBuilder($crud)->addFilter('propertyName', ChoiceFilter::class, [
            'choices' => Status::cases(),
            'multiple' => $multiple,
        ]);
        $this->createFormAndGetFormView($crud);

        $this->checkQueryBuilder($crud, $whereExpected, $parametersExpected);
    }

    /**
     * @return array<array<mixed>>
     */
    public static function getTestQueryBuilderWithBackedEnumProvider(): array
    {
        return [
            [Status::Disabled, false, 'e.tag = :value_collectionpropertyName', ['value_collectionpropertyName' => '2']],
            [[Status::Disabled], true, 'e.tag IN (:value_collectionpropertyName)', ['value_collectionpropertyName' => ['2']]],
        ];
    }

    public function testQueryBuilderWithPureEnum(): void
    {
        $crud = $this->createCrud($this->createCrudConfig('e.tag', \SortDirection::Ascending));
        $this->getSearchFormBuilder($crud)->addFilter('propertyName', ChoiceFilter::class, [
            'choices' => \SortDirection::cases(),
        ]);
        $this->createFormAndGetFormView($crud);

        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('The enum "SortDirection" is not a backed enum: it cannot be used to filter.');
        $crud->build();
    }

    public function testInvalidMin(): void
    {
        $crud = $this->createCrud($this->createCrudConfig('e.tag', ['1', '2']));
        $this->getSearchFormBuilder($crud)->addFilter('propertyName', ChoiceFilter::class, [
            'choices' => ['val1' => '1', 'val2' => '2'],
            'multiple' => true,
            'min_elements' => 3,
        ]);

        $this->checkQueryBuilder($crud, null, []);
    }

    public function testInvalidMax(): void
    {
        $crud = $this->createCrud($this->createCrudConfig('e.tag', ['1', '2']));
        $this->getSearchFormBuilder($crud)->addFilter('propertyName', ChoiceFilter::class, [
            'choices' => ['val1' => '1', 'val2' => '2'],
            'multiple' => true,
            'max_elements' => 1,
        ]);

        $this->checkQueryBuilder($crud, null, []);
    }

    /**
     * @param array<string>|string|null $submittedData
     * @param array<string>|string|null $expectedModelData
     * @param array<string>|string      $expectedViewData
     */
    #[DataProvider('getTestSubmitProvider')]
    public function testSubmit(array|string|null $submittedData, bool $multiple, array|string|null $expectedModelData, array|string $expectedViewData): void
    {
        $crud = $this->createCrud($this->createCrudConfig('e.name'));
        $this->getSearchFormBuilder($crud)->addFilter('propertyName', ChoiceFilter::class, [
            'choices' => ['val1' => '1', 'val2' => '2'],
            'multiple' => $multiple,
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
            // No multiple
            [null, false, null, ''],
            ['', false, null, ''],
            ['1', false, '1', '1'],

            // Multiple
            [null, true, [], []],
            [[], true, [], []],
            [['1'], true, ['1'], ['1']],
        ];
    }

    /**
     * @param array<string>|string $submittedData
     */
    #[DataProvider('getTestSubmitInvalidFormatProvider')]
    public function testSubmitInvalidFormat(array|string $submittedData, bool $multiple): void
    {
        $crud = $this->createCrud($this->createCrudConfig('e.name'));
        $this->getSearchFormBuilder($crud)->addFilter('propertyName', ChoiceFilter::class, [
            'choices' => ['val1' => '1', 'val2' => '2'],
            'multiple' => $multiple,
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
            // No multiple
            [['not-scalar'], false],

            // Multiple
            ['not-array', true],
        ];
    }

    public function testSubmitInvalidMinLength(): void
    {
        $crud = $this->createCrud($this->createCrudConfig('e.name'));
        $this->getSearchFormBuilder($crud)->addFilter('propertyName', ChoiceFilter::class, [
            'choices' => ['val1' => '1', 'val2' => '2'],
            'multiple' => true,
            'min_elements' => 3,
        ]);

        $form = $this->createAndGetForm($crud);
        $form->submit([
            'propertyName' => ['1'],
        ]);

        $field = $form->get('propertyName');
        $this->assertTrue($field->isSynchronized());
        $this->assertFalse($field->isValid());
        $this->assertSame(['1'], $field->getData());
    }

    public function testSubmitInvalidMaxLength(): void
    {
        $crud = $this->createCrud($this->createCrudConfig('e.name'));
        $this->getSearchFormBuilder($crud)->addFilter('propertyName', ChoiceFilter::class, [
            'choices' => ['val1' => '1', 'val2' => '2'],
            'multiple' => true,
            'max_elements' => 1,
        ]);

        $form = $this->createAndGetForm($crud);
        $form->submit([
            'propertyName' => ['1', '2'],
        ]);

        $field = $form->get('propertyName');
        $this->assertTrue($field->isSynchronized());
        $this->assertFalse($field->isValid());
        $this->assertSame(['1', '2'], $field->getData());
    }

    public function testSubmitWithoutValidation(): void
    {
        $crud = $this->createCrud($this->createCrudConfig('e.name'));
        $this->getSearchFormBuilder($crud)->addFilter('propertyName', ChoiceFilter::class, [
            'choices' => ['val1' => '1', 'val2' => '2'],
            'multiple' => true,
            'min_elements' => 3,
            'autovalidate' => false,
        ]);

        $form = $this->createAndGetForm($crud);
        $form->submit([
            'propertyName' => ['1'],
        ]);

        $field = $form->get('propertyName');
        $this->assertTrue($field->isSynchronized());
        $this->assertTrue($field->isValid());
        $this->assertSame(['1'], $field->getData());
        $this->assertSame(['1'], $field->getViewData());
    }

    public function testWithType(): void
    {
        $crud = $this->createCrud($this->createCrudConfig('e.name'));
        $this->getSearchFormBuilder($crud)->addFilter('propertyName', ChoiceFilter::class, [
            'type' => LanguageType::class,
        ]);

        $view = $this->createFormAndGetFormView($crud);

        /** @var array{block_prefixes: array<string>, choices: array<mixed>, ...<string, mixed>} $vars */
        $vars = $view['propertyName']->vars;
        $this->assertContains('language', $vars['block_prefixes']);
        $this->assertGreaterThan(0, \count($vars['choices']));
    }
}
