# Installation

Prérequis :
* Projet Symfony fonctionnel
* Entité utilisateur avec Doctrine
* [AssetMapper](https://symfony.com/doc/current/frontend/asset_mapper.html), [Webpack Encore](https://symfony.com/doc/current/frontend/encore/index.html)
  ou [Symfony Reprise](https://github.com/symfony/reprise) (Vite ou Rsbuild)
* Avec Webpack Encore, pour une compatibilité avec un maximum de navigateurs Internet, il est conseillé :
  * De configurer Webpack Encore pour activer Babel et core-js
  * D'utiliser un [polyfill pour Fetch](https://github.com/github/fetch)
* Un gestionnaire de thème chargé par votre outil (AssetMapper, Webpack Encore ou Symfony Reprise) parmi :
    * Bootstrap 5
    * Votre thème personnalisé (créer un thème Twig qui hérite `@EcommitCrud/Theme/base.html.twig`)
* Un gestionnaire d'icones chargé par votre outil (AssetMapper, Webpack Encore ou Symfony Reprise) parmi :
    * Fontawesome 4
    * Fontawesome 5 Solid
    * Fontawesome 6 Solid
    * Votre thème personnalisé (créer un thème Twig qui hérite `@EcommitCrud/IconTheme/base.html.twig`)

Installez le bundle avec Composer : A la racine de votre projet Symfony, éxécutez la commande suivante :

```bash
$ composer require ecommit/crud-bundle:3.*@dev
```

Activez le bundle dans le fichier de configuration `config/bundles.php` de votre projet :

```php
return [
    //...
    Ecommit\CrudBundle\EcommitCrudBundle::class => ['all' => true],
    //...
];
```

Ajoutez à votre projet le fichier de configuration `config/packages/ecommit_crud.yaml` :

```yaml
ecommit_crud:
    #Theme
    #Themes disponibles :
    #@EcommitCrud/Theme/base.html.twig
    #@EcommitCrud/Theme/bootstrap5.html.twig (boostrap5 requis)
    #Ou faire son propre terme (doit hériter de l'un des thèmes précédents)
    theme: '@EcommitCrud/Theme/bootstrap5.html.twig'

    #Theme pour les icones
    #Themes disponibles :
    #@EcommitCrud/IconTheme/base.html.twig
    #@EcommitCrud/IconTheme/fontawesome4.html.twig (fontawesome4 requis)
    #@EcommitCrud/IconTheme/fontawesome5_solid.html.twig (fontawesome5 Solid requis)
    #@EcommitCrud/IconTheme/fontawesome6_solid.html.twig (fontawesome5 Solid requis)
    #Ou faire son propre terme (doit hériter de l'un des thèmes précédents)
    icon_theme: '@EcommitCrud/IconTheme/fontawesome6_solid.html.twig'
```

Dans votre entrée JavaScript principale, rajoutez les instructions suivantes :

```js
//Exemple dans assets/app.js
import '@ecommit/crud-bundle/js/crud.js';
import * as modalManager from '@ecommit/crud-bundle/js/modal/modal-manager.js';
//Choix du moteur de modal (exemple avec Boostrap5)
//Bootstrap5 requis (et chargé par votre outil : AssetMapper, Webpack Encore ou Symfony Reprise)
import * as modalEngine from '@ecommit/crud-bundle/js/modal/engine/bootstrap5.js';
modalManager.defineEngine(modalEngine);
```

Avec **AssetMapper**, le bundle déclare lui-même ses fichiers JavaScript. Ajoutez dans le fichier `importmap.php` de votre
projet chaque fichier du bundle importé par votre code :

```php
return [
    //...
    '@ecommit/crud-bundle/js/crud.js' => [
        'path' => '@ecommit/crud-bundle/js/crud.js',
    ],
    '@ecommit/crud-bundle/js/modal/modal-manager.js' => [
        'path' => '@ecommit/crud-bundle/js/modal/modal-manager.js',
    ],
    '@ecommit/crud-bundle/js/modal/engine/bootstrap5.js' => [
        'path' => '@ecommit/crud-bundle/js/modal/engine/bootstrap5.js',
    ],
    //Si votre code importe d'autres fichiers du bundle (ex : @ecommit/crud-bundle/js/ajax.js), ajoutez-les également
];
```

Le moteur de modal Bootstrap5 importe `bootstrap` : il doit aussi être dans `importmap.php`
(`php bin/console importmap:require bootstrap`).

Avec **Webpack Encore** ou **Symfony Reprise**, installez le paquet npm du bundle, puis recompilez vos assets :

```bash
npm install --save-dev @ecommit/crud-bundle@file:vendor/ecommit/crud-bundle/assets

#Webpack Encore
npm run dev
#Ou Symfony Reprise avec Vite
npx vite build
```

Mettez à jour vos entités Doctrine :

```bash
php bin/console doctrine:schema:update --force

#Ou si vous utilisez Doctrine Migrations:
#php bin/console doctrine:migrations:diff
#php bin/console doctrine:migrations:migrate
```
