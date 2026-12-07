# EntityAjaxType

**Classe / Service** : `Ecommit\CrudBundle\Form\Type\EntityAjaxType`

Type de formulaire qui permet de sélectionner une entité Doctrine dans une liste déroulante dont les résultats sont
fournis en Ajax (idéal pour les longues listes déroulantes).

Peut être par exemple utilisé avec [Select2](https://select2.org/)


## Options

| Option | Description | Requis  | Valeur par défaut |
| ------ | ----------- | --------| ----------------- |
| class | Classe de l'entité Doctrine | Oui | |
| route_name | Route Symfony pour la requête Ajax | Oui | |
| multiple | Choix multiple nou non | Non | Non |
| em | Entity Manager Doctrine à utiliser | Non | Entity Manager par défaut en fonction de l'option `class` |
| query_builder | Query Builder (ou fonction anonyme qui reçoit le repository et retourne un Query Builder) qui détermine les entités **acceptées à la soumission**. Voir [Sécurité](#sécurité--restreindre-les-entités-acceptées) | Non | Toutes les entités de `class` |
| choice_label | Rendu des labels | Non | |
| route_parameters | Paramètres de la route Symfony pour la requête Ajax | Non | [ ] |
| max_elements | Nombre d'éléments maxi pouvant être sélectionnés | Non | 10000 |


## Sécurité : restreindre les entités acceptées

Les entités sont définies à deux endroits indépendants :

* La route Ajax (`route_name`) détermine les entités **proposées** à l'utilisateur
* L'option `query_builder` détermine les entités **acceptées** à la soumission du formulaire

> **_SÉCURITÉ:_** Si la route Ajax restreint les entités (par exemple à celles de l'utilisateur connecté), l'option
> `query_builder` doit appliquer **les mêmes restrictions**. Sinon, un utilisateur peut soumettre manuellement l'identifiant
> d'une entité qui ne lui est pas proposée : elle sera acceptée et son label pourra être affiché.

Pour ne pas oublier une restriction, il est conseillé de la définir une seule fois, dans le repository :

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

Dans le formulaire :

```php
$builder->add('client', EntityAjaxType::class, [
    'class' => Client::class,
    'route_name' => 'client_autocomplete',
    'choice_label' => 'name',
    'query_builder' => static fn (ClientRepository $repository) => $repository->createAllowedQueryBuilder($user),
]);
```

Dans l'action de la route Ajax :

```php
$clients = $clientRepository->createAllowedQueryBuilder($user)
    //Le terme recherché est à filtrer uniquement ici
    ->andWhere('c.name LIKE :term')
    ->setParameter('term', '%'.$term.'%')
    ->setMaxResults(20)
    ->getQuery()
    ->getResult();
```
