# Creating the paginator manually

By default, a `Ecommit\DoctrineUtils\Paginator\AbstractDoctrinePaginator` paginator is automatically created. The default behavior can be modified with
the `setBuildPaginator` method.

**Example 1 - Generation options:**

```diff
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
+           ->setBuildPaginator([
+               //Options of Ecommit\DoctrineUtils\Paginator\DoctrinePaginatorBuilder::createDoctrinePaginator
+               'by_identifier' => 'c1.id',
+               'count' => [
+                   'behavior' => 'count_by_alias',
+                   'alias' => 'c1.id',
+               ],
+           ])
            //...

        return $crudConfig->getOptions();
    }

    //...
}
```

**Example 2 - Manual creation of the paginator:**

```diff
<?php
//src/Controller/MyCrudController
namespace App\Controller;

+ use Ecommit\CrudBundle\Crud\Crud;
+ use Ecommit\DoctrineUtils\Paginator\DoctrineORMPaginator;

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
+           ->setBuildPaginator(function (Crud $crud, int $page, int $resultsPerPage) {
+               $queryBuilder = $crud->getQueryBuilder();
+               $queryBuilder->andWhere('c1.active = true');
+               $paginator = new DoctrineORMPaginator([
+                   'query_builder' => $queryBuilder,
+                   'page' => $page,
+                   'max_per_page' => $resultsPerPage,
+               ]);
+
+               return $paginator;
+           })
            //...

        return $crudConfig->getOptions();
    }

    //...
}
```
