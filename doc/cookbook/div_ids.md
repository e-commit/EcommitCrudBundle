# Customizing the div IDs

By default, the IDs of the list and search DIVs are:

| DIV | ID |
| --- | --- |
| Results list DIV | crud_list |
| Search form DIV | crud_search |

These IDs can be changed with the `setListDivId` and `setSearchDivId` methods:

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
+           ->setListDivId('my_div1')
+           ->setSearchDivId('my_div2')
            //...

        return $crudConfig->getOptions();
    }

    //...
}
```

The IDs must start with a letter and contain only letters, digits, `_` and `-` (otherwise, an exception is thrown): they are
used in CSS selectors (`#my_div1`), where an ID such as `1list` or `list.users` would not work.
