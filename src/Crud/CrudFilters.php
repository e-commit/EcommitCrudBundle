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

use Ecommit\CrudBundle\Form\Filter\FilterInterface;
use Psr\Container\ContainerInterface;
use Symfony\Component\DependencyInjection\ServiceLocator;

/**
 * @internal Registry of the filters, used by SearchFormBuilder
 */
final class CrudFilters
{
    /**
     * @param ServiceLocator<FilterInterface<\Doctrine\ORM\QueryBuilder|\Doctrine\DBAL\Query\QueryBuilder|QueryBuilderInterface, array<string, mixed>>> $container
     */
    public function __construct(private ContainerInterface $container)
    {
    }

    public function has(string $filter): bool
    {
        return $this->container->has($filter);
    }

    /**
     * @return FilterInterface<\Doctrine\ORM\QueryBuilder|\Doctrine\DBAL\Query\QueryBuilder|QueryBuilderInterface, array<string, mixed>>
     */
    public function get(string $filter): FilterInterface
    {
        return $this->container->get($filter);
    }
}
