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

namespace Ecommit\CrudBundle\Tests\Crud;

use Doctrine\ORM\EntityManagerInterface;
use Doctrine\Persistence\ManagerRegistry;
use Ecommit\CrudBundle\Crud\Crud;
use Ecommit\CrudBundle\Crud\CrudConfig;
use Ecommit\CrudBundle\Crud\CrudFilters;
use Ecommit\CrudBundle\Form\Filter\FilterInterface;
use Ecommit\CrudBundle\Tests\Functional\App\Entity\TestUser;
use Ecommit\CrudBundle\Tests\Functional\App\Form\Searcher\UserSearcher;
use PHPUnit\Framework\MockObject\MockObject;
use Psr\Container\ContainerInterface;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\HttpFoundation\Session\Session;
use Symfony\Component\HttpFoundation\Session\SessionInterface;
use Symfony\Component\HttpFoundation\Session\Storage\MockArraySessionStorage;

abstract class AbstractCrudTestCase extends KernelTestCase
{
    protected function setUp(): void
    {
        self::bootKernel();

        // The real form factory renders the CSRF token using the real "request_stack" service.
        // Push a request with a session so CSRF token generation does not fail.
        $realRequest = new Request();
        $realRequest->setSession(new Session(new MockArraySessionStorage()));
        static::getContainer()->get('request_stack')->push($realRequest);
    }

    protected function getCurrentRequest(): Request
    {
        return static::getContainer()->get('request_stack')->getCurrentRequest() ?? throw new \Exception('No current request');
    }

    /**
     * @param array<string, mixed>|CrudConfig $crudConfig
     * @param array<string, FilterInterface<*, *, *>> $filters
     */
    protected function createCrud(array|CrudConfig $crudConfig, array $filters = [], mixed $sessionValue = null): Crud
    {
        $session = $this->createMock(SessionInterface::class);
        $session->expects($this->any())
            ->method('get')
            ->willReturn($sessionValue);
        $session->expects($this->any())
            ->method('set');

        $request = new Request();
        $request->setSession($session);
        $requestStack = $this->createMock(RequestStack::class);
        $requestStack->method('getCurrentRequest')
            ->willReturn($request);

        $crudFilters = $this->createMock(CrudFilters::class); // @phpstan-ignore method.unresolvableReturnType (Final class, see BypassFinals)
        /** @var MockObject $crudFiltersMock */
        $crudFiltersMock = $crudFilters;
        $crudFiltersMock->method('has')->willReturnCallback(static fn (string $name) => \array_key_exists($name, $filters) || static::getContainer()->get('ecommit_crud.filters')->has($name));
        $crudFiltersMock->method('get')->willReturnCallback(static function (string $name) use ($filters): FilterInterface {
            if (\array_key_exists($name, $filters)) {
                return $filters[$name];
            }

            return static::getContainer()->get('ecommit_crud.filters')->get($name);
        });

        $container = $this->createMock(ContainerInterface::class);
        $container->method('get')
            ->willReturnCallback(static function (string $name) use ($requestStack, $crudFilters) {
                if ('request_stack' === $name) {
                    return $requestStack;
                } elseif ('ecommit_crud.filters' === $name) {
                    return $crudFilters;
                }

                return static::getContainer()->get('ecommit_crud.locator')->get($name);
            });

        if ($crudConfig instanceof CrudConfig) {
            $crudConfig = $crudConfig->getOptions();
        }
        $crud = $this->getMockBuilder(Crud::class)
            ->setConstructorArgs([$crudConfig, $container])
            ->onlyMethods(['save'])
            ->getMock(); // @phpstan-ignore method.unresolvableReturnType (Final class, see BypassFinals)

        return $crud;
    }

    protected function createValidCrudConfig(?CrudConfig $crudConfig = null, bool $withSearcher = false): CrudConfig
    {
        /** @var EntityManagerInterface $em */
        $em = self::getContainer()->get(ManagerRegistry::class)->getManager();
        $queryBuilder = $em->getRepository(TestUser::class)
            ->createQueryBuilder('u')
            ->select('u');

        $crudConfig = ($crudConfig) ?: new CrudConfig('session_name');
        $crudConfig->addColumn(id: 'username', alias: 'u.username', label: 'username', displayedByDefault: false)
            ->addColumn(id: 'firstName', alias: 'u.firstName', label: 'first_name')
            ->setQueryBuilder($queryBuilder)
            ->setMaxPerPage([10, 50, 100], 50)
            ->setDefaultSort('username', \SortDirection::Descending)
            ->setRoute('user_ajax_crud', ['param1' => 'val1'])
        ;
        if ($withSearcher) {
            $crudConfig->createSearchForm(new UserSearcher());
        }

        return $crudConfig;
    }
}
