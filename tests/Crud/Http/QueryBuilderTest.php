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

namespace Ecommit\CrudBundle\Tests\Crud\Http;

use Ecommit\CrudBundle\Crud\Http\QueryBuilder;
use Ecommit\CrudBundle\Crud\Http\QueryBuilderBody;
use Ecommit\CrudBundle\Crud\Http\QueryBuilderBodyParameter;
use Ecommit\CrudBundle\Crud\Http\QueryBuilderHeaderParameter;
use Ecommit\CrudBundle\Crud\Http\QueryBuilderQueryParameter;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Response\MockResponse;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Contracts\HttpClient\ResponseInterface;

class QueryBuilderTest extends TestCase
{
    public function testEmptyQueryBuilder(): void
    {
        $queryBuilder = $this->createQueryBuider();
        $response = $queryBuilder->getResponse(1, 1);

        $this->checkRequest($response, []);
    }

    public function testDefaultClient(): void
    {
        $queryBuilder = new QueryBuilder('https://test/url', 'GET');

        /** @var object $client */
        $client = (new \ReflectionProperty($queryBuilder, 'client'))->getValue($queryBuilder);
        /** @var array<string, mixed> $options */
        $options = (new \ReflectionProperty($client, 'defaultOptions'))->getValue($client);
        $this->assertEquals(30, $options['timeout']);
        $this->assertEquals(30, $options['max_duration']);
        $this->assertSame(0, $options['max_redirects']);
    }

    public function testMethod(): void
    {
        $queryBuilder = $this->createQueryBuider('POST');
        $response = $queryBuilder->getResponse(1, 1);

        $this->checkRequest($response, [
            'method' => 'POST',
        ]);
    }

    public function testMethodQLowerCase(): void
    {
        $queryBuilder = $this->createQueryBuider('post');
        $response = $queryBuilder->getResponse(1, 1);

        $this->checkRequest($response, [
            'method' => 'POST',
        ]);
    }

    public function testAddQueryParameter(): void
    {
        $queryBuilder = $this->createQueryBuider();
        $queryBuilder->addParameter(new QueryBuilderQueryParameter('param1', 'val1'));
        $response = $queryBuilder->getResponse(1, 1);

        $this->checkRequest($response, [
            'url' => 'http://test/url?param1=val1',
        ]);
    }

    public function testAddBodyParameter(): void
    {
        $queryBuilder = $this->createQueryBuider();
        $queryBuilder->addParameter(new QueryBuilderBodyParameter('param1', 'val1'));
        $response = $queryBuilder->getResponse(1, 1);

        $this->checkRequest($response, [
            'body' => 'param1=val1',
        ]);
    }

    public function testAddBodyParameterNotAllowed(): void
    {
        $this->expectException(\Exception::class);
        $this->expectExceptionMessage('Use QueryBuilderBodyParameter and QueryBuilderBody classes is not supported');

        $queryBuilder = $this->createQueryBuider();
        $queryBuilder->addParameter(new QueryBuilderBody('val1'));
        $queryBuilder->addParameter(new QueryBuilderBodyParameter('param1', 'val1'));
    }

    public function testAddBody(): void
    {
        $queryBuilder = $this->createQueryBuider();
        $queryBuilder->addParameter(new QueryBuilderBody('val1'));
        $response = $queryBuilder->getResponse(1, 1);

        $this->checkRequest($response, [
            'body' => 'val1',
        ]);
    }

    public function testAddBodyNotAllowed(): void
    {
        $this->expectException(\Exception::class);
        $this->expectExceptionMessage('Use QueryBuilderBodyParameter and QueryBuilderBody classes is not supported');

        $queryBuilder = $this->createQueryBuider();
        $queryBuilder->addParameter(new QueryBuilderBodyParameter('param1', 'val1'));
        $queryBuilder->addParameter(new QueryBuilderBody('val1'));
    }

