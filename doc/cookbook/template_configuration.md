# Default configuration of the CRUD templates

It is possible to define the default options of the following Twig functions:
* paginator_links (cannot be defined for a CRUD: use crud_paginator_links instead. An exception is thrown). Its options
  also apply to crud_paginator_links, except `page_parameter`: the CRUD always reads the `page` parameter of the URL
* crud_paginator_links
* crud_th
* crud_td
* crud_display_settings
* crud_search_form_start
* crud_search_form_submit
* crud_search_form_reset

Another function (example: misspelled name) throws an exception.

These default options can be defined:
* For the application
* For a CRUD


The order of priority taken into account for the options is the following:
* Options defined when calling the Twig function
* Options defined in the options of the CRUD
* Options defined in the application
* Default options of EcommitCrudBundle

## Options defined in the application

```yaml
#config/packages/ecommit_crud.yaml
ecommit_crud:
    twig_functions_configuration:
        #Name of the Twig function
        crud_td:
            #Default options
            td_attr:
                class: 'my-class'
```

> **Security**: The `escape` option of `crud_td` cannot be defined in the application nor in the options of a CRUD (an
> exception is thrown): it would disable the escaping of all the cells of all the CRUDs, or of a CRUD (XSS vulnerability).
> To display trusted HTML, define it only when calling the Twig function:
> `{{ crud_td('my_column', crud, value, {'escape': false}) }}`

> **Security**: Bootstrap 5 theme: with the `repeated_values_string` option of `crud_td`, the original value of a repeated
> cell is put (escaped) in the `title` attribute of its tooltip. Keep the HTML sanitizer of the Bootstrap tooltips (default
> `sanitize: true` option): with the `html: true` and `sanitize: false` options, this value would be interpreted as HTML
> (XSS vulnerability).

## Options defined in the CRUD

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
+           ->setTwigFunctionsConfiguration([
+               //Name of the Twig function
+               'crud_td' => [
+                   //Default options
+                   'td_attr' => ['class' => 'my-class'],
+               ],
+           ])
            //...

        return $crudConfig->getOptions();
    }

    //...
}
```
