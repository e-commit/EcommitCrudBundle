# Création d'un filtre de recherche

> **_ALTERNATIVES :_**
>   
> * [Utilisation d'un filtre existant](../references/filters.md)
> * [Personnalisation avancée de la classe Searcher](../cookbook/advanced-searcher.md)


Un filtre doit être une classe qui hérite de `AbstractFilter` ou implémente `FilterInterface` :
* La méthode `buildForm` ajoute le filtre dans le fromulaire de recherche (utiliser `$builder->addField()`).
* La méthode `updateQueryBuilder` modifie le QueryBuilder en fonction de la valeur saisie dans le filtre.
* La méthode `configureOptions` définie les éventuelles options.
* La méthode `supportsQueryBuilder` indique les QueryBuilder acceptés par le filtre. Exemple :

```php
public function supportsQueryBuilder(object $queryBuilder): bool
{
    return $queryBuilder instanceof \Doctrine\ORM\QueryBuilder;
}
```

> **_REMARQUE :_** Il est conseillé de regarder le code source des filtres existants.

Exemple d'annotations pour PHPStan (déclarer seulement vos options, celles du bundle et du filtre parent sont ajoutées automatiquement) :

```php
/**
 * Filtre sans option
 *
 * @extends AbstractFilter<\Doctrine\ORM\QueryBuilder>
 */
class MyFilter extends AbstractFilter

/**
 * Filtre avec une option
 *
 * @extends AbstractFilter<
 *     \Doctrine\ORM\QueryBuilder,
 *     array{my_option?: bool},
 *     array{my_option: bool, ...<string, mixed>}
 * >
 */
class MyFilterWithOption extends AbstractFilter

/**
 * Filtre du bundle, avec une option en plus
 *
 * @extends ChoiceFilter<
 *     array{my_option?: bool},
 *     array{my_option: bool, ...<string, mixed>}
 * >
 */
class MyChoiceFilter extends ChoiceFilter
```


La classe doit être déclarée comme service ayant le [tag](https://symfony.com/doc/current/service_container/tags.html) `ecommit_crud.filter`.

> **_REMARQUE :_** Avec l'option [autoconfigure](https://symfony.com/doc/current/service_container.html#services-autoconfigure)
> de Symfony, le tag est automatiquement ajouté aux services.
