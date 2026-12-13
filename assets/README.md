<div align="center">

<picture>
  <source media="(prefers-color-scheme: dark)" srcset="https://raw.githubusercontent.com/e-commit/EcommitCrudBundle/master/.github/images/logo-dark.png">
  <img src="https://raw.githubusercontent.com/e-commit/EcommitCrudBundle/master/.github/images/logo-light.png" alt="EcommitCrudBundle" width="553" height="180">
</picture>

![Tests](https://github.com/e-commit/EcommitCrudBundle/workflows/Tests/badge.svg)
[![neostandard javascript style](https://img.shields.io/badge/code_style-neostandard-brightgreen?style=flat)](https://github.com/neostandard/neostandard)

</div>

The JavaScript library of [EcommitCrudBundle](https://github.com/e-commit/EcommitCrudBundle/tree/master), a Symfony bundle:
Ajax requests, links and forms, DOM updates, modal windows and callbacks, driven by JavaScript or by `data-*`
attributes.

It powers the CRUD lists of the bundle. Its Ajax functions, modal windows and callbacks can also be used on their own.

## Features

* **Ajax requests** based on `fetch`, with promises, callbacks and events
* **Ajax links, buttons and forms**: add a `data-ec-crud-toggle` attribute, and pass the options as
  `data-ec-crud-ajax-*` attributes
* **DOM updates** with the response: update, prepend, append, or insert before or after an element
* **Modal windows**, with or without content loaded with Ajax, and a Bootstrap 5 engine
* **Callbacks** with priorities, passed as functions or registered by name
* **Same origin by default**: requests to another origin are refused, unless explicitly allowed

## Installation

To use the library with the Symfony bundle, follow the
[installation guide of the bundle](https://github.com/e-commit/EcommitCrudBundle/blob/master/doc/install.md).

To use it on its own:

> **The package is not published on npm yet:** the following command does not work before its publication.

```bash
npm install @e-commit/crud-bundle

# Only for the Bootstrap 5 modal engine (Bootstrap 5.0.2 or later)
npm install bootstrap
```

```js
// Ajax requests, links, buttons and forms
import '@e-commit/crud-bundle/js/ajax.js'

// Modal windows (optional)
import * as modalManager from '@e-commit/crud-bundle/js/modal/modal-manager.js'
import * as modalEngine from '@e-commit/crud-bundle/js/modal/engine/bootstrap5.js'
modalManager.defineEngine(modalEngine)
```

Bootstrap is optional: you can also
[create your own modal engine](https://github.com/e-commit/EcommitCrudBundle/blob/master/doc/references/modal.md#creating-an-engine).

```html
<a href="/my-page" data-ec-crud-toggle="ajax-link" data-ec-crud-ajax-method="GET" data-ec-crud-ajax-update="#my_div">Go !</a>
<div id="my_div"></div>
```

See the [list of the modules and the supported browsers](https://github.com/e-commit/EcommitCrudBundle/blob/master/doc/references/javascript.md#modules).

## Documentation

* [JavaScript library](https://github.com/e-commit/EcommitCrudBundle/blob/master/doc/references/javascript.md)
* [Ajax functions](https://github.com/e-commit/EcommitCrudBundle/blob/master/doc/references/ajax.md)
* [Modal window manager](https://github.com/e-commit/EcommitCrudBundle/blob/master/doc/references/modal.md)
* [JavaScript callbacks](https://github.com/e-commit/EcommitCrudBundle/blob/master/doc/references/js-callbacks.md)

## Security

Never allow `data-*` attributes (at least `data-ec-crud-*`) in HTML that comes from a user: read the
[security notes](https://github.com/e-commit/EcommitCrudBundle/blob/master/doc/references/ajax.md#security).

If you think that you have found a security issue, do **NOT** use the bug tracker. Instead, please email
contact@e-commit.fr with information about the issue.

## License

This library is available under the MIT license. See the complete license in the
[LICENSE](https://github.com/e-commit/EcommitCrudBundle/blob/master/LICENSE) file.
