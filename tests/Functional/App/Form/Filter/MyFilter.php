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

namespace Ecommit\CrudBundle\Tests\Functional\App\Form\Filter;

use Ecommit\CrudBundle\Form\Filter\AbstractFilter;

/**
 * @extends AbstractFilter<\Doctrine\ORM\QueryBuilder>
 */
class MyFilter extends AbstractFilter
{
    public function supportsQueryBuilder(object $queryBuilder): bool
    {
        return $queryBuilder instanceof \Doctrine\ORM\QueryBuilder;
    }
}
