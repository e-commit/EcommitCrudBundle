# EntityAjaxType

**Class / Service**: `Ecommit\CrudBundle\Form\Type\EntityAjaxType`

Form type that allows selecting a Doctrine entity in a drop-down list whose results are
provided with Ajax (ideal for long drop-down lists).

Can be used, for example, with [Select2](https://select2.org/)


## Options

| Option | Description | Required  | Default value |
| ------ | ----------- | --------| ----------------- |
| class | Class of the Doctrine entity | Yes | |
| route_name | Symfony route for the Ajax request | Yes | |
| multiple | Multiple choice or not | No | No |
| em | Doctrine entity manager to use | No | Default entity manager according to the `class` option |
| query_builder | Query Builder (or anonymous function that receives the repository and returns a Query Builder) that determines the entities **accepted on submission**. See [Security](#security-restricting-the-accepted-entities) | No | All the entities of `class` |
| choice_label | Rendering of the labels | No | |
| route_parameters | Parameters of the Symfony route for the Ajax request | No | [ ] |
| max_elements | Maximum number of elements that can be selected | No | 10000 |


## Security: restricting the accepted entities

The entities are defined in two independent places:

* The Ajax route (`route_name`) determines the entities **offered** to the user
* The `query_builder` option determines the entities **accepted** on submission of the form

> **_SECURITY:_** If the Ajax route restricts the entities (for example to those of the logged-in user), the
> `query_builder` option must apply **the same restrictions**. Otherwise, a user can manually submit the identifier
> of an entity that is not offered to them: it will be accepted and its label may be displayed.

To avoid forgetting a restriction, it is recommended to define it only once, in the repository:

```php
<?php
//src/Repository/ClientRepository
namespace App\Repository;

//...

class ClientRepository extends ServiceEntityRepository
{
    //...

    public function createAllowedQueryBuilder(User $user): QueryBuilder
    {
        return $this->createQueryBuilder('c')
            ->andWhere('c.company = :company')
            ->setParameter('company', $user->getCompany());
    }
}
```

In the form:

```php
$builder->add('client', EntityAjaxType::class, [
    'class' => Client::class,
    'route_name' => 'client_autocomplete',
    'choice_label' => 'name',
    'query_builder' => static fn (ClientRepository $repository) => $repository->createAllowedQueryBuilder($user),
]);
```

In the action of the Ajax route:

```php
$clients = $clientRepository->createAllowedQueryBuilder($user)
    //The search term must be filtered only here
    ->andWhere('c.name LIKE :term')
    ->setParameter('term', '%'.$term.'%')
    ->setMaxResults(20)
    ->getQuery()
    ->getResult();
```


## Customizing the rendering

The field is rendered by the `ecommit_crud_entity_ajax_widget` block of the `@EcommitCrud/Form/entity_ajax.html.twig`
form theme, added automatically before the form themes of the application. To customize it, define this block in a form
theme of your application (`twig.form_themes` option): it has priority over the one of the bundle.
