# Advanced customization of the Searcher class

## Customizing the search filters

### Solution 1: Using addField and updateQueryBuilder

```php
<?php
//src/Form/Searcher/CarSearcher
namespace App\Form\Searcher;

use Ecommit\CrudBundle\Crud\SearchFormBuilder;
use Ecommit\CrudBundle\Form\Filter as Filter;
use Ecommit\CrudBundle\Form\Searcher\AbstractSearcher;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * @extends AbstractSearcher<\Doctrine\ORM\QueryBuilder>
 */
class CarSearcher extends AbstractSearcher
{
    public $id;

    public $name;

    public function buildForm(SearchFormBuilder $builder, array $options): void
    {
        //Usual filter
        $builder->addFilter('id', Filter\IntegerFilter::class, [
            'comparator' => Filter\Comparator::Equal,
        ]);

        //Manual addition of a field to the search form
        $builder->addField('name', TextType::class, [
            'required' => false,
            'constraints' => [new Assert\Length(max: 255)],
        ]);
    }
    
    public function updateQueryBuilder(mixed $queryBuilder, array $options): void
    {
        //Processing of the "name" search filter
        if (null !== $this->name) {
            $queryBuilder->andWhere('c1.name = :name')
                ->setParameter('name', $this->name);
        }
    }
}
```

### Solution 2: Using a FormType class

```php
<?php
//src/Form/Searcher/CarSearcher
namespace App\Form\Searcher;

use Ecommit\CrudBundle\Form\Searcher\AbstractSearcher;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * @extends AbstractSearcher<\Doctrine\ORM\QueryBuilder>
 */
class CarSearcher extends AbstractSearcher
{
    #[Assert\Length(max: 255)]
    public $name;

    public function updateQueryBuilder(mixed $queryBuilder, array $options): void
    {
        //Processing of the "name" search filter
        if (null !== $this->name) {
            $queryBuilder->andWhere('c1.name = :name')
                ->setParameter('name', $this->name);
        }
    }
}
```

> **_NOTE:_**  Remember to validate your fields.


```php
<?php
//src/Form/Type/CarSearcherType
namespace App\Form\Type;

use App\Form\Searcher\CarSearcher;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

class CarSearcherType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder->add('name', TextType::class, [
            'required' => false,
        ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => CarSearcher::class,
        ]);
    }
}
```

```diff
<?php
//src/Controller/MyCrudController
namespace App\Controller;

//...
+ use App\Form\Type\CarSearcherType;

class MyCrudController extends AbstractCrudController
{
    protected function getCrudOptions(): array
    {
        //...
        
        $crudConfig = $this->createCrudConfig('my_crud'); //Passed as argument: Name of the CRUD
        $crudConfig->addColumn(id: 'id', alias: 'c1.id', label: 'Id')
            //...
            ->setRoute('my_crud_ajax')
-           ->createSearchForm(new CarSearcher())
+           ->createSearchForm(new CarSearcher(), CarSearcherType::class , [
+               //Searcher options
+               'form_options' => [
+                   //Form type options
+               ],
+           ])
            //...

        return $crudConfig->getOptions();
    }
}
```

### Solution 3: Creating a search filter

See [Creating a search filter](create_filter.md)


## Defining the search form options

The `configureOptions` method of `SearcherInterface` can be used to define options of the search form:

```php
//src/Form/Searcher/CarSearcher
namespace App\Form\Searcher;

use Ecommit\CrudBundle\Form\Searcher\AbstractSearcher;
use Symfony\Component\OptionsResolver\OptionsResolver;

/**
 * @extends AbstractSearcher<
 *     \Doctrine\ORM\QueryBuilder,
 *     array{my_option?: string|null},
 *     array{my_option: string|null, ...<string, mixed>}
 * >
 */
class CarSearcher extends AbstractSearcher
{
    //...

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'my_option' => null,
        ]);
    }
}
```

These options must be passed to the 3rd argument (`$options`) of the `createSearchForm` method of `CrudConfig`:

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
-           ->createSearchForm(new CarSearcher())
+           ->createSearchForm(new CarSearcher(), null , [
+               'my_option' => 'my_value',
+           ])
            //...

        return $crudConfig->getOptions();
    }
}
```

These options can finally be retrieved in the `$options` arguments of the `buildForm` and `updateQueryBuilder` methods of `SearcherInterface`.

> **_PHPSTAN:_** In `@extends`, declare only your options: first those passed to `createSearchForm`, then those received in
> `$options`. The common options of the bundle are added automatically.
