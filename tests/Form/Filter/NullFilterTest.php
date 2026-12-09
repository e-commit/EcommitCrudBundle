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

use Ecommit\CrudBundle\Form\Filter\NullFilter;
use PHPUnit\Framework\Attributes\DataProvider;

class NullFilterTest extends AbstractFilterTestCase
{
    /** @var class-string<NullFilter> */
    public const TEST_FILTER = NullFilter::class;

    /**
     * @param array<string, mixed> $parametersExpected
     */
    #[DataProvider('getTestViewAndQueryBuilderProvider')]
    public function testViewAndQueryBuilder(?bool $modelData, bool $expectedChecked, ?string $whereExpected, array $parametersExpected): void
    {
        $crud = $this->createCrud($this->createCrudConfig('e.name', $modelData));
        $this->getSearchFormBuilder($crud)->addFilter('propertyName', static::TEST_FILTER);
        $view = $this->createFormAndGetFormView($crud);

        $this->assertSame('1', $this->getVars($view->children['propertyName'])['value']);
        $this->assertSame($expectedChecked, $this->getVars($view->children['propertyName'])['checked']);

        $this->checkQueryBuilder($crud, $whereExpected, $parametersExpected);
    }

    /**
     * @return array<array<mixed>>
     */
    public static function getTestViewAndQueryBuilderProvider(): array
    {
        return [
            // Null value
            [null, false, null, []],

            // Not checked
            [false, false, null, []],

            // Checked
            [true, true, 'e.name IS NULL', []],
        ];
    }

    #[DataProvider('getTestSubmitProvider')]
    public function testSubmit(?string $submittedData, bool $expectedModelData): void
    {
        $crud = $this->createCrud($this->createCrudConfig('e.name'));
        $this->getSearchFormBuilder($crud)->addFilter('propertyName', static::TEST_FILTER);

        $form = $this->createAndGetForm($crud);
        $form->submit([
            'propertyName' => $submittedData,
        ]);

        $field = $form->get('propertyName');
        $this->assertTrue($field->isSynchronized());
        $this->assertTrue($field->isValid());
        $this->assertSame($expectedModelData, $field->getData());
    }

    /**
     * @return array<array<mixed>>
     */
    public static function getTestSubmitProvider(): array
    {
        return [
            [null, false],
            ['', true],
            ['0', true],
            ['2', true],
            ['1', true],
        ];
    }

    public function testSubmitYesNo(): void
    {
        foreach (['T' => true, 'F' => true, '' => true, 'bad' => false] as $submittedData => $expectedValid) {
            $crud = $this->createCrud($this->createCrudConfig('e.name'));
            $this->getSearchFormBuilder($crud)->addFilter('propertyName', static::TEST_FILTER, ['yes_no' => true]);
            $form = $this->createAndGetForm($crud);
            $form->submit([
                'propertyName' => $submittedData,
            ]);

            $field = $form->get('propertyName');
            $this->assertSame($expectedValid, $field->isValid());
            $this->assertSame(\in_array($submittedData, ['T', 'F'], true) ? $submittedData : null, $field->getData());
        }
    }

    /**
     * @param array<string> $expectedNames
     */
    #[DataProvider('getTestResultsProvider')]
    public function testResults(bool $yesNo, mixed $value, array $expectedNames): void
    {
        $connection = $this->em->getConnection();
        $connection->executeStatement('CREATE TEMPORARY TABLE test_null (name VARCHAR(10), date DATE)');
        $connection->executeStatement("INSERT INTO test_null VALUES ('not null', '2021-04-01'), ('null', NULL)");

        $queryBuilder = $connection->createQueryBuilder()
            ->select('t.name')
            ->from('test_null', 't')
            ->orderBy('t.name');
        $filterClass = static::TEST_FILTER;
        (new $filterClass())->updateQueryBuilder($queryBuilder, 'propertyName', $value, [ // @phpstan-ignore argument.type (Only the used options)
            'yes_no' => $yesNo,
            'search_alias' => 't.date',
        ]);

        $this->assertSame($expectedNames, $queryBuilder->executeQuery()->fetchFirstColumn());
    }

    /**
     * @return array<array<mixed>>
     */
    public static function getTestResultsProvider(): array
    {
        return [
            // Checkbox
            [false, null, ['not null', 'null']],
            [false, false, ['not null', 'null']],
            [false, true, ['null']],

            // Yes / No
            [true, null, ['not null', 'null']],
            [true, 'T', ['null']],
            [true, 'F', ['not null']],
            [true, true, ['not null', 'null']], // Value of the checkbox (old session)
        ];
    }
}
