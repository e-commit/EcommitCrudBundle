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
 * Precision of the date entered in DateFilter: the entered value is a period (a day, a minute or a second).
 */
enum DatePrecision
{
    case Day;
    case Minute;
    case Second;
}
