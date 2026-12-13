# Using a CRUD with an HTTP API

The HttpClient component of Symfony is required (it is no longer installed with the bundle):

```bash
composer require symfony/http-client
```

Example with [the Opendatasoft API Correspondance Code INSEE - Code Postal](https://public.opendatasoft.com/explore/dataset/correspondance-code-insee-code-postal/api/):

```php
<?php
//src/Controller/MyHttpController
namespace App\Controller;

use App\Form\Searcher\CitySearcher;
use Ecommit\CrudBundle\Controller\AbstractCrudController;
use Ecommit\CrudBundle\Crud\Crud;
use Ecommit\CrudBundle\Crud\Http\QueryBuilder;
use Ecommit\CrudBundle\Crud\Http\QueryBuilderQueryParameter;
use Ecommit\Paginator\ArrayPaginator;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Contracts\HttpClient\HttpClientInterface;

/**
 * @extends AbstractCrudController<\Ecommit\CrudBundle\Crud\Http\QueryBuilder>
 */
class MyHttpController extends AbstractCrudController
{
    protected function getCrudOptions(): array
    {
        /*
         * Demo of the API: https://public.opendatasoft.com/api/records/1.0/search?dataset=correspondance-code-insee-code-postal&q=annecy
         *
         * See https://public.opendatasoft.com/explore/dataset/correspondance-code-insee-code-postal/api/
         *
         * The REST API returns a JSON to us
         * Properties we are interested in:
         *      nhits (number of results found)
         *      records (results found)
         *          For each result found:
         *              fields.nom_comm (name of the city)
         *              fields.postal_code (postal code)
         *              population (population)
         *              record_timestamp (timestamp of the record)
         */

        //Creation of the QueryBuilder
        //Definition of the REST URL, called with GET
        //If the HTTP client (3rd argument) is not passed, a default client is used (see below)
        $queryBuilder = new QueryBuilder('https://public.opendatasoft.com/api/records/1.0/search', 'GET', $this->container->get(HttpClientInterface::class));

        /*
         * Definition of the "dataset" parameter added with GET to the request.
         *
         * At different times (in this method and in the class of the search form), the $queryBuilder object can be modified:
         *
         * To add elements to the HTTP request, the "addParameter" method can be called, passing it as parameter
         * an instance of one of the following classes:
         *      Ecommit\CrudBundle\Crud\Http\QueryBuilderQueryParameter: Parameter passed with GET (query)
         *      Ecommit\CrudBundle\Crud\Http\QueryBuilderBodyParameter: Parameter passed in the body
         *      Ecommit\CrudBundle\Crud\Http\QueryBuilderBody: Single parameter (without name) passed in the body
         *      Ecommit\CrudBundle\Crud\Http\QueryBuilderHeaderParameter: Parameter passed in the header
         *
         * A parameter with the same name as a previous parameter of the same class replaces it.
         *
         * The "setBodyIsJson" method can be called to define a request in JSON format.
         */
        $queryBuilder->addParameter(new QueryBuilderQueryParameter('dataset', 'correspondance-code-insee-code-postal'));

        //OPTIONAL - Addition of the handling of the pagination to the HTTP request
        $queryBuilder->setPaginationBuilder(function (QueryBuilder $queryBuilder, $page, $resultsPerPage): void {
            $start = ($page - 1) * $resultsPerPage;

            $queryBuilder->addParameter(new QueryBuilderQueryParameter('rows', $resultsPerPage));
            $queryBuilder->addParameter(new QueryBuilderQueryParameter('start', $start));
        });

        //OPTIONAL - Addition of the handling of the sort to the HTTP request
        $queryBuilder->setOrderBuilder(function (QueryBuilder $queryBuilder, $orders): void {
            //A single "sort" parameter for all the criteria (a second "sort" parameter would replace the first one).
            //The format of several criteria depends on the API (example: separated by commas)
            $sorts = [];
            foreach ($orders as $sort => $sortDirection) {
                $sorts[] = (($sortDirection === \SortDirection::Ascending) ? '-' : '').$sort;
            }
            $queryBuilder->addParameter(new QueryBuilderQueryParameter('sort', implode(',', $sorts)));
        });

        $crudConfig = $this->createCrudConfig('my_http_crud');
        $crudConfig->addColumn(id: 'name', alias: 'fields.nom_comm', label: 'Name', sortable: false)
            ->addColumn(id: 'postal_code', alias: 'fields.postal_code', label: 'Postal code', sortable: false)
            ->addColumn(id: 'population', alias: 'fields.population', label: 'Population', sortAlias: 'population')
            ->addColumn(id: 'timestamp', alias: 'record_timestamp', label: 'Timestamp', sortable: false)
            ->setQueryBuilder($queryBuilder)
            ->setMaxPerPage([2, 5, 10], 5)
            ->setDefaultSort('population', \SortDirection::Descending)
            ->setRoute('my_http_crud_ajax')
            ->setBuildPaginator(function (Crud $crud, int $page, int $resultsPerPage) {
                //The API refuses to go beyond 10000 results. The page number is chosen by the user (URL) and
                //stored in the session: without this limit, the list would remain in error
                $page = min($page, intdiv(10000, $resultsPerPage));

                //HTTP call + decoding of the JSON of the response
                $response = json_decode($crud->getQueryBuilder()->getResponse($page, $resultsPerPage)->getContent());

                //Creation of the paginator
                $paginator = new ArrayPaginator([
                    'page' => $page,
                    'max_per_page' => $resultsPerPage,
                    'data' => $response->records,
                    'count' => $response->nhits,
                ]);

                return $paginator;
            })
            ->setSearchForm(new CitySearcher())
            ->setPersistentSettings(true);

        return $crudConfig->getOptions();
    }

    protected function getTemplateName(string $action): string
    {
        return sprintf('my_http_crud/%s.html.twig', $action);
    }

    #[Route('/my-http-crud', name: 'my_http_crud')]
    public function crudAction()
    {
        return $this->getCrudResponse();
    }

    #[Route('/my-http-crud/ajax', name: 'my_http_crud_ajax')]
    public function ajaxCrudAction()
    {
        return $this->getAjaxCrudResponse();
    }

    public static function getSubscribedServices(): array
    {
        return array_merge(parent::getSubscribedServices(), [
            HttpClientInterface::class,
        ]);
    }
}
```


```php
<?php
//src/Form/Searcher/CitySearcher
namespace App\Form\Searcher;

use Ecommit\CrudBundle\Crud\Http\QueryBuilderQueryParameter;
use Ecommit\CrudBundle\Crud\SearchFormBuilder;
use Ecommit\CrudBundle\Form\Searcher\AbstractSearcher;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * @extends AbstractSearcher<\Ecommit\CrudBundle\Crud\Http\QueryBuilder>
 */
class CitySearcher extends AbstractSearcher
{
    #[Assert\Length(max: 50)]
    public $text;

    public function buildForm(SearchFormBuilder $builder, array $options): void
    {
        //Addition of a search field

        $builder->addField('text', TextType::class, [
            'label' => 'Query',
            'required' => false,
        ]);
    }

    public function updateQueryBuilder(mixed $queryBuilder, array $options): void
    {
        //Processing of the search

        if (null !== $this->text && is_scalar($this->text)) {
            $queryBuilder->addParameter(new QueryBuilderQueryParameter('q', $this->text));
        }
    }
}
```

## Default HTTP client

If no HTTP client is passed to the constructor of `QueryBuilder`, a default client is used with the following options:

* `timeout`: 30 seconds of inactivity (maximum time without receiving data, not the total duration)
* `max_duration`: 30 seconds (total duration of the request, response included)
* `max_redirects`: 0 (redirects are not followed)

To modify these options, pass your own HTTP client to the constructor, or pass the options when calling:

```php
$queryBuilder->getResponse($page, $resultsPerPage, ['timeout' => 60, 'max_duration' => 60, 'max_redirects' => 3]);
```

A client passed to the constructor keeps its own options, not those above. Example: the client of the framework
(`HttpClientInterface` service) follows up to 20 redirects and has no maximum duration by default: define them in its
configuration (`framework.http_client`) or when calling `getResponse`.

> **_SECURITY:_** Use an `https://` URL, and never build its domain from data coming from the
> user.
