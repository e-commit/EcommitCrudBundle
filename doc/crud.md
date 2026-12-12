# Creating a CRUD

## Introduction

Suppose that our project has these 2 Doctrine entities:

```php
<?php
//src/Entity/Car
namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity]
class Car
{
    #[ORM\Id]
    #[ORM\Column(type: 'integer')]
    #[ORM\GeneratedValue(strategy: 'AUTO')]
    protected $id;

    #[ORM\Column(type: 'string', length: 255)]
    protected $name;

    #[ORM\Column(type: 'date')]
    #[Assert\Type(\DateTimeInterface::class)]
    protected $purchaseDate;

    #[ORM\ManyToOne(targetEntity: Category::class)]
    #[ORM\JoinColumn(name: 'category_id', referencedColumnName: 'id')]
    protected $category;

    #[ORM\Column(type: 'boolean')]
    protected $active;

    //Getters and Setters

    //...
}
```

```php
<?php
//src/Entity/Category
namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
class Category
{

    #[ORM\Id]
    #[ORM\Column(type: 'integer')]
    #[ORM\GeneratedValue(strategy: 'AUTO')]
    protected $id;

    #[ORM\Column(type: 'string', length: 255)]
    protected $name;

    public function __toString()
    {
        return $this->name;
    }

    //Getters and Setters

    //...
}
```

## Creating the controller

We must create a controller class that extends the abstract class `Ecommit\CrudBundle\Controller\AbstractCrudController`. 

Our class must override the abstract methods:
* getCrudOptions
* getTemplateName

```php
<?php
//src/Controller/MyCrudController
namespace App\Controller;

use App\Entity\Car;
use Doctrine\ORM\EntityManagerInterface;
use Ecommit\CrudBundle\Controller\AbstractCrudController;
use Symfony\Component\Routing\Attribute\Route;

/**
 * @extends AbstractCrudController<\Doctrine\ORM\QueryBuilder>
 */
class MyCrudController extends AbstractCrudController
{
    public function __construct(private EntityManagerInterface $em)
    {
    }

    protected function getCrudOptions(): array
    {
        $queryBuilder = $this->em->createQueryBuilder();
        $queryBuilder->from(Car::class, 'c1')
            ->select('c1, c2')
            ->innerJoin('c1.category', 'c2');
        
        $crudConfig = $this->createCrudConfig('my_crud'); //Passed as argument: Name of the CRUD
        $crudConfig->addColumn(id: 'id', alias: 'c1.id', label: 'Id')
            ->addColumn(id: 'name', alias: 'c1.name', label: 'Name')
            ->addColumn(id: 'category', alias: 'c2.name', label: 'Category', searchAlias: 'c2.id')
            ->addColumn(id: 'purchase_date', alias: 'c1.purchaseDate', label: 'Purchase date')
            ->addColumn(id: 'active', alias: 'c1.active', label: 'Active')
            ->setQueryBuilder($queryBuilder)
            ->setMaxPerPage([2, 5, 10], 5)
            ->setDefaultSort('id', \SortDirection::Ascending)
            ->setRoute('my_crud_ajax')
            ->setPersistentSettings(true); //Saves the display settings in the database. Default: false

        return $crudConfig->getOptions();
    }
    
    protected function getTemplateName(string $action): string
    {
        return sprintf('my_crud/%s.html.twig', $action);
    }
    
    #[Route('/my-crud', name: 'my_crud')]
    public function crudAction()
    {
        return $this->getCrudResponse();
    }

    #[Route('/my-crud/ajax', name: 'my_crud_ajax')]
    public function ajaxCrudAction()
    {
        return $this->getAjaxCrudResponse();
    }
}
```

> **_NOTE:_** PHPStan: as in the Searchers, the type of the query builder of the controller must be declared:
> `@extends AbstractCrudController<\Doctrine\ORM\QueryBuilder>` (or `@use CrudControllerTrait<...>` with the trait).
> `$crud->getQueryBuilder()` is then typed in `beforeBuild` and `afterBuild`.

Explanations of getCrudOptions():

* With `$this->createCrudConfig('my_crud')`, we create a CRUD configuration (instance of `Ecommit\CrudBundle\Crud\CrudConfig`) whose name is `my_crud`.
* We declare each column of the CRUD with the `addColumn()` method, with the following arguments (using PHP named arguments is recommended):
    * **id**: Id of the column (we give an ID to the column). This ID is completely independent of the DQL/SQL column names. **In this document, each time we talk about the ID of a column, this parameter is meant. Required**
    * **alias**: Doctrine alias (of the query builder) used for the Doctrine query **Required**
    * **label**: Label given to the column (the label will be translated if translation is enabled in the project)
    * **sortable**: Boolean that defines whether sorting is enabled (or not) on this column **Default: True**
    * **displayedByDefault**: Boolean that defines whether this column is displayed (or not) by default **Default: True**
    * **searchAlias**: Doctrine alias used for the DQL/SQL search. If not defined, uses the Doctrine alias defined by the `alias` argument
    * **sortAlias**: Doctrine alias(es) (string or array of strings) used when sorting on this column. If not defined, uses the Doctrine alias defined by the `alias` argument. The sort replaces the `ORDER BY` of the query builder: to add secondary criteria, use an array (see [Sort](cookbook/sort.md))

