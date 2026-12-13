# Modal window manager

> **_SECURITY:_** Never allow `data-*` attributes (at least `data-ec-crud-*`) in HTML coming from a
> user. [Learn more](ajax.md#security)

## Modal engine

The modal windows are displayed by an engine. Define it once, in your main JavaScript entry, before opening a modal window. With
the `bootstrap5` Twig theme, the display settings of the CRUDs also use it, except if the `modal` option of the
`crud_display_settings` Twig function is `false`:

```js
import * as modalManager from '@e-commit/crud-bundle/js/modal/modal-manager.js';
import * as modalEngine from '@e-commit/crud-bundle/js/modal/engine/bootstrap5.js';

modalManager.defineEngine(modalEngine);
```

Available engines:

| Engine | Description                                                                                                                    |
| ------ |--------------------------------------------------------------------------------------------------------------------------------|
| `js/modal/engine/bootstrap5.js` | Modal windows of Bootstrap 5. The `bootstrap` package (5.0.2 or later) must be installed. A call made while the modal is opening or closing is applied at the end of the animation, and only the callbacks of the last call of `openModal` are run. Not supported: jQuery handlers of the modal events (`$(modal).on('shown.bs.modal', ...)`) that open or close the modal, or stop the propagation (use `addEventListener()`) |
| `js/modal/engine/empty.js` | Displays nothing (example: automated tests). The `onOpen` callbacks are run immediately, the `onClose` callbacks are never run |

Without engine, opening or closing a modal window causes an error (`Engine not defined` in the console). The `getEngine`
function returns the defined engine.

### Creating an engine

An engine is a module (or an object) with the following functions:

| Function | Description |
| -------- | ----------- |
| `openModal(options)` | Opens the modal window `options.element`, runs the `options.onOpen` callbacks after the opening and the `options.onClose` callbacks on closing |
| `closeModal(element)` | Closes the modal window |

The element is passed as is: it can be a CSS selector or an HTML element. The callbacks must be run with
[runCallback](js-callbacks.md#calling-callbacks).

Example with the `<dialog>` HTML element:

```js
//Example in assets/dialog-engine.js
import runCallback from '@e-commit/crud-bundle/js/callback.js';

const getElement = (element) => (typeof element === 'string') ? document.querySelector(element) : element;

export function openModal(options) {
    const dialog = getElement(options.element);
    dialog.addEventListener('close', () => runCallback(options.onClose, dialog), {once: true});
    dialog.showModal();
    runCallback(options.onOpen, dialog);
}

export function closeModal(element) {
    getElement(element).close();
}
```

```js
//In your main JavaScript entry
import * as modalManager from '@e-commit/crud-bundle/js/modal/modal-manager.js';
import * as modalEngine from './dialog-engine.js';

modalManager.defineEngine(modalEngine);
```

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
import * as modalManager from '@e-commit/crud-bundle/js/modal/modal-manager.js';

modalManager.openModal({
    //Options
    element: '#main_modal'
});
```

Available options:

| Option | Description | Required  | Default value |
| ------ | ----------- | --------| ----------------- |
| element | Modal (CSS selector, HTML element or jQuery object) | Yes |  |
| onOpen | [Callback(s)](js-callbacks.md#defining-callbacks) run after the opening of the modal | No | |
| onClose | [Callback(s)](js-callbacks.md#defining-callbacks) run when the modal is closed. Bootstrap 5 engine: when the closing starts, once the listeners of the `hide.bs.modal` event have run (before `closeModal()` returns), and not if one of them cancels it (`event.preventDefault()`). Without animation (no `fade` class), the closing is immediate: also after the listeners of `hidden.bs.modal` | No | |


### Automatic opening

Opening of the modal window when clicking on a DOM element. 
The DOM element must have the `data-ec-crud-toggle="modal"` HTML attribute.

All the options of the `openModal` function can be used by passing them through the `data-` attributes. To do so:
* Prefix each option with `data-ec-crud-modal-`
* The original options (in JavaScript) of `openModal` are in camelCase. To write them as HTML attributes, convert them to kebab-case: replace each uppercase letter with a hyphen followed by the lowercase letter.
  Example: The equivalent of the `onOpen` option is `data-ec-crud-modal-on-open` as an HTML attribute.
* The values are converted. See [Values of the HTML attributes](ajax.md#values-of-the-html-attributes)

Example:

```html
<a href="#" data-ec-crud-toggle="modal" data-ec-crud-modal-element="#main_modal">Go !</a>
```

**Events:**

| Event | Object | Description |
| ----- | ------ | ----------- |
| ec-crud-modal-auto-before | [CustomEvent](https://developer.mozilla.org/en-US/docs/Web/API/CustomEvent) (cancelable) | Dispatched on the DOM element (bubbles up to `document`) when it is clicked, before the opening of the modal window. Can cancel the opening with `event.preventDefault()` |

## Opening a modal window with Ajax

### Manual opening

```js
import * as modalManager from '@e-commit/crud-bundle/js/modal/modal-manager.js';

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
| element | Modal (CSS selector, HTML element or jQuery object) | Yes |  |
| elementContent | Element to update (CSS selector, HTML element or jQuery object) | Yes | |
| onOpen | [Callback(s)](js-callbacks.md#defining-callbacks) run after the opening of the modal | No | |
| onClose | [Callback(s)](js-callbacks.md#defining-callbacks) run when the modal is closed. Bootstrap 5 engine: when the closing starts, once the listeners of the `hide.bs.modal` event have run (before `closeModal()` returns), and not if one of them cancels it (`event.preventDefault()`). Without animation (no `fade` class), the closing is immediate: also after the listeners of `hidden.bs.modal` | No | |
| method | HTTP method | No | POST |
| ajaxOptions | Ajax options (see [sendRequest](ajax.md#sendrequest)) | No | { } |

The function returns the promise of [sendRequest](ajax.md#sendrequest) (see *Promises*). If a required option is
missing, an error is displayed in the console and the promise resolves to a null value (request not sent).


### Automatic opening

Opening of the modal window when clicking on a button or a link.
The button or the link must have the `data-ec-crud-toggle="remote-modal"` HTML attribute.

All the options of the `openRemoteModal` function can be used by passing them through the `data-` attributes. To do so:
* Prefix each option with `data-ec-crud-modal-`
* The original options (in JavaScript) of `openRemoteModal` are in camelCase. To write them as HTML attributes, convert them to kebab-case: replace each uppercase letter with a hyphen followed by the lowercase letter.
  Example: The equivalent of the `onOpen` option is `data-ec-crud-modal-on-open` as an HTML attribute.
* The values are converted. See [Values of the HTML attributes](ajax.md#values-of-the-html-attributes)

Example with a button:

```html
<button data-ec-crud-toggle="remote-modal" data-ec-crud-modal-element="#main_modal" data-ec-crud-modal-element-content="#main_modal .modal-content" data-ec-crud-modal-url="/goodRequest">Go !</button>
```

Example with a link:

```html
<a href="/goodRequest" data-ec-crud-toggle="remote-modal" data-ec-crud-modal-element="#main_modal" data-ec-crud-modal-element-content="#main_modal .modal-content">Go !</a>
```

Example with Ajax options (the names of the options are in camelCase in the JSON):

```html
<a href="/goodRequest" data-ec-crud-toggle="remote-modal" data-ec-crud-modal-element="#main_modal" data-ec-crud-modal-element-content="#main_modal .modal-content" data-ec-crud-modal-ajax-options='{"query": {"page": 2}, "onSuccess": "my_callback"}'>Go !</a>
```

With a link, the URL used for the Ajax request is:
* The value of the `data-ec-crud-modal-url` attribute (if present)
* Or the value of `href`

**Events:**

The events of [sendRequest](ajax.md#sendrequest) are also dispatched.

| Event | Object | Description |
| ----- | ------ | ----------- |
| ec-crud-remote-modal-auto-before | [CustomEvent](https://developer.mozilla.org/en-US/docs/Web/API/CustomEvent) (cancelable) | Dispatched on the button or the link (bubbles up to `document`) when it is clicked, before the Ajax request. Can cancel the request and the opening with `event.preventDefault()` |


## Closing a modal window

```js
import * as modalManager from '@e-commit/crud-bundle/js/modal/modal-manager.js';

modalManager.closeModal('#main_modal');
```
