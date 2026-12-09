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

use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Query\Parameter;
use Doctrine\ORM\QueryBuilder;
use Doctrine\Persistence\ManagerRegistry;
use Ecommit\CrudBundle\Crud\Crud;
use Ecommit\CrudBundle\Crud\CrudConfig;
use Ecommit\CrudBundle\Crud\CrudFactory;
use Ecommit\CrudBundle\Crud\SearchFormBuilder;
use Ecommit\CrudBundle\Form\Searcher\SearcherInterface;
use Ecommit\CrudBundle\Tests\Functional\App\Entity\EntityManyToOne;
use Ecommit\CrudBundle\Tests\Functional\App\Form\Searcher\EntityToManyToOneSearcher;
use PHPUnit\Framework\MockObject\MockObject;
use Psr\Container\ContainerInterface;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Form\FormFactoryInterface;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\Form\FormView;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\HttpFoundation\Session\Session;
use Symfony\Component\HttpFoundation\Session\SessionInterface;
use Symfony\Component\HttpFoundation\Session\Storage\MockArraySessionStorage;

abstract class AbstractFilterTestCase extends KernelTestCase
{
    protected EntityManagerInterface $em;
    protected FormFactoryInterface $factory;
    protected CrudFactory $crudFactory;

    protected function setUp(): void
    {
        static::bootKernel();

        /** @var EntityManagerInterface $em */
        $em = static::getContainer()->get(ManagerRegistry::class)->getManager();
        $this->em = $em;
        $this->factory = static::getContainer()->get(FormFactoryInterface::class);

        // The real form factory renders the CSRF token using the real "request_stack" service.
        // Push a request with a session so CSRF token generation does not fail.
        $realRequest = new Request();
        $realRequest->setSession(new Session(new MockArraySessionStorage()));
        static::getContainer()->get('request_stack')->push($realRequest);

        $session = $this->createMock(SessionInterface::class);
        $session->expects($this->any())
            ->method('get')
            ->willReturn(null);
        $session->expects($this->any())
            ->method('set');

        $request = new Request();
        $request->setSession($session);
        $requestStack = $this->createMock(RequestStack::class);
        $requestStack->expects($this->any())
            ->method('getCurrentRequest')
            ->willReturn($request);

        $container = $this->createMock(ContainerInterface::class);
        $container->expects($this->any())
            ->method('get')
            ->willReturnCallback(static function (string $name) use ($requestStack) {
                if ('request_stack' === $name) {
                    return $requestStack;
                }

                return static::getContainer()->get('ecommit_crud.locator')->get($name);
            });

        $this->crudFactory = $this->getMockBuilder(CrudFactory::class)
            ->disableOriginalConstructor()
            ->getMock(); // @phpstan-ignore method.unresolvableReturnType (Final class, see BypassFinals)
        /** @var MockObject $crudFactoryMock */
        $crudFactoryMock = $this->crudFactory;
        $crudFactoryMock->method('create')->willReturnCallback(fn (array $options) => $this->getMockBuilder(Crud::class)
                ->setConstructorArgs([$options, $container])
                ->onlyMethods(['save', 'buildSearchForm']) // buildSearchForm: Disable search form creation
                ->getMock()); // @phpstan-ignore method.unresolvableReturnType (Final class, see BypassFinals)
    }

    protected function createCrudConfig(string $alias, mixed $propertyData = null): CrudConfig
    {
        $searcher = new EntityToManyToOneSearcher();
        $searcher->propertyName = $propertyData;

        $queryBuilder = $this->em->getRepository(EntityManyToOne::class)->createQueryBuilder('e');

        $crudConfig = new CrudConfig('session_name');
        $crudConfig->addColumn('propertyName', $alias, 'label1')
            ->addColumn('id', 'e.id', 'id')
            ->setQueryBuilder($queryBuilder)
            ->setMaxPerPage([5, 5, 10, 50], 5)
            ->setDefaultSort('id', \SortDirection::Ascending)
            ->createSearchForm($searcher)
            ->setRoute('user_ajax_crud');

        return $crudConfig;
    }

    protected function createCrud(CrudConfig $crudConfig): Crud
    {
        return $this->crudFactory->create($crudConfig->getOptions());
    }

    /**
     * @return array<string, mixed>
     */
    protected function getVars(FormView $view): array
    {
        /** @var array<string, mixed> $vars */
        $vars = $view->vars;

        return $vars;
    }

    protected function getSearchFormBuilder(Crud $crud): SearchFormBuilder
    {
        return $crud->getSearchFormBuilder() ?? throw new \Exception('No search form');
    }

    /**
     * @return array<int|null>
     */
    protected function getIdsFound(Crud $crud): array
    {
        /** @var QueryBuilder $queryBuilder */
        $queryBuilder = $crud->getQueryBuilder();
        /** @var array<EntityManyToOne> $entities */
        $entities = $queryBuilder->getQuery()->getResult();

        return array_map(static fn (EntityManyToOne $entity): ?int => $entity->getId(), $entities);
    }

    protected function createForm(Crud $crud): void
    {
        // Replaces "Crud::buildSearchForm" mocked
        $this->getSearchFormBuilder($crud)->createForm();
        $this->getSearchFormBuilder($crud)->getForm()->setData($crud->getSessionValues()->getSearchFormData());
    }

    /**
     * @return FormInterface<SearcherInterface<*, *, *>|null>
     */
    protected function createAndGetForm(Crud $crud): FormInterface
    {
        $this->createForm($crud);

        return $this->getSearchFormBuilder($crud)->getForm();
    }

    protected function createFormAndGetFormView(Crud $crud): FormView
    {
        $this->createForm($crud);
        $this->getSearchFormBuilder($crud)->createFormView();

        return $this->getSearchFormBuilder($crud)->getFormView();
    }

    /**
     * @param array<string, mixed> $parametersExpected
     */
    protected function checkQueryBuilder(Crud $crud, ?string $whereExpected, array $parametersExpected = []): void
    {
        $crud->build();

        /** @var QueryBuilder $queryBuilder */
        $queryBuilder = $crud->getQueryBuilder();
        if (null === $whereExpected) {
            $this->assertDoesNotMatchRegularExpression('/WHERE/', $queryBuilder->getDql());
        } else {
            $pattern = '/WHERE '.preg_quote($whereExpected, '/').' ORDER BY/i';
            $this->assertMatchesRegularExpression($pattern, $queryBuilder->getDql());
        }

        $parameters = [];
        /** @var Parameter $parameter */
        foreach ($queryBuilder->getParameters() as $parameter) {
            $parameters[$parameter->getName()] = $parameter->getValue();
        }
        $this->assertEquals($parametersExpected, $parameters);
    }
}