> **_SECURITY:_** The `alias`, `searchAlias` and `sortAlias` arguments are injected as is (without escaping)
> into the generated DQL/SQL query. They must therefore be values hard-coded in the code and never be
> built from data coming from the user (HTTP request, database, etc.), at the risk of
> SQL injection.

* We give the Doctrine query (as a QueryBuilder object) with the `setQueryBuilder()` method. The CRUD engine will automatically modify this query, according to the actions requested by the user
* We define the possible numbers of results per page with the `setMaxPerPage()` method. This method takes 2 parameters:
    * An array containing the different possible numbers of results per page. **Required**
    * The default number of results per page: one of the values of the array (otherwise, an exception is thrown). **Required**
* We define the default sort with the `setDefaultSort` method. This method takes 2 parameters:
    * The id of the column used for the default sort (a column of the CRUD, otherwise an exception is thrown) **Required**
    * The default sort direction (`\SortDirection::Ascending` or `\SortDirection::Descending`). **Required**
* With the `setRoute` function, we define the Ajax route used to update our list
* With the `setPersistentSettings` function, we enable saving the display settings of the users in the database. Disabled by default.
  Ignored if the logged-in user is not a Doctrine entity (example: in-memory user) or if their identifier is composite.
  [Deleting the settings of a user](cookbook/persistent_settings.md)
* We return the array of options of the CRUD, built by the `getOptions()` method

## Adding templates

```twig
{# templates/my_crud/index.html.twig #}
{% extends 'layout.html.twig' %}

{% block content %}
    <div id="crud_list">
        {% include 'my_crud/list.html.twig' %}
    </div>
{% endblock %}
```

```twig
{# templates/my_crud/list.html.twig #}
{% if crud.paginator %}
    <div>
        <table class="result">
            <thead>
            <tr>
                {{ crud_th('id', crud) }}
                {{ crud_th('name', crud) }}
                {{ crud_th('category', crud) }}
                {{ crud_th('purchase_date', crud) }}
                {{ crud_th('active', crud) }}
            </tr>
            </thead>
            <tbody>
            {% for car in crud.paginator %}
                <tr>
                    {{ crud_td('id', crud, car.id) }}
                    {{ crud_td('name', crud, car.name) }}
                    {{ crud_td('category', crud, car.category.name) }}
                    {{ crud_td('purchase_date', crud, car.purchaseDate|date('Y-m-d')) }}
                    {{ crud_td('active', crud, (car.active) ? 'yes' : 'no') }}
                </tr>
            {% endfor %}
            </tbody>
        </table>
    </div>


    <div class="info-pagination">
        {{ 'pagination_count_results'|trans({'count': crud.paginator.count}) }}<br />
        {{ 'pagination_indices'|trans({'first': crud.paginator.firstIndice, 'last': crud.paginator.lastIndice}) }}  -
        {{ 'pagination_pages'|trans({'page': crud.paginator.page, 'lastPage': crud.paginator.lastPage}) }}
    </div>

    {{ crud_paginator_links(crud) }}
{% endif %}

{{ crud_display_settings(crud) }}
```

For example, you can add the following translations (+intl-icu) to your project:

```yaml
# translations/messages+intl-icu.fr.yaml
pagination_count_results: >
    {count, plural,
        =0    {Pas de résultat}
        one   {1 résultat trouvé}
        other {# résultats trouvés}
    }
pagination_indices: Résultats {first}-{last}
pagination_pages: Page {page}/{lastPage}
```

## Adding a search form (OPTIONAL)

The Searcher class represents the fields of the search form.

If you do not want to enable the search form on the CRUD, skip this paragraph.

Our class must extend `Ecommit\CrudBundle\Form\Searcher\AbstractSearcher` (or implement `Ecommit\CrudBundle\Form\Searcher\SearcherInterface`):

