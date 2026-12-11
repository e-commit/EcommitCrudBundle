# Modal window manager

> **_SECURITY:_** Never allow `data-*` attributes (at least `data-ec-crud-*`) in HTML coming from a
> user. [Learn more](ajax.md#security)

## Defining the modal

Before using a modal window, you must manually add its HTML source code.

Example with Bootstrap:

```html
<div id="main_modal" class="modal fade" tabindex="-1" role="dialog">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
        </div>
    </div>
</div>
```

## Opening a modal window

### Manual opening

```js
import * as modalManager from '@ecommit/crud-bundle/js/modal/modal-manager.js';

modalManager.openModal({
    //Options
    element: '#main_modal'
});
```

Available options:

| Option | Description | Required  | Default value |
| ------ | ----------- | --------| ----------------- |
| element | Modal (DOM element) | Yes |  |
| onOpen | [Callback(s)](js-callbacks.md#defining-callbacks) run before the opening of the modal | No | |
| onClose | [Callback(s)](js-callbacks.md#defining-callbacks) run before the closing of the modal | No | |


### Automatic opening

Opening of the modal window when clicking on a DOM element. 
The DOM element must have the `data-ec-crud-toggle="modal"` HTML attribute.

All the options of the `openModal` function can be used by passing them through the `data-` attributes. To do so:
* Prefix each option with `data-ec-crud-modal-`
* The original options (in JavaScript) of `openModal` are in camelCase. To write them as HTML attributes, replace each new capitalized word with a hyphen.
  Example: The equivalent of the `onOpen` option is `data-ec-crud-modal-on-open` as an HTML attribute.

Example:

```html
<a href="#" data-ec-crud-toggle="modal" data-ec-crud-modal-element="#main_modal">Go !</a>
```

## Opening a modal window with Ajax

### Manual opening

```js
import * as modalManager from '@ecommit/crud-bundle/js/modal/modal-manager.js';

modalManager.openRemoteModal({
    //Options
    url: '/goodRequest',
    element: '#main_modal',
    elementContent: '#main_modal .modal-content'
});
```

Available options:

| Option | Description | Required  | Default value |
| ------ | ----------- | --------| ----------------- |
| url | Url of the Ajax action | Yes |  |
| element | Modal (DOM element) | Yes |  |
| elementContent | DOM element to update | Yes | |
| onOpen | [Callback(s)](js-callbacks.md#defining-callbacks) run before the opening of the modal | No | |
| onClose | [Callback(s)](js-callbacks.md#defining-callbacks) run before the closing of the modal | No | |
| method | HTTP method | No | POST |
| ajaxOptions | Ajax options (see [sendRequest](ajax.md#sendrequest)) | No | { } |


### Automatic opening

Opening of the modal window when clicking on a button or a link.
The button or the link must have the `data-ec-crud-toggle="remote-modal"` HTML attribute.

All the options of the `openRemoteModal` function can be used by passing them through the `data-` attributes. To do so:
* Prefix each option with `data-ec-crud-modal-`
* The original options (in JavaScript) of `openRemoteModal` are in camelCase. To write them as HTML attributes, replace each new capitalized word with a hyphen.
  Example: The equivalent of the `onOpen` option is `data-ec-crud-modal-on-open` as an HTML attribute.

Example with a button:

```html
<button data-ec-crud-toggle="remote-modal" data-ec-crud-modal-element="#main_modal" data-ec-crud-modal-element-content="#main_modal .modal-content" data-ec-crud-modal-url="/goodRequest">Go !</button>
```

Example with a link:

```html
<a href="/goodRequest" data-ec-crud-toggle="remote-modal" data-ec-crud-modal-element="#main_modal" data-ec-crud-modal-element-content="#main_modal .modal-content">Go !</a>
```

With a link, the URL used for the Ajax request is:
* The value of the `data-ec-crud-modal-url` attribute (if present)
* Or the value of `href`


## Closing a modal window

```js
import * as modalManager from '@ecommit/crud-bundle/js/modal/modal-manager.js';

modalManager.closeModal('#main_modal');
```
