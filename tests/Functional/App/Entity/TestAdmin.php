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

namespace Ecommit\CrudBundle\Tests\Functional\App\Entity;

use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Security\Core\User\UserInterface;

/**
 * Second user class. Its identifier is defined by an association: same identifier as the TestUser.
 */
#[ORM\Entity]
#[ORM\Table(name: 'admin')]
class TestAdmin implements UserInterface
{
    #[ORM\Id]
    #[ORM\OneToOne(targetEntity: TestUser::class)]
    #[ORM\JoinColumn(name: 'user_id', referencedColumnName: 'user_id')]
    protected TestUser $user;

    public function __construct(TestUser $user)
    {
        $this->user = $user;
    }

    public function getRoles(): array
    {
        return ['ROLE_ADMIN'];
    }

    public function eraseCredentials(): void
    {
    }

    public function getUserIdentifier(): string
    {
        return 'admin_'.$this->user->getUserIdentifier();
    }
}