    public function testAddHeaderParameter(): void
    {
        $queryBuilder = $this->createQueryBuider();
        $queryBuilder->addParameter(new QueryBuilderHeaderParameter('param1', 'val1'));
        $response = $queryBuilder->getResponse(1, 1);

        $this->checkRequest($response, [
            'headers' => ['param1: val1'],
        ]);
    }

    public function testSetBodyIsJson(): void
    {
        $queryBuilder = $this->createQueryBuider();
        $queryBuilder->addParameter(new QueryBuilderBodyParameter('param1', 'val1'));
        $queryBuilder->setBodyIsJson(true);
        $response = $queryBuilder->getResponse(1, 1);

        $this->checkRequest($response, [
            'content_type_json' => true,
            'body' => '{"param1":"val1"}',
        ]);
    }

    public function testOrderBy(): void
    {
        $queryBuilder = $this->createQueryBuider();
        $queryBuilder->setOrderBuilder(static function (QueryBuilder $queryBuilder, $orders): void {
            foreach ($orders as $sort => $sortDirection) {
                $queryBuilder->addParameter(new QueryBuilderBodyParameter('sort', $sort));
                $queryBuilder->addParameter(new QueryBuilderBodyParameter('sort-direction', $sortDirection->name));
            }
        });
        $queryBuilder->orderBy('col1', \SortDirection::Ascending);
        $response = $queryBuilder->getResponse(1, 1);

        $this->checkRequest($response, [
            'body' => 'sort=col1&sort-direction=Ascending',
        ]);
    }

    public function testAddOrderBy(): void
    {
        $queryBuilder = $this->createQueryBuider();
        $queryBuilder->setOrderBuilder(static function (QueryBuilder $queryBuilder, $orders): void {
            $paramSort = [];
            $paramSortDirection = [];
            foreach ($orders as $sort => $sortDirection) {
                $paramSort[] = $sort;
                $paramSortDirection[] = $sortDirection->name;
            }
            $queryBuilder->addParameter(new QueryBuilderBodyParameter('sort', implode(',', $paramSort)));
            $queryBuilder->addParameter(new QueryBuilderBodyParameter('sort-direction', implode(',', $paramSortDirection)));
        });
        $queryBuilder->addOrderBy('col1', \SortDirection::Ascending);
        $queryBuilder->addOrderBy('col2', \SortDirection::Descending);
        $response = $queryBuilder->getResponse(1, 1);

        $this->checkRequest($response, [
            'body' => 'sort=col1%2Ccol2&sort-direction=Ascending%2CDescending',
        ]);
    }

    public function testPagination(): void
    {
        $queryBuilder = $this->createQueryBuider();
        $queryBuilder->setPaginationBuilder(static function (QueryBuilder $queryBuilder, $page, $resultsPerPage): void {
            $queryBuilder->addParameter(new QueryBuilderBodyParameter('page', $page));
            $queryBuilder->addParameter(new QueryBuilderBodyParameter('per_page', $resultsPerPage));
        });
        $response = $queryBuilder->getResponse(10, 100);

        $this->checkRequest($response, [
            'body' => 'page=10&per_page=100',
        ]);
    }

    /**
     * A parameter with the same name replaces the previous one: also needed by the builders, which add their parameters
     * again at each call of getResponse.
     */
    public function testParameterWithSameName(): void
    {
        $queryBuilder = $this->createQueryBuider('POST');
        $queryBuilder->addParameter(new QueryBuilderQueryParameter('param', 'val1'));
        $queryBuilder->addParameter(new QueryBuilderQueryParameter('param', 'val2'));
        $queryBuilder->addParameter(new QueryBuilderBodyParameter('param', 'val1'));
        $queryBuilder->addParameter(new QueryBuilderBodyParameter('param', 'val2'));
        $queryBuilder->addParameter(new QueryBuilderHeaderParameter('param', 'val1'));
        $queryBuilder->addParameter(new QueryBuilderHeaderParameter('param', 'val2'));
        $queryBuilder->setPaginationBuilder(static function (QueryBuilder $queryBuilder, $page, $resultsPerPage): void {
            $queryBuilder->addParameter(new QueryBuilderQueryParameter('page', $page));
        });
        $queryBuilder->getResponse(1, 10);
        $response = $queryBuilder->getResponse(2, 10);

        $this->checkRequest($response, [
            'method' => 'POST',
            'url' => 'http://test/url?param=val2&page=2',
            'body' => 'param=val2',
            'headers' => [
                'param: val2',
            ],
        ]);
    }

