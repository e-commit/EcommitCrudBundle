# Displaying the results only if a search is submitted

By default, the CRUD displays the results even if the search form has not been used.

It is possible to display the results if and only if:
* the search form has been submitted 
* the data of the search form is valid

> **_SECURITY:_** This option is not an access control: a search submitted empty (filters not required) is valid and
> displays all the results. To restrict the results, filter the query builder of the CRUD, or make filters required
> (`required` option).

To do so, simply pass the value `true` to the `setDisplayResultsOnlyIfSearch` method:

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
+           ->setDisplayResultsOnlyIfSearch(true)
            //...

        return $crudConfig->getOptions();
    }

    //...
}
```