```php
<?php
//src/Form/Searcher/CarSearcher
namespace App\Form\Searcher;

use App\Entity\Category;
use Ecommit\CrudBundle\Crud\SearchFormBuilder;
use Ecommit\CrudBundle\Form\Filter as Filter;
use Ecommit\CrudBundle\Form\Searcher\AbstractSearcher;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * @extends AbstractSearcher<\Doctrine\ORM\QueryBuilder>
 */
class CarSearcher extends AbstractSearcher
{
    public $id;

    public $name;

    public $nameEmpty;

    public $purchaseBeginningDate;

    public $purchaseEndDate;

    public $category;

    public $active;

    public function buildForm(SearchFormBuilder $builder, array $options): void
    {
        //The addFilter method has 3 arguments:
        //  - The name of the filter = Name of the property in this class (create in this class a public property or one with getters / setters)
        //  - The type of the filter to use
        //  - An array of options (optional)

        //The link between a filter and a property of this class is made by the 1st argument of the addFilter method.
        //By default, the link between a filter and a column of the CRUD is made by the 1st argument of the addFilter method.
        //If the name of the filter is not identical to the ID of a column of the CRUD, the ID of the associated CRUD column
        //can be specified for each filter (see the examples below for the "nameEmpty", "purchaseBeginningDate" and "purchaseEndDate" filters)

        $builder->addFilter('id', Filter\IntegerFilter::class, [
            'comparator' => Filter\Comparator::Equal,
            'type_options' => [
                //Limits of an "integer" column (an out-of-range value causes an SQL error with PostgreSQL)
                'constraints' => [new Assert\Range(min: -2147483648, max: 2147483647)],
            ],
        ]);

        $builder->addFilter('name', Filter\TextFilter::class, [
            'match' => Filter\TextMatch::StartsWith,
        ]);

        $builder->addFilter('nameEmpty', Filter\NullFilter::class, [
            //We do not want to link the "nameEmpty" filter to the "nameEmpty" column of the CRUD (which does not exist).
            //So we specify the ID of the column manually
            'column_id' => 'name',
            'type_options' => [
                'label' => 'Name empty',
            ],
        ]);

        $builder->addFilter('purchaseBeginningDate', Filter\DateFilter::class, [
            'comparator' => Filter\Comparator::GreaterThanOrEqual,
            'column_id' => 'purchase_date',
            'type_options' => [
                'label' => 'Purchase date - From'
            ],
        ]);

        $builder->addFilter('purchaseEndDate', Filter\DateFilter::class, [
            'comparator' => Filter\Comparator::LessThanOrEqual,
            'column_id' => 'purchase_date',
            'type_options' => [
                'label' => 'Purchase date - To'
            ],
        ]);

        $builder->addFilter('active', Filter\BooleanFilter::class);

        $builder->addFilter('category', Filter\EntityFilter::class, [
            'class' => Category::class,
            'multiple' => true,
        ]);
    }
}
```

> **_NOTE:_**  The `@extends` annotation is only useful for PHPStan and your IDE. It indicates the type of `$queryBuilder` in the
> `updateQueryBuilder` method.

> **_NOTE:_**  The list of the different available filters (and their configurations) is available [here](references/filters.md)

> **_NOTE:_**  It is also possible to make more complex searches without using the predefined filters. [Learn more](cookbook/advanced-searcher.md)

> **_NOTE:_**  The Searcher class is a data object (it is stored in the session), not a service: it is
> automatically excluded from the service container and must be instantiated with `new`. To use a service in the
> Searcher class, pass it through [the search form options](cookbook/advanced-searcher.md#defining-the-search-form-options).

Once the Searcher class is created, we must modify our controller:

```diff
<?php
//src/Controller/MyCrudController
namespace App\Controller;

//...
+ use App\Form\Searcher\CarSearcher;

class MyCrudController extends AbstractCrudController
{
    protected function getCrudOptions(): array
    {
        //...
        
        $crudConfig = $this->createCrudConfig('my_crud'); //Passed as argument: Name of the CRUD
        $crudConfig->addColumn(id: 'id', alias: 'c1.id', label: 'Id')
            //...
            ->setRoute('my_crud_ajax')
+           ->createSearchForm(new CarSearcher())
            //...

        return $crudConfig->getOptions();
    }
}
```

We must then create a new Twig template:

```twig
{# templates/my_crud/search.html.twig #}
{{ crud_search_form_start(crud) }}
    {{ form_row(crud.searchForm.id) }}
    {{ form_row(crud.searchForm.name) }}
    {{ form_row(crud.searchForm.nameEmpty) }}
    {{ form_row(crud.searchForm.purchaseBeginningDate) }}
    {{ form_row(crud.searchForm.purchaseEndDate) }}
    {{ form_row(crud.searchForm.active) }}
    {{ form_row(crud.searchForm.category) }}

    <div>
        {{ crud_search_form_submit(crud) }}
        {{ crud_search_form_reset(crud) }}
    </div>
</form>
```

And finally modify the main template:

```twig
{# templates/my_crud/index.html.twig #}
{% extends 'layout.html.twig' %}

{% block content %}
    <div id="crud_search">
        {% include 'my_crud/search.html.twig'  %}
    </div>

    <div id="crud_list">
        {% include 'my_crud/list.html.twig' %}
    </div>
{% endblock %}
```

> **_NOTE:_**  [Learn more about the configuration of the search form](references/searcher.md)



> **_NOTE:_**  [Learn more about the advanced use of the CRUD](../README.md#advanced-features)
