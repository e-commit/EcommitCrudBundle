# Personalized default sort

> **_NOTE:_** The sort of the CRUD replaces the `ORDER BY` of the query builder: do not define an `ORDER BY` in it. To
> sort on several criteria (example: to separate the equal values in a stable way), use an array in `sortAlias` or several
> criteria in `setDefaultPersonalizedSort` (see below).

The `setDefaultSort` method allows defining the default sort:

```php
<?php
//src/Controller/MyCrudController
namespace App\Controller;

//...

class MyCrudController extends AbstractCrudController
{
    protected function getCrudOptions(): array
    {
        //...
        
        $crudConfig = $this->createCrudConfig('my_crud'); //Passed as argument: Name of the CRUD
        $crudConfig->addColumn(id: 'id', alias: 'c1.id', label: 'Id')
            //...
            ->setRoute('my_crud_ajax')
            ->setDefaultSort('id', \SortDirection::Ascending)
            //...

        return $crudConfig->getOptions();
    }

    //...
}
```

On two columns (here it will sort on c1.id then c1.name):

```php
<?php
//src/Controller/MyCrudController
namespace App\Controller;

//...

class MyCrudController extends AbstractCrudController
{
    protected function getCrudOptions(): array
    {
        //...
        
        $crudConfig = $this->createCrudConfig('my_crud'); //Passed as argument: Name of the CRUD
        $crudConfig->addColumn(id: 'id', alias: 'c1.id', label: 'Id', sortAlias: ['c1.id', 'c1.name'])
            //...
            ->setRoute('my_crud_ajax')
            ->setDefaultSort('id', \SortDirection::Ascending)
            //...

        return $crudConfig->getOptions();
    }

    //...
}
```

> **_SECURITY:_** The values of the `sortAlias` argument are injected as is (without escaping) into the
> `ORDER BY` clause of the generated query. They must therefore be values hard-coded in the code and
> never be built from data coming from the user.

It is also possible to define a personalized default sort with the `setDefaultPersonalizedSort` method:

```php
<?php
//src/Controller/MyCrudController
namespace App\Controller;

//...

class MyCrudController extends AbstractCrudController
{
    protected function getCrudOptions(): array
    {
        //...
        
        $crudConfig = $this->createCrudConfig('my_crud'); //Passed as argument: Name of the CRUD
        $crudConfig->addColumn(id: 'id', alias: 'c1.id', label: 'Id')
            //...
            ->setRoute('my_crud_ajax')
            ->setDefaultPersonalizedSort([
                'c1.purchaseDate' => \SortDirection::Descending,
                'c1.id' => \SortDirection::Ascending,
            ])
            //...

        return $crudConfig->getOptions();
    }

    //...
}
```

> **_SECURITY:_** Unlike the sort on a column (validated against the declared columns), the aliases passed
> to `setDefaultPersonalizedSort` are injected as is (without escaping or validation) into the `ORDER BY` clause
> of the generated query. They must therefore be values hard-coded in the code and never be built
> from data coming from the user, at the risk of SQL injection.
