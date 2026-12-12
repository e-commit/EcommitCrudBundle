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

namespace Ecommit\CrudBundle\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;

/**
 * Type of the query builder of the CRUD (required, like in the Searchers): e.g. "@extends AbstractCrudController<\Doctrine\ORM\QueryBuilder>".
 *
 * @template TQueryBuilder of \Doctrine\ORM\QueryBuilder|\Doctrine\DBAL\Query\QueryBuilder|\Ecommit\CrudBundle\Crud\QueryBuilderInterface
 */
abstract class AbstractCrudController extends AbstractController
{
    /** @use CrudControllerTrait<TQueryBuilder> */
    use CrudControllerTrait;

    public static function getSubscribedServices(): array
    {
        return array_merge(
            parent::getSubscribedServices(),
            self::getCrudRequiredServices()
        );
    }
}
