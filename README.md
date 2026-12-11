<div align="center">

<picture>
  <source media="(prefers-color-scheme: dark)" srcset=".github/images/logo-dark.png">
  <img src=".github/images/logo-light.png" alt="EcommitCrudBundle" width="553" height="180">
</picture>

![Tests](https://github.com/e-commit/EcommitCrudBundle/workflows/Tests/badge.svg)
[![neostandard javascript style](https://img.shields.io/badge/code_style-neostandard-brightgreen?style=flat)](https://github.com/neostandard/neostandard)

</div>

EcommitCrudBundle is a Symfony bundle for building paginated, sortable and searchable lists, updated with Ajax, from a
Doctrine query or an HTTP API.

## Features

* **Lists** built from a Doctrine ORM or DBAL QueryBuilder, or from an HTTP API, with pagination and sorting
* **Search form** built from ready-to-use filters (text, number, date, choice, entity, boolean…), or from your own filters
* **Display settings** chosen by each user (displayed columns, results per page, sort), optionally saved in the database
* **Ajax**: the list and the search form are updated without reloading the page
* **[JavaScript library](assets/README.md)**: Ajax requests and links, Ajax forms, modal windows and callbacks, driven
  by JavaScript or by `data-*` attributes
* **EntityAjaxType**: form type to select Doctrine entities from a list loaded with Ajax
* **Twig functions** and themes: Bootstrap 5, and Font Awesome 4, 5, 6 or 7 icons
* Works with **AssetMapper**, **Webpack Encore** or **Symfony Reprise** (Vite or Rsbuild)

## Installation

See the [installation guide](doc/install.md).

## Documentation

### Getting started

* [Installation](doc/install.md)
* [Creating a CRUD](doc/crud.md)

### Reference

* [Search form options](doc/references/searcher.md)
* [Search form filters](doc/references/filters.md)
* [EntityAjaxType](doc/references/entity_ajax_type.md)
* [Twig functions](doc/references/twig.md)
* [JavaScript library](doc/references/javascript.md)
* [Ajax functions](doc/references/ajax.md)
* [Modal window manager](doc/references/modal.md)
* [JavaScript callbacks](doc/references/js-callbacks.md)

### Advanced features

* [Advanced customization of the Searcher class](doc/cookbook/advanced-searcher.md)
* [Creating a search filter](doc/cookbook/create_filter.md)
* [Adding data to the templates](doc/cookbook/data-template.md)
* [Displaying the results only if a search is submitted](doc/cookbook/display_results.md)
* [Customizing the div IDs](doc/cookbook/div_ids.md)
* [Creating the paginator manually](doc/cookbook/paginator.md)
* [Using a CRUD with an HTTP API](doc/cookbook/http.md)
* [Personalized default sort](doc/cookbook/sort.md)
* [Default configuration of the CRUD templates](doc/cookbook/template_configuration.md)
* [Virtual columns](doc/cookbook/virtual_columns.md)
* [Deleting the display settings of a user](doc/cookbook/persistent_settings.md)

## Upgrade

* [Upgrading to 3.0](doc/upgrade/3.0.md)

## Security

If you think that you have found a security issue, do **NOT** use the bug tracker. Instead, please email 
contact@e-commit.fr with information about the issue.

## License

This bundle is available under the MIT license. See the complete license in the
[LICENSE](LICENSE) file.