    public function testFull(): void
    {
        $queryBuilder = $this->createQueryBuider('POST');
        $queryBuilder->addParameter(new QueryBuilderQueryParameter('queryparam1', 'queryparamval1'));
        $queryBuilder->addParameter(new QueryBuilderBodyParameter('bodyparam1', 'bodyparamval1'));
        $queryBuilder->addParameter(new QueryBuilderHeaderParameter('headerparam1', 'headerparamval1'));
        $queryBuilder->setOrderBuilder(static function (QueryBuilder $queryBuilder, $orders): void {
            foreach ($orders as $sort => $sortDirection) {
                $queryBuilder->addParameter(new QueryBuilderQueryParameter('sort', $sort));
                $queryBuilder->addParameter(new QueryBuilderQueryParameter('sort-direction', $sortDirection->name));
            }
        });
        $queryBuilder->setPaginationBuilder(static function (QueryBuilder $queryBuilder, $page, $resultsPerPage): void {
            $queryBuilder->addParameter(new QueryBuilderQueryParameter('page', $page));
            $queryBuilder->addParameter(new QueryBuilderQueryParameter('per_page', $resultsPerPage));
        });

        $queryBuilder->orderBy('col1', \SortDirection::Ascending);
        $response = $queryBuilder->getResponse(10, 100);

        $this->checkRequest($response, [
            'method' => 'POST',
            'url' => 'http://test/url?queryparam1=queryparamval1&page=10&per_page=100&sort=col1&sort-direction=Ascending',
            'body' => 'bodyparam1=bodyparamval1',
            'headers' => [
                'headerparam1: headerparamval1',
            ],
        ]);
    }

    protected function createQueryBuider(string $method = 'GET'): QueryBuilder
    {
        $callback = static function (string $method, string $url, array $options): MockResponse {
            // Result : Returns request options
            /** @var array{body?: mixed, headers?: array<string>, ...<string, mixed>} $options */
            $result = [
                'method' => $method,
                'url' => $url,
                'content_type_json' => false,
                'body' => null,
                'headers' => [],
            ];
            if (isset($options['body'])) {
                $result['body'] = $options['body'];
            }
            if (isset($options['headers'])) {
                foreach ($options['headers'] as $header) {
                    if ('Content-Type: application/json' === $header) {
                        $result['content_type_json'] = true;
                    } elseif ('Accept: */*' !== $header) {
                        $result['headers'][] = $header;
                    }
                }
            }

            return new MockResponse(json_encode($result, \JSON_THROW_ON_ERROR));
        };
        $client = new MockHttpClient($callback);

        return new QueryBuilder('http://test/url', $method, $client);
    }

    /**
     * @param array<string, mixed> $options
     */
    protected function checkRequest(ResponseInterface $response, array $options): void
    {
        $resolver = new OptionsResolver();
        $resolver->setDefaults([
            'method' => 'GET',
            'url' => 'http://test/url',
            'content_type_json' => false,
            'body' => null,
            'headers' => [],
        ]);
        $expectedOptions = $resolver->resolve($options);
        /** @var array{headers: array<string>, ...<string, mixed>} $options */
        $options = json_decode($response->getContent(), true);

        ksort($expectedOptions);
        ksort($options);

        // Remove Content-Length and Content-Type headers
        foreach ($options['headers'] as $index => $header) {
            if (preg_match('/^Content-(Length|Type)/', $header)) {
                unset($options['headers'][$index]);
            }
        }

        $this->assertSame($expectedOptions, $options);
    }
}
