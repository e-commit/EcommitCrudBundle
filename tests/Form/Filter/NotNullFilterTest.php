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

use Ecommit\CrudBundle\Form\Filter\NotNullFilter;

class NotNullFilterTest extends NullFilterTest
{
    public const TEST_FILTER = NotNullFilter::class;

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
            [true, true, 'e.name IS NOT NULL', []],
        ];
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
            [false, true, ['not null']],

            // Yes / No
            [true, null, ['not null', 'null']],
            [true, 'T', ['not null']],
            [true, 'F', ['null']],
            [true, true, ['not null', 'null']], // Value of the checkbox (old session)
        ];
    }
}
