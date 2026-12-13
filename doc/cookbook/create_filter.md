# Creating a search filter

> **_ALTERNATIVES:_**
>   
> * [Using an existing filter](../references/filters.md)
> * [Advanced customization of the Searcher class](../cookbook/advanced-searcher.md)


A filter must be a class that extends `AbstractFilter` or implements `FilterInterface`:
* The `buildForm` method adds the filter to the search form (use `$builder->addField()`).
* The `updateQueryBuilder` method modifies the QueryBuilder according to the value entered in the filter.
  For the names of the query parameters, use `$this->getParameterName('my_prefix_', $property)` (filter that extends
  `AbstractFilter`): the characters not allowed in a parameter name (example: `.` of a property path) are replaced, and
  two properties always give two names. If your filter uses several parameters, none of its prefixes must begin another
  one (example: `my_prefix_min_` and `my_prefix_max_`, but not `my_prefix_` and `my_prefix_min_`: the `min_price`
  property with the first prefix and the `price` property with the second one would give the same name).
* The `configureOptions` method defines the possible options.
* The `supportsQueryBuilder` method indicates the QueryBuilders accepted by the filter. Example:

```php
public function supportsQueryBuilder(object $queryBuilder): bool
{
    return $queryBuilder instanceof \Doctrine\ORM\QueryBuilder;
}
```

> **_NOTE:_** It is recommended to look at the source code of the existing filters.

Example of annotations for PHPStan (declare only your options, those of the bundle and of the parent filter are added automatically):

```php
/**
 * Filter without option
 *
 * @extends AbstractFilter<\Doctrine\ORM\QueryBuilder>
 */
class MyFilter extends AbstractFilter

/**
 * Filter with an option
 *
 * @extends AbstractFilter<
 *     \Doctrine\ORM\QueryBuilder,
 *     array{my_option?: bool},
 *     array{my_option: bool, ...<string, mixed>}
 * >
 */
class MyFilterWithOption extends AbstractFilter

/**
 * Filter of the bundle, with one more option
 *
 * @extends ChoiceFilter<
 *     array{my_option?: bool},
 *     array{my_option: bool, ...<string, mixed>}
 * >
 */
class MyChoiceFilter extends ChoiceFilter
```


The class must be declared as a service with the `ecommit_crud.filter` [tag](https://symfony.com/doc/current/service_container/tags.html).

> **_NOTE:_** With the [autoconfigure](https://symfony.com/doc/current/service_container.html#services-autoconfigure)
> option of Symfony, the tag is automatically added to the services.
