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

use Ecommit\CrudBundle\Tests\Functional\App\StatelessCsrfKernel;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

class StatelessCsrfTest extends WebTestCase
{
    protected static function getKernelClass(): string
    {
        return StatelessCsrfKernel::class;
    }

    #[DataProvider('getTestFormsUseStatelessCsrfTokenProvider')]
    public function testFormsUseStatelessCsrfToken(string $tokenId): void
    {
        $client = static::createClient();
        $crawler = $client->request('GET', '/user');

        $this->assertResponseIsSuccessful();
        // When the token is not stateless, the value is a token stored in the session
        $this->assertSame(StatelessCsrfKernel::COOKIE_NAME, $crawler->filterXPath(\sprintf('//input[@id="%s"]', $tokenId))->attr('value'));
    }

    /**
     * @return array<array<mixed>>
     */
    public static function getTestFormsUseStatelessCsrfTokenProvider(): array
    {
        return [
            ['crud_search_user__token'],
            ['crud_display_settings_user__token'],
        ];
    }
}
