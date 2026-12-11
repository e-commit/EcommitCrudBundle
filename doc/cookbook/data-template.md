# Adding data to the templates

By default, a controller that extends `AbstractCrudController` or uses `CrudControllerTrait` returns the Crud object to the templates (Twig variable name: `crud`).

To pass additional variables to the Twig templates, the following methods can be overridden:
* `beforeBuild`: Add data before the generation of the Doctrine query and of the paginator
* `afterBuild`: Add data after the generation of the Doctrine query and of the paginator

Example:

```php
<?php
//src/Controller/MyCrudController
namespace App\Controller;

use Ecommit\CrudBundle\Controller\AbstractCrudController;
use Ecommit\CrudBundle\Crud\Crud;

class MyCrudController extends AbstractCrudController
{
    //...

    protected function beforeBuild(Crud $crud, array $data): array
    {
        $data['my_var'] = 'my value';
        
        return $data;
    }
    
}
