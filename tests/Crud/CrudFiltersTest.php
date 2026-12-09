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

use Doctrine\DBAL\Connection;
use Doctrine\ORM\EntityManagerInterface;
use Ecommit\CrudBundle\Crud\CrudFilters;
use Ecommit\CrudBundle\Crud\Http\QueryBuilder as HttpQueryBuilder;
use Ecommit\CrudBundle\Form\Filter;
use Ecommit\CrudBundle\Form\Filter\FilterInterface;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Symfony\Component\DependencyInjection\ServiceLocator;

class CrudFiltersTest extends TestCase
{
    protected CrudFilters $crudFilters;

    protected function setUp(): void
    {
        $this->crudFilters = $this->createCrudFilters();
    }

    #[DataProvider('getTestHasProvider')]
    public function testHas(string $filter, bool $expected): void
    {
        $this->assertSame($expected, $this->crudFilters->has($filter));
    }

    /**
     * @return array<array<mixed>>
     */
    public static function getTestHasProvider(): array
    {
        return [
            ['filter_1', true],
            ['bad_filer', false],
        ];
    }

    public function testGet(): void
    {
        $filter = $this->crudFilters->get('filter_1');
        $this->assertInstanceOf(FilterInterface::class, $filter);
    }

    /**
     * @param class-string<FilterInterface<*, *, *>> $filter
     */
    #[DataProvider('getTestBundleFiltersSupportDoctrineProvider')]
    public function testBundleFiltersSupportDoctrine(string $filter): void
    {
        $filter = new $filter();
        $this->assertTrue($filter->supportsQueryBuilder(new \Doctrine\ORM\QueryBuilder($this->createMock(EntityManagerInterface::class))));
        $this->assertTrue($filter->supportsQueryBuilder(new \Doctrine\DBAL\Query\QueryBuilder($this->createMock(Connection::class))));
        $this->assertFalse($filter->supportsQueryBuilder(new HttpQueryBuilder('http://test/url', 'GET')));
    }

    /**
     * @return array<array<mixed>>
     */
    public static function getTestBundleFiltersSupportDoctrineProvider(): array
    {
        return [
            [Filter\BooleanFilter::class],
            [Filter\ChoiceFilter::class],
            [Filter\DateFilter::class],
            [Filter\EntityAjaxFilter::class],
            [Filter\EntityFilter::class],
            [Filter\IntegerFilter::class],
            [Filter\NotNullFilter::class],
            [Filter\NullFilter::class],
            [Filter\NumberFilter::class],
            [Filter\TextFilter::class],
        ];
    }

    protected function createCrudFilters(): CrudFilters
    {
        return new CrudFilters(new ServiceLocator([
            'filter_1' => fn (): FilterInterface => $this->createFilter('filter_1'),
            'filter_2' => fn (): FilterInterface => $this->createFilter('filter_2'),
        ]));
    }

    /**
     * @return FilterInterface<\Doctrine\ORM\QueryBuilder>
     */
    protected function createFilter(string $name): FilterInterface
    {
        return $this->createMock(FilterInterface::class);
    }
}
