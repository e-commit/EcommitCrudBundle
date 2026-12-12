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

/**
 * Matching of the entered text in TextFilter.
 */
enum TextMatch
{
    case Contains;
    case StartsWith;
    case EndsWith;
    case Exact;
}
