# Installation

> **_NOTE:_** To use only the JavaScript library, without the bundle, see [JavaScript library](references/javascript.md).

Requirements:
* Working Symfony project
* Doctrine ORM. The user does not have to be a Doctrine entity, except to save their
  [display settings](crud.md#creating-the-controller) in the database
* [AssetMapper](https://symfony.com/doc/current/frontend/asset_mapper.html), [Webpack Encore](https://symfony.com/doc/current/frontend/encore/index.html)
  or [Symfony Reprise](https://github.com/symfony/reprise) (Vite or Rsbuild)
* With Webpack Encore, for compatibility with as many web browsers as possible, it is recommended:
  * To configure Webpack Encore to enable Babel and core-js
  * To use a [polyfill for Fetch](https://github.com/github/fetch)
* A theme, with its CSS framework loaded by your tool (AssetMapper, Webpack Encore or Symfony Reprise), among:
    * Bootstrap 5
    * Your custom theme (create a Twig theme that extends `@EcommitCrud/Theme/base.html.twig`)
* An icon theme, with its icon library loaded by your tool (AssetMapper, Webpack Encore or Symfony Reprise), among:
    * Fontawesome 4
    * Fontawesome 5 Solid
    * Fontawesome 6 Solid
    * Fontawesome 7 Solid
    * Your custom theme (create a Twig theme that extends `@EcommitCrud/IconTheme/base.html.twig`)

Install the bundle with Composer: at the root of your Symfony project, run the following command:

```bash
$ composer require ecommit/crud-bundle:3.*@dev
```

Enable the bundle in the `config/bundles.php` configuration file of your project:

```php
return [
    //...
    Ecommit\CrudBundle\EcommitCrudBundle::class => ['all' => true],
    //...
];
```

Add the `config/packages/ecommit_crud.yaml` configuration file to your project:

```yaml
ecommit_crud:
    #Theme
    #Available themes:
    #@EcommitCrud/Theme/base.html.twig
    #@EcommitCrud/Theme/bootstrap5.html.twig (bootstrap5 required)
    #Or create your own theme (must extend one of the previous themes)
    theme: '@EcommitCrud/Theme/bootstrap5.html.twig'

    #Theme for the icons
    #Available themes:
    #@EcommitCrud/IconTheme/base.html.twig
    #@EcommitCrud/IconTheme/fontawesome4.html.twig (fontawesome4 required)
    #@EcommitCrud/IconTheme/fontawesome5_solid.html.twig (fontawesome5 Solid required)
    #@EcommitCrud/IconTheme/fontawesome6_solid.html.twig (fontawesome6 Solid required)
    #@EcommitCrud/IconTheme/fontawesome7_solid.html.twig (fontawesome7 Solid required)
    #Or create your own theme (must extend one of the previous themes)
    icon_theme: '@EcommitCrud/IconTheme/fontawesome6_solid.html.twig'
```

In your main JavaScript entry, add the following statements:

```js
//Example in assets/app.js
import '@e-commit/crud-bundle/js/crud.js';
import * as modalManager from '@e-commit/crud-bundle/js/modal/modal-manager.js';
//Choice of the modal engine (example with Bootstrap5)
//Bootstrap5 required (and loaded by your tool: AssetMapper, Webpack Encore or Symfony Reprise)
import * as modalEngine from '@e-commit/crud-bundle/js/modal/engine/bootstrap5.js';
modalManager.defineEngine(modalEngine);
```

Bootstrap is optional. To do without it, replace both:
* The theme (`theme` option above): use `@EcommitCrud/Theme/base.html.twig` (without CSS framework or modal window), or your
  custom theme
* The modal engine: [create your own engine](references/modal.md#creating-an-engine), or do not define any engine if you do not
  use modal windows

See also the [list of the JavaScript modules](references/javascript.md#modules) and the
[modal engines](references/modal.md#modal-engine).

With **AssetMapper**, the bundle declares its JavaScript files itself. Add to the `importmap.php` file of your
project each file of the bundle imported by your code:

```php
return [
    //...
    '@e-commit/crud-bundle/js/crud.js' => [
        'path' => '@e-commit/crud-bundle/js/crud.js',
    ],
    '@e-commit/crud-bundle/js/modal/modal-manager.js' => [
        'path' => '@e-commit/crud-bundle/js/modal/modal-manager.js',
    ],
    '@e-commit/crud-bundle/js/modal/engine/bootstrap5.js' => [
        'path' => '@e-commit/crud-bundle/js/modal/engine/bootstrap5.js',
    ],
    //If your code imports other files of the bundle (e.g. @e-commit/crud-bundle/js/ajax.js), add them too
];
```

> **_NOTE:_** Add these lines manually. `importmap:require` (without the `--path` option) would search the files on npm instead of
> using those of the bundle.

The Bootstrap5 modal engine imports `bootstrap`: it must also be in `importmap.php`
(`php bin/console importmap:require bootstrap`).

With **Webpack Encore** or **Symfony Reprise**, install the npm package of the bundle, then rebuild your assets. Keep `file:`, so
that the JavaScript files always have the same version as the bundle:

```bash
npm install --save-dev @e-commit/crud-bundle@file:vendor/ecommit/crud-bundle/assets

#Webpack Encore
npm run dev
#Or Symfony Reprise with Vite
npx vite build
```

Update the schema of your database (the bundle needs the `user_crud_settings` table):

```bash
php bin/console doctrine:schema:update --force

#Or if you use Doctrine Migrations:
#php bin/console doctrine:migrations:diff
#php bin/console doctrine:migrations:migrate
```
