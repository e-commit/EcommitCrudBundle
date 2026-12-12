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

namespace Ecommit\CrudBundle\Entity;

use Doctrine\ORM\Mapping as ORM;
use Ecommit\CrudBundle\Crud\SortDirectionConverter;

/**
 * @internal Storage of the persistent display settings. Use the "setPersistentSettings" option of the CRUD and
 *           UserSettingsManager::deleteForUser
 */
#[ORM\Entity]
#[ORM\Table(name: 'user_crud_settings')]
class UserCrudSettings
{
    #[ORM\Id]
    #[ORM\Column(type: 'string', length: 255, name: 'user_class')]
    private string $userClass;

    #[ORM\Id]
    #[ORM\Column(type: 'string', length: 255, name: 'user_id')]
    private string $userId;

    #[ORM\Id]
    #[ORM\Column(type: 'string', length: 255, name: 'crud_name')]
    private string $crudName;

    #[ORM\Column(type: 'integer', name: 'max_per_page')]
    private int $maxPerPage;

    /**
     * @var array<string>
     */
    #[ORM\Column(type: 'json', name: 'displayed_columns')]
    private array $displayedColumns = [];

    #[ORM\Column(type: 'string', length: 100)]
    private string $sort;

    #[ORM\Column(type: 'string', length: 4)]
    private string $sortDirection;

    /**
     * @param array<string> $displayedColumns
     */
    public function __construct(string $userClass, string $userId, string $crudName, int $maxPerPage, array $displayedColumns, string $sort, \SortDirection $sortDirection)
    {
        $this->userClass = $userClass;
        $this->userId = $userId;
        $this->crudName = $crudName;
        $this->maxPerPage = $maxPerPage;
        $this->displayedColumns = $displayedColumns;
        $this->sort = $sort;
        $this->sortDirection = SortDirectionConverter::toString($sortDirection);
    }

    public function getUserClass(): string
    {
        return $this->userClass;
    }

    public function getUserId(): string
    {
        return $this->userId;
    }

    public function getCrudName(): string
    {
        return $this->crudName;
    }

    public function getMaxPerPage(): int
    {
        return $this->maxPerPage;
    }

    /**
     * @return array<string>
     */
    public function getDisplayedColumns(): array
    {
        return $this->displayedColumns;
    }

    public function getSort(): string
    {
        return $this->sort;
    }

    public function getSortDirection(): \SortDirection
    {
        return SortDirectionConverter::fromString($this->sortDirection) ?? \SortDirection::Ascending;
    }
}
