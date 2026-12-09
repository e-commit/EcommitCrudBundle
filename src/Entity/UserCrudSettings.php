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

#[ORM\Entity]
#[ORM\Table(name: 'user_crud_settings')]
class UserCrudSettings
{
    #[ORM\Id]
    #[ORM\Column(type: 'string', length: 255, name: 'user_class')]
    protected string $userClass;

    #[ORM\Id]
    #[ORM\Column(type: 'string', length: 255, name: 'user_id')]
    protected string $userId;

    #[ORM\Id]
    #[ORM\Column(type: 'string', length: 255, name: 'crud_name')]
    protected string $crudName;

    #[ORM\Column(type: 'integer', name: 'max_per_page')]
    protected int $maxPerPage;

    /**
     * @var array<string>
     */
    #[ORM\Column(type: 'json', name: 'displayed_columns')]
    protected array $displayedColumns = [];

    #[ORM\Column(type: 'string', length: 100)]
    protected string $sort;

    #[ORM\Column(type: 'string', length: 4)]
    protected string $sortDirection;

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

    public function setCrudName(string $crudName): self
    {
        $this->crudName = $crudName;

        return $this;
    }

    public function getCrudName(): string
    {
        return $this->crudName;
    }

    public function setMaxPerPage(int $maxPerPage): self
    {
        $this->maxPerPage = $maxPerPage;

        return $this;
    }

    public function getMaxPerPage(): int
    {
        return $this->maxPerPage;
    }

    /**
     * @param array<string> $displayedColumns
     */
    public function setDisplayedColumns(array $displayedColumns): self
    {
        $this->displayedColumns = $displayedColumns;

        return $this;
    }

    /**
     * @return array<string>
     */
    public function getDisplayedColumns(): array
    {
        return $this->displayedColumns;
    }

    public function setSort(string $sort): self
    {
        $this->sort = $sort;

        return $this;
    }

    public function getSort(): string
    {
        return $this->sort;
    }

    public function setSortDirection(\SortDirection $sortDirection): self
    {
        $this->sortDirection = SortDirectionConverter::toString($sortDirection);

        return $this;
    }

    public function getSortDirection(): \SortDirection
    {
        return SortDirectionConverter::fromString($this->sortDirection) ?? \SortDirection::Ascending;
    }
}
