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

namespace Ecommit\CrudBundle\Tests\Functional\Controller;

use Facebook\WebDriver\JavaScriptExecutor;
use Symfony\Component\Panther\Client;
use Symfony\Component\Panther\DomCrawler\Crawler;
use Symfony\Component\Panther\DomCrawler\Form;

trait TestTrait
{
    /**
     * @return array{int, int}
     */
    protected function countRowsAndColumns(Crawler $crawler): array
    {
        $rows = $crawler->filterXPath('//table[@class="result"]/tbody/tr');
        $countRows = \count($rows);
        $columns = $rows->first()->filterXPath('td');
        $countColumns = \count($columns);

        return [$countRows, $countColumns];
    }

    /**
     * @return array{int, int}
     */
    protected function getPagination(Crawler $crawler): array
    {
        $infos = $crawler->filterXPath('//div[@class="info-pagination"]')->text();

        if (!preg_match('/^Results \d+\-\d+ \- Page (\d+)\/(\d+)$/', $infos, $groups)) {
            throw new \Exception('Bad pagination');
        }

        $page = (int) $groups[1];
        $countPages = (int) $groups[2];

        return [$page, $countPages];
    }

    /**
     * @return array{string, \SortDirection}|array{}
     */
    protected function getSort(Crawler $crawler): array
    {
        $iSort = $crawler->filterXPath('//table[@class="result"]/thead/tr/th/a/i');
        if (0 === \count($iSort)) {
            return [];
        }
        $iSort = $iSort->first();

        switch ($iSort->text()) {
            case '^':
                $sortDirection = \SortDirection::Ascending;
                break;
            case 'v':
                $sortDirection = \SortDirection::Descending;
                break;
            default:
                throw new \Exception('Bad sort direction');
        }

        $column = $iSort->filterXPath('ancestor::th')->last()->text();
        $column = str_replace(' '.$iSort->text(), '', $column);

        return [$column, $sortDirection];
    }

    protected function getFirstUsername(Crawler $crawler): ?string
    {
        $rows = $crawler->filterXPath('//table[@class="result"]/tbody/tr');
        if (0 === \count($rows)) {
            return null;
        }

        return $rows->first()->getAttribute('data-username');
    }

    protected function submitAjaxForm(Client $client, Form $form): void
    {
        // Do not use Client::submit(): with Firefox, it waits 5 seconds for a page reload
        $form->getButton()?->click();
        $this->waitForAjax($client);
    }

    /**
     * Waits until the Ajax request sent by the last action is completed (the page is then updated).
     */
    protected function waitForAjax(Client $client): void
    {
        // Counters defined in layout.html.twig
        $client->wait(10, 50)->until(static fn (JavaScriptExecutor $driver): bool => true === $driver->executeScript(<<<'JS'
            if (window.ajaxCompleted === window.ajaxChecked) {
                return false;
            }
            window.ajaxChecked = window.ajaxCompleted;

            return true;
            JS), 'No Ajax request completed');
    }
}
