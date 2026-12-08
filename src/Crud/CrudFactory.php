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

use Psr\Container\ContainerInterface;
use Symfony\Component\DependencyInjection\ServiceLocator;

/**
 * @phpstan-import-type CrudOptions from Crud
 */
final class CrudFactory
{
    /**
     * @param ServiceLocator<mixed> $container
     */
    public function __construct(private ContainerInterface $container)
    {
    }

    /**
     * @param CrudOptions $options
     */
    public function create(array $options): Crud
    {
        return new Crud($options, $this->container);
    }
}
