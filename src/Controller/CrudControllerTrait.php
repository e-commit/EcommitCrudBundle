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

use Ecommit\CrudBundle\Crud\Crud;
use Ecommit\CrudBundle\Crud\CrudConfig;
use Ecommit\CrudBundle\Crud\CrudFactory;
use Ecommit\CrudBundle\Crud\CrudResponseGenerator;
use Symfony\Component\HttpFoundation\Response;

/**
 * @phpstan-import-type CrudOptions from Crud
 * @phpstan-import-type CrudResponseGeneratorOptions from CrudResponseGenerator
 *
 * Type of the query builder of the CRUD (required, like in the Searchers): e.g. "@extends AbstractCrudController<\Doctrine\ORM\QueryBuilder>"
 *
 * @template TQueryBuilder of \Doctrine\ORM\QueryBuilder|\Doctrine\DBAL\Query\QueryBuilder|\Ecommit\CrudBundle\Crud\QueryBuilderInterface
 */
trait CrudControllerTrait
{
    /**
     * @return CrudOptions
     */
    abstract protected function getCrudOptions(): array;

    /**
     * @param 'index'|'list'|'search' $action
     */
    abstract protected function getTemplateName(string $action): string;

    protected function createCrudConfig(?string $sessionName = null): CrudConfig
    {
        return new CrudConfig($sessionName);
    }

    /**
     * @param CrudOptions $options
     *
     * @return Crud<TQueryBuilder>
     */
    final protected function createCrud(array $options): Crud
    {
        /** @var Crud<TQueryBuilder> $crud Type of the query builder declared by the controller */
        $crud = $this->container->get(CrudFactory::class)->create($options);

        return $crud;
    }

    public function getCrudResponse(): Response
    {
        $crud = $this->createCrud($this->getCrudOptions());

        return $this->container->get(CrudResponseGenerator::class)->getResponse($crud, $this->getCrudResponseGeneratorOptions());
    }

    public function getAjaxCrudResponse(): Response
    {
        $crud = $this->createCrud($this->getCrudOptions());

        return $this->container->get(CrudResponseGenerator::class)->getAjaxResponse($crud, $this->getCrudResponseGeneratorOptions());
    }

    /**
     * @return CrudResponseGeneratorOptions
     */
    protected function getCrudResponseGeneratorOptions(): array
    {
        return [
            'template_generator' => $this->getTemplateName(...),
            'before_build' => $this->beforeBuild(...),
            'after_build' => $this->afterBuild(...),
        ];
    }

    /**
     * @param Crud<TQueryBuilder>  $crud
     * @param array<string, mixed> $data
     *
     * @return array<string, mixed>
     */
    protected function beforeBuild(Crud $crud, array $data): array
    {
        return $data;
    }

    /**
     * @param Crud<TQueryBuilder>  $crud
     * @param array<string, mixed> $data
     *
     * @return array<string, mixed>
     */
    protected function afterBuild(Crud $crud, array $data): array
    {
        return $data;
    }

    /**
     * @return array<string>
     */
    protected static function getCrudRequiredServices(): array
    {
        return [
            CrudFactory::class,
            CrudResponseGenerator::class,
        ];
    }
}
