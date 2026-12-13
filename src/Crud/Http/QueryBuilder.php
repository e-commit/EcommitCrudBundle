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

namespace Ecommit\CrudBundle\Crud\Http;

use Ecommit\CrudBundle\Crud\QueryBuilderInterface;
use Ecommit\CrudBundle\Crud\QueryBuilderParameterInterface;
use Symfony\Contracts\HttpClient\HttpClientInterface;
use Symfony\Contracts\HttpClient\ResponseInterface;

final class QueryBuilder implements QueryBuilderInterface
{
    /**
     * @var array<QueryBuilderQueryParameter>
     */
    private array $queryParameters = [];

    /**
     * @var array<QueryBuilderBodyParameter>
     */
    private array $bodyParameters = [];

    private ?QueryBuilderBody $body = null;
    private bool $bodyIsJson = false;

    /**
     * @var array<QueryBuilderHeaderParameter>
     */
    private array $headerParameters = [];

    /**
     * @var (\Closure(self, array<string, \SortDirection>): mixed)|null
     */
    private ?\Closure $orderBuilder = null;

    /**
     * @var (\Closure(self, int, int): mixed)|null
     */
    private ?\Closure $paginationBuilder = null;

    /**
     * @var array<string, \SortDirection>
     */
    private array $orders = [];

    private HttpClientInterface $client;

    public function __construct(private string $url, private string $httpMethod, ?HttpClientInterface $client = null)
    {
        if (null === $client) {
            // Class name as a string: symfony/http-client is an optional dependency (only for the CRUDs with an HTTP API)
            $httpClientClass = 'Symfony\Component\HttpClient\HttpClient';
            if (!class_exists($httpClientClass)) {
                throw new \LogicException('No HTTP client is passed to the QueryBuilder and the HttpClient component is not installed. Try running "composer require symfony/http-client".');
            }
            $client = $httpClientClass::create([
                'timeout' => 30, // Inactivity (maximum time without receiving data)
                'max_duration' => 30, // Total duration: otherwise, an API sending data slowly could block the process
                'max_redirects' => 0,
            ]);
        }
        $this->client = $client;
    }

    /**
     * @param \Closure(self, array<string, \SortDirection>): mixed $orderBuilder Closure arguments: $queryBuilder, $orders
     */
    public function setOrderBuilder(\Closure $orderBuilder): self
    {
        $this->orderBuilder = $orderBuilder;

        return $this;
    }

    /**
     * @param \Closure(self, int, int): mixed $paginationBuilder Closure arguments: $queryBuilder, $page, $resultsPerPage
     */
    public function setPaginationBuilder(\Closure $paginationBuilder): self
    {
        $this->paginationBuilder = $paginationBuilder;

        return $this;
    }

    /**
     * A parameter with the same name as a previous parameter of the same type (query, body or header) replaces it. To send
     * several values (e.g. several sort criteria), add a single parameter in the format expected by the API (e.g. values
     * separated by commas).
     */
    public function addParameter(QueryBuilderParameterInterface $parameter): self
    {
        if ($parameter instanceof QueryBuilderQueryParameter) {
            $this->queryParameters[] = $parameter;
        } elseif ($parameter instanceof QueryBuilderBodyParameter) {
            if (null !== $this->body) {
                throw new \Exception('Use QueryBuilderBodyParameter and QueryBuilderBody classes is not supported');
            }
            $this->bodyParameters[] = $parameter;
        } elseif ($parameter instanceof QueryBuilderBody) {
            if (\count($this->bodyParameters) > 0) {
                throw new \Exception('Use QueryBuilderBodyParameter and QueryBuilderBody classes is not supported');
            }
            $this->body = $parameter;
        } elseif ($parameter instanceof QueryBuilderHeaderParameter) {
            $this->headerParameters[] = $parameter;
        } else {
            throw new \Exception('Bad class');
        }

        return $this;
    }

    public function setBodyIsJson(bool $bodyIsJson): self
    {
        $this->bodyIsJson = $bodyIsJson;

        return $this;
    }

    public function addOrderBy(string $sort, \SortDirection $sortDirection): self
    {
        $this->orders[$sort] = $sortDirection;

        return $this;
    }

    public function orderBy(string $sort, \SortDirection $sortDirection): self
    {
        $this->orders = [];
        $this->addOrderBy($sort, $sortDirection);

        return $this;
    }

    /**
     * @param array{
     *     query?: array<string, mixed>,
     *     json?: array<string, mixed>,
     *     body?: array<string, mixed>,
     *     headers?: array<string, mixed>,
     *     ...<string, mixed>
     * } $options Options of the HTTP client
     */
    public function getResponse(int $page, int $resultsPerPage, array $options = []): ResponseInterface
    {
        // Add paginator parameters
        if ($this->paginationBuilder) {
            $this->paginationBuilder->__invoke($this, $page, $resultsPerPage);
        }

        // Add sort parameters
        if (\count($this->orders) > 0 && $this->orderBuilder) {
            $this->orderBuilder->__invoke($this, $this->orders);
        }

        // Add parameters to client options
        foreach ($this->queryParameters as $parameter) {
            $options['query'][$parameter->name] = $parameter->value;
        }
        foreach ($this->bodyParameters as $parameter) {
            $bodyType = ($this->bodyIsJson) ? 'json' : 'body';
            $options[$bodyType][$parameter->name] = $parameter->value;
        }
        if ($this->body) {
            $bodyType = ($this->bodyIsJson) ? 'json' : 'body';
            $options[$bodyType] = $this->body->value;
        }
        foreach ($this->headerParameters as $parameter) {
            $options['headers'][$parameter->name] = $parameter->value;
        }

        return $this->client->request(mb_strtoupper($this->httpMethod), $this->url, $options);
    }
}
