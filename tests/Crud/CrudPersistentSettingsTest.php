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
use Doctrine\ORM\Events;
use Doctrine\ORM\Query;
use Doctrine\Persistence\ManagerRegistry;
use Ecommit\CrudBundle\Crud\Crud;
use Ecommit\CrudBundle\Crud\CrudConfig;
use Ecommit\CrudBundle\Crud\UserSettingsManager;
use Ecommit\CrudBundle\Entity\UserCrudSettings;
use Ecommit\CrudBundle\Tests\Functional\App\Entity\TestAdmin;
use Ecommit\CrudBundle\Tests\Functional\App\Entity\TestUser;
use PHPUnit\Framework\Attributes\DataProvider;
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

        /** @var EntityManagerInterface $em */
        $em = static::getContainer()->get(ManagerRegistry::class)->getManager();
        $this->em = $em;
        /** @var TestUser $user */
        $user = $this->em->getRepository(TestUser::class)->findOneBy(['username' => 'AudeJavel']);
        $this->user = $user;
        static::getContainer()->get('security.token_storage')->setToken(new UsernamePasswordToken($this->user, 'main', $this->user->getRoles()));
        $this->getCurrentRequest()->query->set('sort', 'firstName');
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

    public function testPersistentSettingsAreDisabledIfUserIsNotEntity(): void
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
        $query = $this->getCurrentRequest()->query;

        // First user: the sort is saved in session and in database
        $this->assertSame('firstName', $this->createRealCrud()->getSessionValues()->getSort());
        $query->remove('sort');
        $this->assertSame('firstName', $this->createRealCrud()->getSessionValues()->getSort());

        // Second user (same session, e.g. "switch_user")
        /** @var TestUser $otherUser */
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

    #[DataProvider('getBoolProvider')]
    public function testCreateSettingsWithConcurrentRequest(bool $inTransaction): void
    {
        $connection = $this->em->getConnection();
        $connection->insert('user_crud_settings', [
            'user_class' => TestUser::class,
            'user_id' => $this->user->getUserId(),
            'crud_name' => self::CRUD_NAME,
            'max_per_page' => 50,
            'displayed_columns' => '["firstName"]',
            'sort' => 'username',
            'sort_direction' => 'ASC',
        ]);
        if ($inTransaction) {
            $connection->beginTransaction();
        }

        // The settings are not found: they are created by a concurrent request just after the search
        $crudConfig = $this->createValidCrudConfig(new CrudConfig(self::CRUD_NAME))
            ->setPersistentSettings(true);
        $this->getCurrentRequest()->query->set('sort-direction', 'DESC');
        $this->getMockBuilder(Crud::class)
            ->setConstructorArgs([$crudConfig->getOptions(), static::getContainer()->get('ecommit_crud.locator')])
            ->onlyMethods(['settingsExist'])
            ->getMock(); // @phpstan-ignore method.unresolvableReturnType (Final class, see BypassFinals)

        if ($inTransaction) {
            $connection->commit();
        }
        $this->assertTrue($this->em->isOpen());
        $this->assertSettings('firstName');
    }

    /**
     * @return array<array<mixed>>
     */
    public static function getBoolProvider(): array
    {
        return [[false], [true]];
    }

    public function testResetSettings(): void
    {
        $this->createRealCrud();
        $this->assertSettings('firstName');

        $query = $this->getCurrentRequest()->query;
        $query->remove('sort');
        $query->set('reset-settings', '1');
        $crud = $this->createRealCrud();

        $this->assertSame('username', $crud->getSessionValues()->getSort());
        $this->assertSame(0, $this->countSettings());
    }

    public function testResetSort(): void
    {
        $this->createRealCrud();
        $this->assertSettings('firstName');

        $this->getCurrentRequest()->query->remove('sort');
        $this->createRealCrud()->resetSort();

        $this->assertSettings('username');
    }

    public function testMaxPerPageNoLongerAvailableIsUpdatedInDatabase(): void
    {
        // Value saved before a change of the choices (10, 50, 100) of the CRUD
        $this->em->getConnection()->insert('user_crud_settings', [
            'user_class' => TestUser::class,
            'user_id' => $this->user->getUserId(),
            'crud_name' => self::CRUD_NAME,
            'max_per_page' => 25,
            'displayed_columns' => '["firstName"]',
            'sort' => 'firstName',
            'sort_direction' => 'DESC',
        ]);

        $crud = $this->createRealCrud();

        $this->assertSame(50, $crud->getSessionValues()->getMaxPerPage()); // Default value
        $this->assertSettings('firstName'); // Default value also saved in database
    }

    public function testSeveralUserClasses(): void
    {
        $admin = new TestAdmin($this->user); // Same identifier
        $this->em->persist($admin);
        $this->em->flush();
        $query = $this->getCurrentRequest()->query;

        $this->createRealCrud();
        $this->assertSettings('firstName');

        // The settings of the first class are not used
        static::getContainer()->get('security.token_storage')->setToken(new UsernamePasswordToken($admin, 'main', $admin->getRoles()));
        $query->remove('sort');
        $this->assertSame('username', $this->createRealCrud()->getSessionValues()->getSort());
        $query->set('sort', 'firstName');
        $this->createRealCrud();
        $this->assertSame(2, $this->countSettings());
        $this->assertCount(2, $this->em->getRepository(UserCrudSettings::class)->findBy(['crudName' => self::CRUD_NAME, 'userId' => $this->user->getUserId()]));

        // The settings are deleted with the user, at the flush (not before: the removal can still be cancelled or fail)
        $this->em->remove($admin);
        $this->assertSame(2, $this->countSettings());
        $this->em->flush();
        $this->assertSettings('firstName');

        // Manual deletion
        static::getContainer()->get(UserSettingsManager::class)->deleteForUser($this->user);
        $this->assertSame(0, $this->countSettings());
    }

    public function testEntitiesOfApplicationAreNotSaved(): void
    {
        $lastName = $this->user->getLastName();
        $query = $this->getCurrentRequest()->query;
        $listener = new class {
            public int $calls = 0;

            public function onFlush(): void
            {
                ++$this->calls;
            }
        };
        $this->em->getEventManager()->addEventListener(Events::onFlush, $listener);

        // Entity modified by an invalid form
        (new \ReflectionProperty(TestUser::class, 'lastName'))->setValue($this->user, 'INVALID');

        // Create settings
        $this->createRealCrud();
        $this->assertSettings('firstName');

        // Update settings
        $query->set('sort', 'username');
        $this->createRealCrud();
        $this->assertSettings('username');

        // Delete settings
        $query->remove('sort');
        $query->set('reset-settings', '1');
        $this->createRealCrud();
        $this->assertSame(0, $this->countSettings());

        $this->assertSame($lastName, $this->getLastNameInDatabase());
        $this->assertSame(0, $listener->calls);

        // The application can cancel the changes
        $this->em->refresh($this->user);
        $this->em->flush();
        $this->assertSame($lastName, $this->getLastNameInDatabase());
    }

    public function testCreateSettingsWithDetachedUser(): void
    {
        $this->em->clear();

        $this->createRealCrud();
        $this->assertSettings('firstName');
    }

    protected function countSettings(): int
    {
        /** @var int|string $count */
        $count = $this->em->getConnection()->fetchOne('SELECT COUNT(*) FROM user_crud_settings WHERE crud_name = ?', [self::CRUD_NAME]);

        return (int) $count;
    }

    protected function getLastNameInDatabase(): string
    {
        /** @var string $lastName */
        $lastName = $this->em->getConnection()->fetchOne('SELECT last_name FROM user WHERE user_id = ?', [$this->user->getUserId()]);

        return $lastName;
    }

    protected function createRealCrud(): Crud
    {
        $crudConfig = $this->createValidCrudConfig(new CrudConfig(self::CRUD_NAME))
            ->setPersistentSettings(true);

        return static::getContainer()->get('ecommit_crud.factory')->create($crudConfig->getOptions());
    }

    protected function assertSettings(string $expectedSort): void
    {
        /** @var array<UserCrudSettings> $settings */
        $settings = $this->em->createQueryBuilder()
            ->select('s')
            ->from(UserCrudSettings::class, 's')
            ->andWhere('s.crudName = :crud_name')
            ->setParameter('crud_name', self::CRUD_NAME)
            ->getQuery()
            ->setHint(Query::HINT_REFRESH, true)
            ->getResult();

        $this->assertCount(1, $settings);
        $this->assertSame($expectedSort, $settings[0]->getSort());
        $this->assertSame(\SortDirection::Descending, $settings[0]->getSortDirection());
        $this->assertSame(50, $settings[0]->getMaxPerPage());
        $this->assertSame(['firstName'], $settings[0]->getDisplayedColumns());
    }
}
