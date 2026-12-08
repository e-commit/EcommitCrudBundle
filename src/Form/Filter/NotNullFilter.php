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

namespace Ecommit\CrudBundle\Form\Filter;

class NotNullFilter extends NullFilter
{
    public function updateQueryBuilder(mixed $queryBuilder, string $property, mixed $value, array $options): void
    {
        $this->addCondition($queryBuilder, $value, $options, 'IS NOT NULL', 'IS NULL');
    }
}
