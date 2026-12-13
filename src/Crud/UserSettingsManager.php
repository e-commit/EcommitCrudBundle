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

use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Event\PostRemoveEventArgs;
use Doctrine\ORM\Event\PreRemoveEventArgs;
use Doctrine\Persistence\ManagerRegistry;
use Ecommit\CrudBundle\Entity\UserCrudSettings;
use Symfony\Component\Security\Core\User\UserInterface;

final class UserSettingsManager
{
    /**
     * Keys of the users removed by the EntityManager, until their deletion by the flush.
     *
     * @var \WeakMap<UserInterface, array{userClass: string, userId: string}>
     */
    private \WeakMap $removedUserKeys;

    public function __construct(private ManagerRegistry $registry)
    {
        $this->removedUserKeys = new \WeakMap();
    }

    /**
     * Deletes the persistent settings of the user. Automatically done by the flush when the user is removed by the
     * EntityManager. Must be called before any other deletion (DQL, SQL, cascade in database).
     */
    public function deleteForUser(UserInterface $user): void
    {
        $userKey = $this->getUserKey($user);
        if (null !== $userKey) {
            $this->deleteForUserKey($userKey);
        }
    }

    /**
     * Doctrine listener: keeps the key of the user ("postRemove" cannot compute it: the identifier is already reset).
     * The settings are not deleted yet: the removal can still be cancelled or fail.
     *
     * @internal
     */
    public function preRemove(PreRemoveEventArgs $eventArgs): void
    {
        $object = $eventArgs->getObject();
        if ($object instanceof UserInterface) {
            $userKey = $this->getUserKey($object);
            if (null !== $userKey) {
                $this->removedUserKeys[$object] = $userKey;
            }
        }
    }

    /**
     * Doctrine listener: deletes the settings during the flush (in its transaction), after the deletion of the user.
     *
     * @internal
     */
    public function postRemove(PostRemoveEventArgs $eventArgs): void
    {
        $object = $eventArgs->getObject();
        if ($object instanceof UserInterface && isset($this->removedUserKeys[$object])) {
            $userKey = $this->removedUserKeys[$object];
            unset($this->removedUserKeys[$object]);
            $this->deleteForUserKey($userKey);
        }
    }

    /**
     * @param array{userClass: string, userId: string} $userKey
     */
    private function deleteForUserKey(array $userKey): void
    {
        $em = $this->registry->getManagerForClass(UserCrudSettings::class);
        if (!$em instanceof EntityManagerInterface) {
            return;
        }

        $em->createQueryBuilder()
            ->delete(UserCrudSettings::class, 's')
            ->andWhere('s.userClass = :userClass')
            ->andWhere('s.userId = :userId')
            ->setParameter('userClass', $userKey['userClass'])
            ->setParameter('userId', $userKey['userId'])
            ->getQuery()
            ->execute();
    }

    /**
     * Returns null if the user is not a Doctrine entity (or if its identifier is not supported).
     *
     * @internal
     *
     * @return array{userClass: string, userId: string}|null
     */
    public function getUserKey(?UserInterface $user): ?array
    {
        $em = (null === $user) ? null : $this->registry->getManagerForClass($user::class);
        if (null === $user || !$em instanceof EntityManagerInterface) {
            return null;
        }
        $userId = $this->getIdentifier($user);
        if (null === $userId) {
            return null;
        }

        return [
            'userClass' => $em->getClassMetadata($user::class)->rootEntityName,
            'userId' => $userId,
        ];
    }

    private function getIdentifier(object $entity): ?string
    {
        $em = $this->registry->getManagerForClass($entity::class);
        if (!$em instanceof EntityManagerInterface) {
            return null;
        }
        $identifier = $em->getClassMetadata($entity::class)->getIdentifierValues($entity);
        if (1 !== \count($identifier)) { // Composite or null identifier
            return null;
        }
        $value = reset($identifier);
        if (\is_object($value) && null !== $this->registry->getManagerForClass($value::class)) {
            return $this->getIdentifier($value); // Identifier defined by an association
        }

        return (\is_scalar($value) || $value instanceof \Stringable) ? (string) $value : null;
    }
}
