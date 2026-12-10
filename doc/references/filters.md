# Filtres

> **_A VOIR AUSSI :_**
> 
> * [Personnalisation avancée de la classe Searcher](../cookbook/advanced-searcher.md)
> * [Création d'un filtre de recherche](../cookbook/create_filter.md)

## Options générales pour tous les filtres

| Option | Description | Requis  | Valeur par défaut |
| ------ | ----------- | --------| ----------------- |
| column_id | ID de la colonne du CRUD associée | Non | Nom du filtre |
| autovalidate | Si `true`, active la validation automatique (en fonction du filtre utilisé) | Non | [Valeur de autovalidate du formulaire](searcher.md) |
| validation_groups | Groupe de validation | Non | [Valeur de validation_groups du formulaire](searcher.md) |
| required | Si `true`, filtre obligatoire | Non | Non |
| type_options | Options du champs du formulaire Symfony généré. Les contraintes (`constraints`) s'ajoutent à celles du filtre | Non | [ ] |
| search_alias | Alias Doctrine à utiliser pour la recherche | Non | Valeur définie dans la déclaration de la colonne du CRUD associée |
| label | Label | Non | Valeur définie dans la déclaration de la colonne du CRUD associée |
| update_query_builder | Si non nul, surchage la méthode `updateQueryBuilder` du filtre | Non | Null |

> **_SÉCURITÉ:_** L'option `search_alias` est injectée telle quelle (sans échappement) dans la requête DQL/SQL
> générée par les filtres. Elle doit donc être une valeur écrite en dur dans le code et ne jamais être construite
> à partir de données provenant de l'utilisateur, sous peine d'injection SQL.

> **_SÉCURITÉ:_** Si `autovalidate` est désactivée, les valeurs envoyées par l'utilisateur sont enregistrées en session sans
> limite de taille. Ajouter vos propres contraintes de validation (exemple : `Length`) dans la classe Searcher.

> **_REMARQUE:_** Si les groupes de validation sont définis par une fonction ou par une `GroupSequence`, leur ajouter le groupe
> `Default`. Sinon, les contraintes des filtres (exemple : `max_length`) peuvent ne pas être vérifiées.


## BooleanFilter

**Description** : Case à cocher pour filtrer un booléen.

**Classe** : `Ecommit\CrudBundle\Form\Filter\BooleanFilter`

**Options** :

| Option | Description | Requis  | Valeur par défaut |
| ------ | ----------- | --------| ----------------- |
| value_true | Valeur du booléen (pour la recherche) dans sa valeur "vrai" | Non | 1 |
| value_false | Valeur du booléen (pour la recherche) dans sa valeur "faux" | Non | 0 |
| not_null_is_true | Si `true`, toute valeur non nulle (pour la recherche) est considérée comme "vrai" | Non | false |
| null_is_false | Si `true`, toute valeur nulle (pour la recherche) est considérée comme "faux" | Non | true |

Voir aussi les [options générales](#options-générales-pour-tous-les-filtres) 


## ChoiceFilter

**Description** : Choix de valeur(s) parmi une liste

**Classe** : `Ecommit\CrudBundle\Form\Filter\ChoiceFilter`

**Options** :

| Option | Description | Requis  | Valeur par défaut |
| ------ | ----------- | --------| ----------------- |
| multiple | Si `true`, autorise le choix multiple | Non | false |
| min_elements | Si défini et option multiple à `true`, nombre mini d'éléments à sélectionner | Non | null |
| max_elements | Nombre maxi d'éléments sélectionnables | Non | 1000 |
| choices | Valeurs à proposer. Un enum backed (exemple : `MyEnum::cases()`) est accepté : sa valeur est utilisée pour filtrer. Un enum pur est refusé (exception) | Non | [ ] |
| type | "Type" de formulaire Symfony à utiliser | Non | Symfony\Component\Form\Extension\Core\Type\ChoiceType |

Voir aussi les [options générales](#options-générales-pour-tous-les-filtres) 


## DateFilter

**Description** : Filtre d'une date 

**Classe** : `Ecommit\CrudBundle\Form\Filter\DateFilter`

**Options** :

| Option | Description | Requis  | Valeur par défaut |
| ------ | ----------- | --------| ----------------- |
| comparator | Signe de comparaison à utiliser pour filtrer la date : valeur de l'enum `Ecommit\CrudBundle\Form\Filter\Comparator` | Oui | |
| with_time | Si `true`, gère aussi l'heure | Non | false|

Voir aussi les [options générales](#options-générales-pour-tous-les-filtres)


## EntityFilter

**Description** : Filtre une entité Doctrine

**Classe** : `Ecommit\CrudBundle\Form\Filter\EntityFilter`

**Options** :

| Option | Description | Requis  | Valeur par défaut |
| ------ | ----------- | --------| ----------------- |
| multiple | Si `true`, autorise le choix multiple | Non | false |
| min_elements | Si défini et option multiple à `true`, nombre mini d'éléments à sélectionner | Non | null |
| max_elements | Nombre maxi d'éléments sélectionnables | Non | 1000 |
| class | Classe de l'entité Doctrine | Oui | |


Voir aussi les [options générales](#options-générales-pour-tous-les-filtres)


## EntityAjaxFilter

**Description** : Filtre une entité Doctrine en utilisant [`Ecommit\CrudBundle\Form\Type\EntityAjaxType`](entity_ajax_type.md)

**Classe** : `Ecommit\CrudBundle\Form\Filter\EntityAjaxFilter`

**Options** :

| Option | Description | Requis  | Valeur par défaut |
| ------ | ----------- | --------| ----------------- |
| multiple | Si `true`, autorise le choix multiple | Non | false |
| min_elements | Si défini et option multiple à `true`, nombre mini d'éléments à sélectionner | Non | null |
| max_elements | Nombre maxi d'éléments sélectionnables | Non | 1000 |
| class | Classe de l'entité Doctrine | Oui | |
| route_name | Route à utiliser pour la recherche Ajax | Oui | |
| route_parameters | Paramètres à utiliser pour la recherche Ajax | Non | [ ] |

Voir aussi les [options générales](#options-générales-pour-tous-les-filtres) 

Voir la [documentation](entity_ajax_type.md) de `Ecommit\CrudBundle\Form\Type\EntityAjaxType`

> **_SÉCURITÉ:_** Si la route Ajax restreint les entités proposées, les mêmes restrictions doivent être appliquées aux
> entités acceptées à la soumission, avec l'option `query_builder` de `EntityAjaxType`
> ([explications](entity_ajax_type.md#sécurité--restreindre-les-entités-acceptées)). Cette option se passe dans `type_options` :

```php
$builder->addFilter('client', Filter\EntityAjaxFilter::class, [
    'class' => Client::class,
    'route_name' => 'client_autocomplete',
    'type_options' => [
        'choice_label' => 'name',
        'query_builder' => static fn (ClientRepository $repository) => $repository->createAllowedQueryBuilder($options['user']),
    ],
]);
```

`$options['user']` est ici une [option du formulaire de recherche](../cookbook/advanced-searcher.md#définir-les-options-du-formulaire-de-recherche).


## IntegerFilter

**Description** : Filtre un entier

**Classe** : `Ecommit\CrudBundle\Form\Filter\IntegerFilter`

**Options** :

| Option | Description | Requis  | Valeur par défaut |
| ------ | ----------- | --------| ----------------- |
| comparator | Signe de comparaison à utiliser pour filtrer la valeur : valeur de l'enum `Ecommit\CrudBundle\Form\Filter\Comparator` | Oui | |

Voir aussi les [options générales](#options-générales-pour-tous-les-filtres)

> **_REMARQUE:_** Avec PostgreSQL, une valeur hors des limites de la colonne (exemple : `3000000000` pour une colonne `integer`)
> provoque une erreur SQL, à chaque affichage de la liste jusqu'à la réinitialisation de la recherche. Ajouter une contrainte
> `Range` dans `type_options` ([exemple](../crud.md)).


## NotNullFilter

**Description** : Case à cocher (ou liste Oui / Non) pour filtrer toute valeur non nulle

**Classe** : `Ecommit\CrudBundle\Form\Filter\NotNullFilter`

**Options** :

| Option | Description | Requis  | Valeur par défaut |
| ------ | ----------- | --------| ----------------- |
| yes_no | Si `true`, la case à cocher est remplacée par une liste Oui (valeurs non nulles) / Non (valeurs nulles) | Non | false |

Voir aussi les [options générales](#options-générales-pour-tous-les-filtres)


## NullFilter

**Description** : Case à cocher (ou liste Oui / Non) pour filtrer toute valeur nulle

**Classe** : `Ecommit\CrudBundle\Form\Filter\NullFilter`

**Options** :

| Option | Description | Requis  | Valeur par défaut |
| ------ | ----------- | --------| ----------------- |
| yes_no | Si `true`, la case à cocher est remplacée par une liste Oui (valeurs nulles) / Non (valeurs non nulles) | Non | false |

Voir aussi les [options générales](#options-générales-pour-tous-les-filtres)


## NumberFilter

**Description** : Filtre une valeur numérique

**Classe** : `Ecommit\CrudBundle\Form\Filter\NumberFilter`

**Options** :

| Option | Description | Requis  | Valeur par défaut |
| ------ | ----------- | --------| ----------------- |
| comparator | Signe de comparaison à utiliser pour filtrer la valeur : valeur de l'enum `Ecommit\CrudBundle\Form\Filter\Comparator` | Oui | |

Voir aussi les [options générales](#options-générales-pour-tous-les-filtres)

> **_REMARQUE:_** Pour une colonne de type entier, utiliser [IntegerFilter](#integerfilter). Avec PostgreSQL, une valeur décimale
> provoquerait une erreur SQL.



## TextFilter

**Description** : Filtre un texte

**Classe** : `Ecommit\CrudBundle\Form\Filter\TextFilter`

**Options** :

| Option | Description | Requis  | Valeur par défaut |
| ------ | ----------- | --------| ----------------- |
| starts_with | Si `true`, utilise le filtre par "qui commence par" | Non | false |
| ends_with | Si `true`, utilise le filtre par "qui se termine par" | Non | false |
| min_length | Si définie, longueur minimale de la longueur du terme recherché | Non | null |
| max_length | Si définie, longueur maximale de la longueur du terme recherché. Si l'option `autovalidate` est désactivée, un terme plus long est ignoré (aucun filtre appliqué) | Non | 255 |
| type | "Type" de formulaire Symfony à utiliser | Non | Symfony\Component\Form\Extension\Core\Type\TextType |

Les caractères spéciaux du terme recherché (`%`, `_`) sont échappés : ils sont recherchés tels quels et ne sont pas
interprétés comme des jokers par `LIKE`.

**Limite avec un QueryBuilder DBAL** (`Doctrine\DBAL\Query\QueryBuilder`) : le QueryBuilder DBAL ne donnant pas accès à
la connexion, les jokers propres à une base de données ne peuvent pas être échappés. Avec SQL Server, le caractère `[`
reste donc interprété comme un joker (ex : `[a-z]`). Cette limite ne s'applique pas au QueryBuilder ORM
(`Doctrine\ORM\QueryBuilder`).


Voir aussi les [options générales](#options-générales-pour-tous-les-filtres)
