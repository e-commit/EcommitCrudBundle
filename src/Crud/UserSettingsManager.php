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
use Doctrine\ORM\Event\PreRemoveEventArgs;
use Doctrine\Persistence\ManagerRegistry;
use Ecommit\CrudBundle\Entity\UserCrudSettings;
use Symfony\Component\Security\Core\User\UserInterface;

final class UserSettingsManager
{
    public function __construct(protected ManagerRegistry $registry)
    {
    }

    /**
     * Deletes the persistent settings of the user. Automatically called when the user is removed by the EntityManager.
     * Must be called before any other deletion (DQL, SQL, cascade in database).
     */
    public function deleteForUser(UserInterface $user): void
    {
        $userKey = $this->getUserKey($user);
        $em = $this->registry->getManagerForClass(UserCrudSettings::class);
        if (null === $userKey || !$em instanceof EntityManagerInterface) {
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
     * Doctrine listener ("postRemove" cannot be used: the identifier is already reset).
     *
     * @internal
     */
    public function preRemove(PreRemoveEventArgs $eventArgs): void
    {
        $object = $eventArgs->getObject();
        if ($object instanceof UserInterface) {
            $this->deleteForUser($object);
        }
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

    protected function getIdentifier(object $entity): ?string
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
