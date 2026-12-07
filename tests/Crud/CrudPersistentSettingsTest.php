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

use Doctrine\DBAL\Exception\UniqueConstraintViolationException;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Events;
use Doctrine\Persistence\ManagerRegistry;
use Ecommit\CrudBundle\Crud\Crud;
use Ecommit\CrudBundle\Crud\CrudConfig;
use Ecommit\CrudBundle\Entity\UserCrudSettings;
use Ecommit\CrudBundle\Tests\Functional\App\Entity\TestUser;
use Symfony\Component\Security\Core\Authentication\Token\UsernamePasswordToken;
use Symfony\Component\Security\Core\User\InMemoryUser;

class CrudPersistentSettingsTest extends AbstractCrudTestCase
{
    protected const CRUD_NAME = 'persistent_settings_test';

    protected EntityManagerInterface $em;
    protected TestUser $user;

    protected function setUp(): void
    {
        parent::setUp();

        $this->em = static::getContainer()->get(ManagerRegistry::class)->getManager();
        $this->user = $this->em->getRepository(TestUser::class)->findOneBy(['username' => 'AudeJavel']);
        static::getContainer()->get('security.token_storage')->setToken(new UsernamePasswordToken($this->user, 'main', $this->user->getRoles()));
        static::getContainer()->get('request_stack')->getCurrentRequest()->query->set('sort', 'firstName');
    }

    protected function tearDown(): void
    {
        $this->em->getConnection()->delete('user_crud_settings', ['crud_name' => self::CRUD_NAME]);

        parent::tearDown();
    }

    public function testCreateSettings(): void
    {
        $this->createRealCrud();

        $this->assertTrue($this->em->isOpen());
        $this->assertSettings('firstName');
    }

    public function testPersistentSettingsAreDisabledIfUserIsNotUserCrudInterface(): void
    {
        $user = new InMemoryUser('AudeJavel', null, ['ROLE_USER']);
        static::getContainer()->get('security.token_storage')->setToken(new UsernamePasswordToken($user, 'main', $user->getRoles()));

        $crud = $this->createRealCrud();

        $this->assertFalse($crud->getOptions()['persistent_settings']);
        $this->assertSame('firstName', $crud->getSessionValues()->getSort());
        $this->assertCount(0, $this->em->getRepository(UserCrudSettings::class)->findBy(['crudName' => self::CRUD_NAME]));
    }

    public function testSessionIsResetIfUserChanges(): void
    {
        $query = static::getContainer()->get('request_stack')->getCurrentRequest()->query;

        // First user: the sort is saved in session and in database
        $this->assertSame('firstName', $this->createRealCrud()->getSessionValues()->getSort());
        $query->remove('sort');
        $this->assertSame('firstName', $this->createRealCrud()->getSessionValues()->getSort());

        // Second user (same session, e.g. "switch_user")
        $otherUser = $this->em->getRepository(TestUser::class)->findOneBy(['username' => 'YvonEmbavé']);
        static::getContainer()->get('security.token_storage')->setToken(new UsernamePasswordToken($otherUser, 'main', $otherUser->getRoles()));
        $this->assertSame('username', $this->createRealCrud()->getSessionValues()->getSort()); // Default value
        $this->assertSettings('firstName'); // Only the settings of the first user

        // Back to the first user: the settings are loaded from the database
        static::getContainer()->get('security.token_storage')->setToken(new UsernamePasswordToken($this->user, 'main', $this->user->getRoles()));
        $this->assertSame('firstName', $this->createRealCrud()->getSessionValues()->getSort());

        // Logged out
        static::getContainer()->get('security.token_storage')->setToken(null);
        $this->assertSame('username', $this->createRealCrud()->getSessionValues()->getSort());
    }

    public function testCreateSettingsWithConcurrentRequest(): void
    {
        $this->simulateConcurrentRequest();

        $crud = $this->createRealCrud();

        $this->assertFalse($this->em->isOpen()); // The unique constraint has been violated
        $this->assertSettings('username'); // Settings of the concurrent request
        $this->assertSame('firstName', $crud->getSessionValues()->getSort());

        // The results can be displayed
        $crud->build();
        $this->assertGreaterThan(0, \count($crud->getPaginator()));
    }

    public function testOtherUniqueConstraintViolationIsNotHidden(): void
    {
        // Entity of the application, not flushed
        $duplicateUser = clone $this->user;
        (new \ReflectionProperty(TestUser::class, 'userId'))->setValue($duplicateUser, null);
        $this->em->persist($duplicateUser);

        $this->expectException(UniqueConstraintViolationException::class);
        $this->createRealCrud();
    }

    protected function createRealCrud(): Crud
    {
        $crudConfig = $this->createValidCrudConfig(new CrudConfig(self::CRUD_NAME))
            ->setPersistentSettings(true);

        return static::getContainer()->get('ecommit_crud.factory')->create($crudConfig->getOptions());
    }

    /**
     * Creates the settings between the search and the insertion of the settings by the CRUD.
     */
    protected function simulateConcurrentRequest(): void
    {
        $listener = new class($this->user->getUserId()) {
            public function __construct(private int $userId)
            {
            }

            public function onFlush($args): void
            {
                $args->getObjectManager()->getConnection()->insert('user_crud_settings', [
                    'user_id' => $this->userId,
                    'crud_name' => 'persistent_settings_test',
                    'max_per_page' => 50,
                    'displayed_columns' => '["firstName"]',
                    'sort' => 'username',
                    'sort_direction' => 'DESC',
                ]);
            }
        };
        $this->em->getEventManager()->addEventListener(Events::onFlush, $listener);
    }

    protected function assertSettings(string $expectedSort): void
    {
        $settings = $this->em->getRepository(UserCrudSettings::class)->findBy(['crudName' => self::CRUD_NAME]);

        $this->assertCount(1, $settings);
        $this->assertSame($expectedSort, $settings[0]->getSort());
        $this->assertSame(Crud::DESC, $settings[0]->getSortDirection());
        $this->assertSame(50, $settings[0]->getMaxPerPage());
        $this->assertSame(['firstName'], $settings[0]->getDisplayedColumns());
    }
}
