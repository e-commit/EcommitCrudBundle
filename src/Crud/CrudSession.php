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

use Ecommit\CrudBundle\Entity\UserCrudSettings;
use Ecommit\CrudBundle\Form\Searcher\SearcherInterface;

final class CrudSession
{
    /**
     * Search's object (used by "setData" inside the form). Used to save the data of the search form.
     */
    protected ?SearcherInterface $searchFormData;

    protected int $page = 1;
    protected bool $searchFormIsSubmittedAndValid = false;

    /**
     * Owner of the values (null if not logged in). The values are ignored if the user changes (e.g. "switch_user").
     */
    protected ?string $userIdentifier = null;

    /**
     * @internal
     */
    public function __construct(protected int $maxPerPage, protected array $displayedColumns, protected string $sort, protected string $sortDirection, ?SearcherInterface $searchFormData = null, ?string $userIdentifier = null)
    {
        $this->userIdentifier = $userIdentifier;
        $this->searchFormData = $this->copySearchFormData($searchFormData);
    }

    public function __clone()
    {
        $this->searchFormData = $this->copySearchFormData($this->searchFormData);
    }

    /**
     * The searcher is serialized separately: if its class has changed (renamed, removed, property type...), only the
     * search is lost. Otherwise, the whole session could no longer be read (error on all pages).
     */
    public function __serialize(): array
    {
        return array_merge(get_object_vars($this), [
            'searchFormData' => null,
            'serializedSearchFormData' => serialize($this->searchFormData),
        ]);
    }

    public function __unserialize(array $data): void
    {
        foreach ($data as $name => $value) {
            $name = str_replace("\0*\0", '', (string) $name); // Format used by PHP without __serialize method (old sessions)
            if ('searchFormData' !== $name && property_exists($this, $name)) {
                $this->{$name} = $value;
            }
        }

        $this->searchFormData = null;
        try {
            $searchFormData = isset($data['serializedSearchFormData']) ? @unserialize($data['serializedSearchFormData']) : ($data["\0*\0searchFormData"] ?? null);
        } catch (\Throwable) {
            $searchFormData = false;
        }
        if ($searchFormData instanceof SearcherInterface) {
            $this->searchFormData = $searchFormData;
        } elseif (null !== $searchFormData) { // Unreadable searcher
            $this->searchFormIsSubmittedAndValid = false;
            $this->page = 1;
        }
    }

    /**
     * @internal
     */
    public function updateFromUserCrudSettings(UserCrudSettings $crudSettings): self
    {
        $instance = clone $this; // Avoid modification by reference (by the user or an invalid form)
        $instance->maxPerPage = $crudSettings->getMaxPerPage();
        $instance->displayedColumns = $crudSettings->getDisplayedColumns();
        $instance->sort = $crudSettings->getSort();
        $instance->sortDirection = $crudSettings->getSortDirection();

        return $instance;
    }

    public function getMaxPerPage(): int
    {
        return $this->maxPerPage;
    }

    /**
     * @internal
     */
    public function setMaxPerPage(int $maxPerPage): self
    {
        $instance = clone $this; // Avoid modification by reference (by the user or an invalid form)
        $instance->maxPerPage = $maxPerPage;

        return $instance;
    }

    public function getDisplayedColumns(): array
    {
        return $this->displayedColumns;
    }

    /**
     * @internal
     */
    public function setDisplayedColumns(array $displayedColumns): self
    {
        $instance = clone $this; // Avoid modification by reference (by the user or an invalid form)
        $instance->displayedColumns = $displayedColumns;

        return $instance;
    }

    public function getSort(): string
    {
        return $this->sort;
    }

    /**
     * @internal
     */
    public function setSort(string $sort): self
    {
        $instance = clone $this; // Avoid modification by reference (by the user or an invalid form)
        $instance->sort = $sort;

        return $instance;
    }

    public function getSortDirection(): string
    {
        return $this->sortDirection;
    }

    /**
     * @internal
     */
    public function setSortDirection(string $sortDirection): self
    {
        $instance = clone $this; // Avoid modification by reference (by the user or an invalid form)
        $instance->sortDirection = $sortDirection;

        return $instance;
    }

    public function getSearchFormData(): ?SearcherInterface
    {
        return $this->copySearchFormData($this->searchFormData);
    }

    /**
     * @internal
     */
    public function setSearchFormData(?SearcherInterface $searchFormData): self
    {
        $instance = clone $this; // Avoid modification by reference (by the user or an invalid form)
        $instance->searchFormData = $this->copySearchFormData($searchFormData);

        return $instance;
    }

    /**
     * Avoid modification by reference (by the user or an invalid form).
     * "clone" is not enough: the objects contained in the searcher would be shared.
     */
    protected function copySearchFormData(?SearcherInterface $searchFormData): ?SearcherInterface
    {
        /** @var ?SearcherInterface $copy */
        $copy = unserialize(serialize($searchFormData));

        return $copy;
    }

    public function getPage(): int
    {
        return $this->page;
    }

    /**
     * @internal
     */
    public function setPage(int $page): self
    {
        $instance = clone $this; // Avoid modification by reference (by the user or an invalid form)
        $instance->page = $page;

        return $instance;
    }

    /**
     * @internal
     */
    public function getUserIdentifier(): ?string
    {
        return $this->userIdentifier;
    }

    public function isSearchFormIsSubmittedAndValid(): bool
    {
        return $this->searchFormIsSubmittedAndValid;
    }

    /**
     * @internal
     */
    public function setSearchFormIsSubmittedAndValid(bool $searchFormIsSubmittedAndValid): self
    {
        $instance = clone $this; // Avoid modification by reference (by the user or an invalid form)
        $instance->searchFormIsSubmittedAndValid = $searchFormIsSubmittedAndValid;

        return $instance;
    }
}
