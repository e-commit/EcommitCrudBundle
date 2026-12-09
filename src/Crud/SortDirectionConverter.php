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

namespace Ecommit\CrudBundle\Crud;

/**
 * Format used in the URLs, the database, the sessions and the DBAL queries.
 *
 * @internal
 */
final class SortDirectionConverter
{
    /**
     * @return 'ASC'|'DESC'
     */
    public static function toString(\SortDirection $sortDirection): string
    {
        return (\SortDirection::Ascending === $sortDirection) ? 'ASC' : 'DESC';
    }

    public static function fromString(string $sortDirection): ?\SortDirection
    {
        return match ($sortDirection) {
            'ASC' => \SortDirection::Ascending,
            'DESC' => \SortDirection::Descending,
            default => null,
        };
    }
}
