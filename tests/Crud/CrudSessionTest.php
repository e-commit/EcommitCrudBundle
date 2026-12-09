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

use Ecommit\CrudBundle\Crud\CrudSession;
use Ecommit\CrudBundle\Entity\UserCrudSettings;
use Ecommit\CrudBundle\Tests\Functional\App\Form\Searcher\NestedSearcher;
use Ecommit\CrudBundle\Tests\Functional\App\Form\Searcher\UserSearcher;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class CrudSessionTest extends TestCase
{
    public function testCloneSearchFormDataInConstructor(): void
    {
        $searcherFormData = $this->createSearcher();
        $crudSession = $this->createCrudSession($searcherFormData);
        $this->assertNotSame($searcherFormData, $this->getPropertyWithoutGetter($crudSession, 'searchFormData'));
    }

    public function testCloneSearchFormDataInConstructorWithNullValue(): void
    {
        $searcherFormData = null;
        $crudSession = $this->createCrudSession($searcherFormData);
        $this->assertSame($searcherFormData, $this->getPropertyWithoutGetter($crudSession, 'searchFormData'));
    }

    public function testClone(): void
    {
        $crudSession1 = $this->createCrudSession($this->createSearcher());
        $crudSession2 = clone $crudSession1;

        $this->assertNotSame($crudSession1, $crudSession2);
        $this->assertEquals($crudSession1, $crudSession2);

        $this->assertNotSame(
            $this->getPropertyWithoutGetter($crudSession1, 'searchFormData'),
            $this->getPropertyWithoutGetter($crudSession2, 'searchFormData')
        );
        $this->assertEquals(
            $this->getPropertyWithoutGetter($crudSession1, 'searchFormData'),
            $this->getPropertyWithoutGetter($crudSession2, 'searchFormData')
        );

        $newSearcherFormData = $this->createSearcher('username2');
        $this->setPropertyWithoutGetter($crudSession1, 'searchFormData', $newSearcherFormData);
        $this->assertSame(
            $newSearcherFormData,
            $this->getPropertyWithoutGetter($crudSession1, 'searchFormData')
        );
        $this->assertNotSame(
            $newSearcherFormData,
            $this->getPropertyWithoutGetter($crudSession2, 'searchFormData')
        );
        $this->assertEquals(
            $newSearcherFormData,
            $this->getPropertyWithoutGetter($crudSession1, 'searchFormData')
        );
        $this->assertNotEquals(
            $newSearcherFormData,
            $this->getPropertyWithoutGetter($crudSession2, 'searchFormData')
        );

        $newDisplayedColumns = ['new'];
        $this->setPropertyWithoutGetter($crudSession1, 'displayedColumns', $newDisplayedColumns);
        $this->assertSame(
            $newDisplayedColumns,
            $this->getPropertyWithoutGetter($crudSession1, 'displayedColumns')
        );
        $this->assertNotSame(
            $newDisplayedColumns,
            $this->getPropertyWithoutGetter($crudSession2, 'displayedColumns')
        );
    }

    public function testUpdateFromUserCrudSettings(): void
    {
        $crudSession = $this->createCrudSession($this->createSearcher());

        $userCrudSettings = new UserCrudSettings(
            'user_class',
            '1',
            'crud_name',
            10,
            ['col2'],
            'sort2',
            \SortDirection::Descending,
        );

        $newCrudSession = $crudSession->updateFromUserCrudSettings($userCrudSettings);
        $this->assertNotSame($crudSession, $newCrudSession);

        $this->assertSame(100, $this->getPropertyWithoutGetter($crudSession, 'maxPerPage'));
        $this->assertSame(10, $this->getPropertyWithoutGetter($newCrudSession, 'maxPerPage'));
        $this->assertSame(['col1'], $this->getPropertyWithoutGetter($crudSession, 'displayedColumns'));
        $this->assertSame(['col2'], $this->getPropertyWithoutGetter($newCrudSession, 'displayedColumns'));
        $this->assertSame('sort1', $this->getPropertyWithoutGetter($crudSession, 'sort'));
        $this->assertSame('sort2', $this->getPropertyWithoutGetter($newCrudSession, 'sort'));
        $this->assertSame(\SortDirection::Ascending, $this->getPropertyWithoutGetter($crudSession, 'sortDirection'));
        $this->assertSame(\SortDirection::Descending, $this->getPropertyWithoutGetter($newCrudSession, 'sortDirection'));
        $this->assertNotSame(
            $this->getPropertyWithoutGetter($crudSession, 'searchFormData'),
            $this->getPropertyWithoutGetter($newCrudSession, 'searchFormData')
        );
        $this->assertEquals(
            $this->getPropertyWithoutGetter($crudSession, 'searchFormData'),
            $this->getPropertyWithoutGetter($newCrudSession, 'searchFormData')
        );
    }

    public function testMaxPerPage(): void
    {
        $crudSession = $this->createCrudSession();
        $newCrudSession = $crudSession->setMaxPerPage(1000);

        $this->assertNotSame($crudSession, $newCrudSession);
        $this->assertSame(100, $crudSession->getMaxPerPage());
        $this->assertSame(1000, $newCrudSession->getMaxPerPage());
    }

    public function testDisplayedColumns(): void
    {
        $crudSession = $this->createCrudSession();
        $newCrudSession = $crudSession->setDisplayedColumns(['new_column']);

        $this->assertNotSame($crudSession, $newCrudSession);
        $this->assertSame(['col1'], $crudSession->getDisplayedColumns());
        $this->assertSame(['new_column'], $newCrudSession->getDisplayedColumns());
    }

    public function testSort(): void
    {
        $crudSession = $this->createCrudSession();
        $newCrudSession = $crudSession->setSort('new_sort');

        $this->assertNotSame($crudSession, $newCrudSession);
        $this->assertSame('sort1', $crudSession->getSort());
        $this->assertSame('new_sort', $newCrudSession->getSort());
    }

    public function testSortDirection(): void
    {
        $crudSession = $this->createCrudSession();
        $newCrudSession = $crudSession->setSortDirection(\SortDirection::Descending);

        $this->assertNotSame($crudSession, $newCrudSession);
        $this->assertSame(\SortDirection::Ascending, $crudSession->getSortDirection());
        $this->assertSame(\SortDirection::Descending, $newCrudSession->getSortDirection());
    }

    public function testSearchFormData(): void
    {
        $searcherFormData = $this->createSearcher();
        $crudSession = $this->createCrudSession($searcherFormData);

        $this->assertNotSame($searcherFormData, $crudSession->getSearchFormData());
        $this->assertEquals($searcherFormData, $crudSession->getSearchFormData());

        $newSearcherFormData = $this->createSearcher('username2');
        $newCrudSession = $crudSession->setSearchFormData($newSearcherFormData);

        $this->assertNotSame($crudSession, $newCrudSession);
        $this->assertNotSame($searcherFormData, $crudSession->getSearchFormData());
        $this->assertEquals($searcherFormData, $crudSession->getSearchFormData());
        $this->assertNotSame($newSearcherFormData, $newCrudSession->getSearchFormData());
        $this->assertEquals($newSearcherFormData, $newCrudSession->getSearchFormData());
    }

    public function testSearchFormDataWithObject(): void
    {
        $searcherFormData = new NestedSearcher();
        $searcherFormData->user->lastName = 'value';
        $crudSession1 = new CrudSession(100, ['col1'], 'sort1', \SortDirection::Ascending, $searcherFormData);
        $crudSession2 = $crudSession1->setSearchFormData($searcherFormData);

        $searcherFormData->user->lastName = 'modified';
        foreach ([$crudSession1, $crudSession2, clone $crudSession1] as $crudSession) {
            $sessionData = $crudSession->getSearchFormData();
            $this->assertInstanceOf(NestedSearcher::class, $sessionData);
            $this->assertSame('value', $sessionData->user->lastName);

            $sessionData->user->lastName = 'modified';
            $sessionData = $crudSession->getSearchFormData();
            $this->assertInstanceOf(NestedSearcher::class, $sessionData);
            $this->assertSame('value', $sessionData->user->lastName);
        }
    }

    public function testGetSearchFormDataNull(): void
    {
        $crudSession = $this->createCrudSession();

        $this->assertNull($crudSession->getSearchFormData());
    }

    public function testPage(): void
    {
        $crudSession = $this->createCrudSession();
        $newCrudSession = $crudSession->setPage(2);

        $this->assertNotSame($crudSession, $newCrudSession);
        $this->assertSame(1, $crudSession->getPage());
        $this->assertSame(2, $newCrudSession->getPage());
    }

    public function testSearchFormSubmittedAndValid(): void
    {
        $crudSession = $this->createCrudSession();
        $newCrudSession = $crudSession->setSearchFormSubmittedAndValid(true);

        $this->assertNotSame($crudSession, $newCrudSession);
        $this->assertFalse($crudSession->isSearchFormSubmittedAndValid());
        $this->assertTrue($newCrudSession->isSearchFormSubmittedAndValid());
    }

    protected function getPropertyWithoutGetter(CrudSession $crudSession, string $property): mixed
    {
        $reflectionMethod = (new \ReflectionClass(CrudSession::class))->getProperty($property);

        return $reflectionMethod->getValue($crudSession);
    }

    #[DataProvider('getTestSerializeProvider')]
    public function testSerialize(bool $withSearcher): void
    {
        $crudSession = $this->createCrudSessionToSerialize($withSearcher);

        $this->assertEquals($crudSession, unserialize(serialize($crudSession)));
        $this->assertEquals($crudSession, unserialize($this->serializeWithOldFormat($crudSession)));
    }

    /**
     * @return array<array<mixed>>
     */
    public static function getTestSerializeProvider(): array
    {
        return [[true], [false]];
    }

    #[DataProvider('getTestUnserializeWithUnreadableSearcherProvider')]
    public function testUnserializeWithUnreadableSearcher(string $serializedSearcher): void
    {
        $data = $this->createCrudSessionToSerialize(true)->__serialize();
        $data['serializedSearchFormData'] = $serializedSearcher;
        $crudSession = (new \ReflectionClass(CrudSession::class))->newInstanceWithoutConstructor();
        $crudSession->__unserialize($data);

        $this->assertUnreadableSearcher($crudSession);
    }

    /**
     * @return array<array<mixed>>
     */
    public static function getTestUnserializeWithUnreadableSearcherProvider(): array
    {
        return [
            ['O:15:"RemovedSearcher":0:{}'], // Class not found
            ['O:8:"stdClass":0:{}'], // Not a searcher
            ['O:7:"Closure":0:{}'], // Exception thrown
            ['bad'],
        ];
    }

    public function testUnserializeOldFormatWithRemovedSearcher(): void
    {
        $serialized = $this->serializeWithOldFormat($this->createCrudSessionToSerialize(true));
        $serialized = str_replace(UserSearcher::class, str_repeat('X', mb_strlen(UserSearcher::class)), $serialized);

        /** @var CrudSession $crudSession */
        $crudSession = unserialize($serialized);
        $this->assertUnreadableSearcher($crudSession);
    }

    protected function assertUnreadableSearcher(CrudSession $crudSession): void
    {
        $this->assertNull($crudSession->getSearchFormData());
        $this->assertFalse($crudSession->isSearchFormSubmittedAndValid());
        $this->assertSame(1, $crudSession->getPage());

        // Other values are kept
        $this->assertSame(100, $crudSession->getMaxPerPage());
        $this->assertSame(['col1'], $crudSession->getDisplayedColumns());
        $this->assertSame('sort1', $crudSession->getSort());
        $this->assertSame(\SortDirection::Descending, $crudSession->getSortDirection());
        $this->assertSame('user1', $crudSession->getUserIdentifier());
    }

    protected function createCrudSessionToSerialize(bool $withSearcher): CrudSession
    {
        return (new CrudSession(100, ['col1'], 'sort1', \SortDirection::Descending, $withSearcher ? $this->createSearcher() : null, 'user1'))
            ->setPage(5)
            ->setSearchFormSubmittedAndValid(true);
    }

    /**
     * Format used by PHP without __serialize method.
     */
    protected function serializeWithOldFormat(CrudSession $crudSession): string
    {
        $data = [];
        foreach ((array) $crudSession as $name => $value) {
            if ($value instanceof \SortDirection) {
                $value = 'DESC'; // The direction was a string
            }
            $data[str_replace("\0".CrudSession::class."\0", "\0*\0", $name)] = $value; // The properties were protected
        }

        return \sprintf('O:%d:"%s"%s', mb_strlen(CrudSession::class), CrudSession::class, mb_substr(serialize($data), 1));
    }

    protected function setPropertyWithoutGetter(CrudSession $crudSession, string $property, mixed $value): void
    {
        $reflectionMethod = (new \ReflectionClass(CrudSession::class))->getProperty($property);

        $reflectionMethod->setValue($crudSession, $value);
    }

    protected function createCrudSession(?UserSearcher $searchFormData = null): CrudSession
    {
        return new CrudSession(100, ['col1'], 'sort1', \SortDirection::Ascending, $searchFormData);
    }

    protected function createSearcher(?string $username = 'username'): UserSearcher
    {
        $searcher = new UserSearcher();
        $searcher->username = $username;

        return $searcher;
    }
}
