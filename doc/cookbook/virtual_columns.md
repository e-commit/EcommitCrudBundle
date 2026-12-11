# Virtual columns

Virtual columns can be added to the CRUD. A virtual column is not displayed in the results list
but the users can search on it.

To add a virtual column, the `addVirtualColumn` method must be used.

This method takes the following arguments:
* **id**: Id of the column (we give an ID to the column). This ID is completely independent of the DQL/SQL column names. **In this document, each time we talk about the ID of a column, this parameter is meant. Required**
* **alias**: Doctrine alias (of the query builder) used for the Doctrine query **Required**
* **searchAlias**: Doctrine alias used for the DQL/SQL search. If not defined, uses the Doctrine alias defined by the `alias` argument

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
+           ->addVirtualColumn(id: 'my_virtual_column', alias: 'c1.name')
            ->setRoute('my_crud_ajax')
            //...

        return $crudConfig->getOptions();
    }

    //...
}
```
