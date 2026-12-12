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
use Ecommit\CrudBundle\Form\Filter\NumberFilter;

class NumberFilterTest extends IntegerFilterTest
{
    public const TEST_FILTER = NumberFilter::class;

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
            ['5.25', Comparator::Equal, '5.25', 'e.name = :value_integer_propertyName', ['value_integer_propertyName' => '5.25']],

            // Int value
            [5, Comparator::GreaterThan, '5', 'e.name > :value_integer_propertyName', ['value_integer_propertyName' => '5']],
            [5, Comparator::GreaterThanOrEqual, '5', 'e.name >= :value_integer_propertyName', ['value_integer_propertyName' => '5']],
            [5, Comparator::LessThan, '5', 'e.name < :value_integer_propertyName', ['value_integer_propertyName' => '5']],
            [5, Comparator::LessThanOrEqual, '5', 'e.name <= :value_integer_propertyName', ['value_integer_propertyName' => '5']],
            [5.25, Comparator::Equal, '5.25', 'e.name = :value_integer_propertyName', ['value_integer_propertyName' => '5.25']],
        ];
    }

    /**
     * @return array<array<mixed>>
     */
    public static function getTestSubmitProvider(): array
    {
        return [
            [null, null, ''],
            ['', null, ''],
            ['5', 5.0, '5'],
            ['5.25', 5.25, '5.25'],
            ['5,25', 5.25, '5.25'],
        ];
    }
}
