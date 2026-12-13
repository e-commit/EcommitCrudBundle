# Ajax functions

## Security

> **_SECURITY:_** Never allow `data-*` attributes (at least `data-ec-crud-*`) in HTML coming from a
> user (comment, WYSIWYG editor...), even sanitized. These attributes allow executing a request with the
> session of the user who clicks, then injecting the response into the page (XSS vulnerability).

By default, requests to another origin (another domain, port or protocol, `data:` URL), including after a
redirect, are refused: the `onError` and `onComplete` callbacks are executed and the promise is rejected.

This protection does not replace the rule above: a response from the same origin can also be dangerous (example:
file sent by a user).

To allow another origin, use the `allowCrossOrigin` option in JavaScript, only if this origin is
trusted:

```js
ajax.sendRequest({
    url: 'https://api.example.com/test',
    allowCrossOrigin: true,
});
```

With this option, a redirect is accepted only to the origin of the requested URL or to the origin of the page. A redirect to
another origin is refused like a request to another origin: the response is not used.

The option is ignored in the `data-` attributes (`data-ec-crud-ajax-*` and `data-ec-crud-modal-ajax-options`). For the
elements that use these attributes, the origin can be allowed with the `ec-crud-ajax` event:

```js
document.addEventListener('ec-crud-ajax', (event) => {
    const url = new URL(event.detail.options.url, document.baseURI);
    if (url.origin === 'https://api.example.com') {
        event.detail.options.allowCrossOrigin = true;
    }
});
```

## HTTP headers

Ajax requests do not add any HTTP header. In particular, unlike jQuery, the
`X-Requested-With: XMLHttpRequest` header is not sent: `$request->isXmlHttpRequest()` returns `false`.

For one request, use the `options` option (options of `fetch`):

```js
ajax.sendRequest({
    url: '/test',
    options: {
        headers: {'X-Requested-With': 'XMLHttpRequest'},
    },
});
```

For all requests (including those of the Ajax modal windows), use the `ec-crud-ajax-before-send` event:

```js
document.addEventListener('ec-crud-ajax-before-send', (event) => {
    const options = event.detail.options;
    if (new URL(options.urlResolved).origin !== window.location.origin) {
        return;
    }
    options.options = options.options || {};
    const headers = new Headers(options.options.headers);
    headers.set('X-Requested-With', 'XMLHttpRequest');
    options.options.headers = headers;
});
```

* The headers already defined (`options` option, or `data-ec-crud-ajax-options` attribute) are kept.
* The header is only added for the same origin: for another origin, it would trigger a preliminary CORS request
  (preflight).

## Values of the HTML attributes

The options passed through the `data-ec-crud-ajax-*` and `data-ec-crud-modal-*` attributes are converted:

| Value of the attribute | Value of the option |
|------------------------|---------------------|
| Empty | `null`. It replaces the default value: to keep it, do not add the attribute |
| Digits only, without leading zero (`10`, `0`) | Integer. Beyond `Number.MAX_SAFE_INTEGER` (9007199254740991): string, to keep all the digits |
| Digits with a leading zero (`007`) | String (example: postal code) |
| `true` or `false` | Boolean |
| JSON array or object (`["a", "b"]`, `{"page": 2}`) | Array or object |
| Other value | String |

A callback must be [registered by name](js-callbacks.md#defining-callbacks). The attribute contains its name, or a JSON
array in case of several callbacks. JavaScript code in the attribute is not executed.

Example:

```html
<button data-ec-crud-toggle="ajax-click"
        data-ec-crud-ajax-url="/goodRequest"
        data-ec-crud-ajax-query='{"page": 2}'
        data-ec-crud-ajax-options='{"headers": {"X-Requested-With": "XMLHttpRequest"}}'
        data-ec-crud-ajax-on-before-send="my_callback"
        data-ec-crud-ajax-on-success='["my_callback_1", "my_callback_2"]'
        data-ec-crud-ajax-on-complete='[{"callback": "my_callback_3", "priority": 10}, {"callback": "my_callback_4", "priority": 20}]'>
    Go !
</button>
```

## Functions

The elements with a `data-ec-crud-toggle` attribute (automatic mode) are active as soon as `js/ajax.js` is imported, directly
or by [another module](javascript.md#modules).

### sendRequest

Function to make an AJAX request.

```js
import * as ajax from '@e-commit/crud-bundle/js/ajax.js';

ajax.sendRequest({
    url: '/test',
    //Options
});
```

**Options:**

| Option                     | Description | Required | Default value |
|----------------------------|-------------|----------|---------------|
| url                        | Url of the Ajax action. A relative URL is resolved like the browser does: from the URL of the page, or from `<base href>` | Yes | |
| update                     | If defined, update of the DOM with the result. (see the doc of the `updateDom` function below) | No | |
| updateMode                 | Mode to use for the DOM update (see the doc of the `updateDom` function below) | No | update |
| onValidate                 | [Callback(s)](js-callbacks.md#defining-callbacks) run before any preparation of the request: before the resolution of the URL, before the dispatch of the `ec-crud-ajax-before-send` event and before the `onBeforeSend` callback. `Function(options)`. In the callback, `options.stop = true` can be set to cancel the request. See *Difference between `onValidate` and `onBeforeSend`* below | No | |
| onBeforeSend               | [Callback(s)](js-callbacks.md#defining-callbacks) run before the request is sent, after the dispatch of the `ec-crud-ajax-before-send` event. `Function(options)`. In the callback, `options.stop = true` can be set to cancel the request. See *Difference between `onValidate` and `onBeforeSend`* below | No | |
| onSuccess                  | [Callback(s)](js-callbacks.md#defining-callbacks) run on success (HTTP response code 200-299). `Function(data, response)`. <ul><li>`data`: Data of the response. See the `responseDataType` option for the expected format</li><li>`response`: Object of type [Response](https://developer.mozilla.org/en-US/docs/Web/API/Response)</li></ul> | No | |
| onError                    | [Callback(s)](js-callbacks.md#defining-callbacks) run on error (HTTP response code ≠ 200-299 or error before the response). `Function(statusText, response)` <ul><li>`statusText`: [statusText](https://developer.mozilla.org/en-US/docs/Web/API/Response/statusText) of the response (if there is a response). Otherwise error message as a string</li><li>`response`: Object of type [Response](https://developer.mozilla.org/en-US/docs/Web/API/Response) if there is a response, null otherwise</li></ul> | No | |
| onComplete                 | [Callback(s)](js-callbacks.md#defining-callbacks) run after the `onSuccess` or `onError` callbacks. `Function(statusText, response)`. See the `onSuccess` and `onError` options for details on `statusText` and `response` | No | |
| successfulResponseRequired | In case of HTTP response code ≠ 200-299: <ul><li>If this option is true, the promise is then rejected</li><li>Otherwise it is resolved</li></ul> | No | false |
| responseDataType           | Expected format of the response data in the `onSuccess` callback. Available values: <ul><li>`text`: String format</li><li>`json`: JavaScript object converted from a JSON response</li><li>Other value: NULL (response data to be retrieved manually from the Response object)</li></ul> | No | text |
| method                     | HTTP method | No | POST |
| body                       | Data sent in the body of the request. Accepted data types: <ul><li>String</li><li>[FormData](https://developer.mozilla.org/en-US/docs/Web/API/FormData), [URLSearchParams](https://developer.mozilla.org/en-US/docs/Web/API/URLSearchParams), [Blob](https://developer.mozilla.org/en-US/docs/Web/API/Blob) (or File), ArrayBuffer, typed array or DataView: sent as is</li><li>Other object: converted to FormData (nested objects and arrays: `name[key]`). A File or Blob value is sent as a file, a `null` or `undefined` value as an empty value, a Date in ISO 8601 format (`toISOString()`)</li></ul> | No | |
| query                      | Parameters to add to the URL. They replace the parameters of the URL with the same name. Accepted data types: <ul><li>Object (nested objects and arrays: `name[key]`). A `null` or `undefined` value is sent as an empty value, a Date in ISO 8601 format (`toISOString()`)</li><li>Text (`a=1&tags[]=b`) or [URLSearchParams](https://developer.mozilla.org/en-US/docs/Web/API/URLSearchParams)</li></ul> | No | { } |
| cache                      | Uses the cache or not | No | false |
| allowCrossOrigin           | Allows requests to another origin (another domain, port or protocol). The redirects are accepted only to the origin of the URL or of the page. Usable only in JavaScript: ignored in the `data-` attributes. See [Security](#security) | No | false |
| options                    | Options object of the [Fetch](https://developer.mozilla.org/en-US/docs/Web/API/fetch) function | No | { } |

**Difference between `onValidate` and `onBeforeSend`:**

Both callbacks receive the resolved options and allow canceling the request with `options.stop = true`,
but they are not run at the same time:

* `onValidate` is run before any preparation of the request: before the resolution of the URL, before building the
  options of [Fetch](https://developer.mozilla.org/en-US/docs/Web/API/fetch), before the dispatch of the
  `ec-crud-ajax-before-send` event and before the `onBeforeSend` callback. To be used to decide **whether** the request must take
  place (confirmation asked to the user, business validation...), or to modify the `url` and `query` options. With
  `sendForm` and a `GET` form, the fields are already in the `url` option: replacing it removes them (add parameters with
  the `query` option instead).
  As the `ec-crud-ajax-before-send` event is not dispatched yet, a cancellation at this stage does not execute any of
  its listeners.
* `onBeforeSend` is run when the request is ready, just before it is sent and after the dispatch of the
  `ec-crud-ajax-before-send` event. To be used to prepare the sending of the request. At this stage, the URL is already resolved (see
  `options.urlResolved`): modifying the `url` option therefore no longer has any effect. The `query`, `cache`, `method`,
  `body` and `onSuccess` options are already read too (modify them in `onValidate`), as well as `update` if it was not
  defined. Can still be modified: the `options` option (options of Fetch: headers...), `onError`, `onComplete`,
  `responseDataType`, `successfulResponseRequired`, and `update` / `updateMode` if `update` was defined.

**Promises:**

The `sendRequest` function returns a promise.
* In case of HTTP response code 200-299, the promise resolves to the [Response](https://developer.mozilla.org/en-US/docs/Web/API/Response) object representing the response to the request.
* In case of HTTP response code other than 200-299:
  * If the `successfulResponseRequired` option is `false`, then the promise resolves to the [Response](https://developer.mozilla.org/en-US/docs/Web/API/Response) object representing the response to the request.
  * Otherwise the promise is rejected.
* In case of cancellation of the request (by the `onValidate` / `onBeforeSend` callbacks or the `ec-crud-ajax` / `ec-crud-ajax-before-send` events), the promise resolves to a null value.
* In case of error during the execution of the request, the promise is rejected.
* In case of error while reading the response, the promise is rejected.
* In case of configuration error, the promise is rejected.
* In case of exception thrown by an `onSuccess`, `onError` or `onComplete` callback, the promise is rejected with this
  exception. It is not an error of the request: the `onError` callbacks are not executed because of it. The `onComplete`
  callbacks are still executed (exception in `onSuccess` or `onError`).


**Events:**

| Event                    | Object | Description | Available properties |
|--------------------------|--------|-------------|----------------------|
| ec-crud-ajax             | [CustomEvent](https://developer.mozilla.org/en-US/docs/Web/API/CustomEvent) (cancelable) | Called before the execution of the request, before the resolution of the options. Can cancel the request with `event.preventDefault()` | <ul><li>event.detail.options</li></ul> |
| ec-crud-ajax-before-send | [CustomEvent](https://developer.mozilla.org/en-US/docs/Web/API/CustomEvent) (cancelable) | Called before the execution of the request, after the resolution of the options. Can cancel the request with `event.preventDefault()`. The options that can still be modified are the same as in `onBeforeSend` (see [sendRequest](#sendrequest)) | <ul><li>event.detail.options</li></ul> |
| ec-crud-ajax-success     | [CustomEvent](https://developer.mozilla.org/en-US/docs/Web/API/CustomEvent) | Works like the `onSuccess` callback | <ul><li>event.detail.data</li><li>event.detail.response</li></ul> |
| ec-crud-ajax-error       | [CustomEvent](https://developer.mozilla.org/en-US/docs/Web/API/CustomEvent) | Works like the `onError` callback | <ul><li>event.detail.statusText</li><li>event.detail.response</li></ul> |
| ec-crud-ajax-complete    | [CustomEvent](https://developer.mozilla.org/en-US/docs/Web/API/CustomEvent) | Works like the `onComplete` callback | <ul><li>event.detail.statusText</li><li>event.detail.response</li></ul> |



### click

Function to make an AJAX request when clicking on a DOM element.

The DOM element must have the `data-ec-crud-toggle="ajax-click"` HTML attribute.

All the options of the `sendRequest` function (except `allowCrossOrigin`) can be used by passing them through the `data-` attributes. To do so:
* Prefix each option with `data-ec-crud-ajax-`
* The original options (in JavaScript) of `sendRequest` are in camelCase. To write them as HTML attributes, convert them to kebab-case: replace each uppercase letter with a hyphen followed by the lowercase letter.
  Example: The equivalent of the `updateMode` option is `data-ec-crud-ajax-update-mode` as an HTML attribute.
* The values are converted. See [Values of the HTML attributes](#values-of-the-html-attributes)

Example:

```html
<button data-ec-crud-toggle="ajax-click" data-ec-crud-ajax-url="/goodRequest">Go !</button>
```

In JavaScript (`ajax.click(element, options)`), the `data-ec-crud-ajax-*` attributes (if present) override the options of
the `click` function, except the callbacks (`onValidate`, `onBeforeSend`, `onSuccess`, `onError`, `onComplete`): both
are executed, those of the function first (at equal priority). An empty callback attribute (`""`, `[]`) is ignored.

**Events:**

The events of `sendRequest` are also dispatched.

| Event                          | Object | Description |
|--------------------------------|--------|-------------|
| ec-crud-ajax-click-auto-before | [CustomEvent](https://developer.mozilla.org/en-US/docs/Web/API/CustomEvent) (cancelable) | Dispatched on the DOM element (bubbles up to `document`) when it is clicked, before the call to `click`. Not dispatched if `ajax.click` is called in JavaScript. Can cancel the request with `event.preventDefault()` |

### link

Function to make an AJAX request when clicking on a link.

All the options of the `sendRequest` function (except `allowCrossOrigin`) can be used by passing them through the `data-` attributes. To do so:
* Prefix each option with `data-ec-crud-ajax-`
* The original options (in JavaScript) of `sendRequest` are in camelCase. To write them as HTML attributes, convert them to kebab-case: replace each uppercase letter with a hyphen followed by the lowercase letter.
  Example: The equivalent of the `updateMode` option is `data-ec-crud-ajax-update-mode` as an HTML attribute.
* The values are converted. See [Values of the HTML attributes](#values-of-the-html-attributes)

#### Automatic mode

The link must have the `data-ec-crud-toggle="ajax-link"` HTML attribute.

Example:

```html
<a href="/goodRequest" data-ec-crud-toggle="ajax-link">Go !</a>
```

The URL used for the Ajax request is:
* The value of the `data-ec-crud-ajax-url` attribute (if present)
* Or the value of `href`

#### Manual mode

```html
<a href="/goodRequest" id="linkToTest">Go !</a>
```

```js
import * as ajax from '@e-commit/crud-bundle/js/ajax.js';

//Argument 1: Link (CSS selector, HTML element or jQuery object)
//Argument 2: Options of sendRequest
ajax.link('#linkToTest', {
    //Options of sendRequest
    method: 'GET',
});
```

* The URL used for the Ajax request is:
    * The value of the `data-ec-crud-ajax-url` attribute (if present)
    * Or the value of the `url` option of the `link` function (if present)
    * Or the value of `href`
* The `data-ec-crud-ajax-*` attributes (if present) override the options of the `link` function (if present), except the callbacks
  (`onValidate`, `onBeforeSend`, `onSuccess`, `onError`, `onComplete`): both are executed, those of the function
  first (at equal priority). An empty callback attribute (`""`, `[]`) is ignored
* The function returns the promise generated by `sendRequest`

#### Events

The events of `sendRequest` are also dispatched.

| Event                         | Object | Description |
|-------------------------------|--------|-------------|
| ec-crud-ajax-link-auto-before | [CustomEvent](https://developer.mozilla.org/en-US/docs/Web/API/CustomEvent) (cancelable) | Automatic mode only. Dispatched on the link (bubbles up to `document`) when it is clicked, before the call to `link`. Can cancel the request with `event.preventDefault()` |

### sendForm

Function to make an AJAX request from the submission of a form.

All the options of the `sendRequest` function (except `allowCrossOrigin`) can be used by passing them through the `data-` attributes. To do so:
* Prefix each option with `data-ec-crud-ajax-`
* The original options (in JavaScript) of `sendRequest` are in camelCase. To write them as HTML attributes, convert them to kebab-case: replace each uppercase letter with a hyphen followed by the lowercase letter.
  Example: The equivalent of the `updateMode` option is `data-ec-crud-ajax-update-mode` as an HTML attribute.
* The values are converted. See [Values of the HTML attributes](#values-of-the-html-attributes)

#### Automatic mode

The form must have the `data-ec-crud-toggle="ajax-form"` HTML attribute.

Example:

```html
<form action="/goodRequest" method="POST" data-ec-crud-toggle="ajax-form">
```

* The URL used for the Ajax request is:
    * The value of the `data-ec-crud-ajax-url` attribute (if present)
    * Or the value of `action` (the URL of the page if missing or empty, like the browser)
* The method used for the Ajax request is:
    * The value of the `data-ec-crud-ajax-method` attribute (if present)
    * Or the value of `method` (`GET` if missing, like the browser)
* The data sent with the Ajax request is:
    * The value of the `data-ec-crud-ajax-body` attribute (if present)
    * Or the data of the form, with the name and value of the clicked submit button (if it has a name), like the
      browser: the server knows which button was clicked (example: `isClicked()` of a Symfony `SubmitType`). With `GET`,
      it is sent in the URL and replaces its parameters, as with a standard submission of the form

#### Manual mode

```html
<form action="/goodRequest" method="POST" id="formToTest">
```

```js
import * as ajax from '@e-commit/crud-bundle/js/ajax.js';

//Argument 1: Form (CSS selector, HTML element or jQuery object)
//Argument 2: Options of sendRequest
//Argument 3 (optional): Submit button of the form whose name and value are sent with the data of the form
//(CSS selector, HTML element or jQuery object)
ajax.sendForm('#formToTest', {
    //Options of sendRequest
    cache: true,
});
```

* The URL used for the Ajax request is:
    * The value of the `data-ec-crud-ajax-url` attribute (if present)
    * Or the value of the `url` option of the `sendForm` function (if present)
    * Or the value of `action` (the URL of the page if missing or empty, like the browser)
* The method used for the Ajax request is:
    * The value of the `data-ec-crud-ajax-method` attribute (if present)
    * Or the value of the `method` option of the `sendForm` function (if present)
    * Or the value of `method` (`GET` if missing, like the browser)
* The data sent with the Ajax request is:
    * The value of the `data-ec-crud-ajax-body` attribute (if present)
    * Or the value of the `body` option of the `sendForm` function (if present)
    * Or the data of the form, with the name and value of the submit button passed as 3rd argument (if present). With `GET`, it is sent in the URL and replaces its parameters, as with a standard
      submission of the form. Unlike the browser, the `formaction` and `formmethod` attributes of the button are ignored
      (use the `url` and `method` options)
* The `data-ec-crud-ajax-*` attributes (if present) override the options of the `sendForm` function (if present), except the callbacks
  (`onValidate`, `onBeforeSend`, `onSuccess`, `onError`, `onComplete`): both are executed, those of the function
  first (at equal priority). An empty callback attribute (`""`, `[]`) is ignored
* The function returns the promise generated by `sendRequest`

#### Events

The events of `sendRequest` are also dispatched.

| Event                         | Object | Description | Available properties |
|-------------------------------|--------|-------------|----------------------|
| ec-crud-ajax-form-auto-before | [CustomEvent](https://developer.mozilla.org/en-US/docs/Web/API/CustomEvent) (cancelable) | Automatic mode only. Dispatched on the form when it is submitted, before the call to `sendForm`. Can cancel the sending with `event.preventDefault()` | |
| ec-crud-ajax-form-before      | [CustomEvent](https://developer.mozilla.org/en-US/docs/Web/API/CustomEvent) (cancelable) | Dispatched on `document` at the beginning of `sendForm`. Can cancel the request with `event.preventDefault()` | <ul><li>event.detail.form (HTML element of the form, `null` if not found)</li><li>event.detail.options</li></ul> |
| ec-crud-ajax-form-complete    | [CustomEvent](https://developer.mozilla.org/en-US/docs/Web/API/CustomEvent) | Dispatched on `document` when the request has been executed and has finished (success or error). Works like the `onComplete` callback | <ul><li>event.detail.form (HTML element of the form)</li><li>event.detail.statusText</li><li>event.detail.response</li></ul> |
| ec-crud-ajax-form-cancel      | [CustomEvent](https://developer.mozilla.org/en-US/docs/Web/API/CustomEvent) | Dispatched on `document` when the request is canceled. Dispatched before the resolution (null value) of the promise returned by `sendForm` | <ul><li>event.detail.form (HTML element of the form, `null` if not found)</li></ul> |

Except in case of programming error (see *Limits* below), each `ec-crud-ajax-form-before` event dispatched by
`sendForm` is followed by **exactly one** of the following events:
* `ec-crud-ajax-form-complete` if the request has been executed (call to `fetch`), whether it succeeds or fails (HTTP
  error code, network error, error while reading the response, request refused by `fetch` or to another origin)
* `ec-crud-ajax-form-cancel` if the request has been canceled (see the causes below)

An application can thus prepare something on `ec-crud-ajax-form-before` (example: set a double-submit CSRF
cookie) and reliably undo it on `ec-crud-ajax-form-complete` **and** `ec-crud-ajax-form-cancel`.

Cancellation causes triggering `ec-crud-ajax-form-cancel`:
* `event.preventDefault()` on the `ec-crud-ajax-form-before` event
* `event.preventDefault()` on the `ec-crud-ajax` event
* `options.stop = true` in the `onValidate` callback (example: `confirm()` refused)
* `event.preventDefault()` on the `ec-crud-ajax-before-send` event
* `options.stop = true` in the `onBeforeSend` callback

Limits (programming errors): in case of error **before** the execution of the request, neither
`ec-crud-ajax-form-complete` nor `ec-crud-ajax-form-cancel` is dispatched:
* The promise returned by `sendForm` is rejected:
    * Empty URL (`TypeError: Value required: url`). Examples: `data-ec-crud-ajax-url=""` attribute, `url: null` option
    * `body` option of an invalid type (`TypeError: Bad type for option "body"`), passed to `sendForm` or through the
      `data-ec-crud-ajax-body` attribute (example: `data-ec-crud-ajax-body="123"`, converted to a number)
* An exception is thrown synchronously by `sendForm` (no promise is returned):
    * `onValidate` or `onBeforeSend` callback that throws an exception
    * Invalid URL for `new URL()` (example: `action="http://["`). The `onValidate` callback has then already been executed,
      except with a `GET` form (its URL is read by `sendForm`, to add the fields)
    * Form not found, or element that is not a `<form>`
    * 3rd argument not found (example: CSS selector without element), or that is not a submit button of the form

The exceptions thrown by the event listeners are not propagated and do not change this behavior.

An exception thrown by an `onSuccess`, `onError` or `onComplete` callback does not change this rule either: the promise
returned by `sendForm` is then rejected with this exception. Except for an `onComplete` callback with a priority higher
than 10 (`ec-crud-ajax-form-complete` is dispatched by an `onComplete` callback with priority 10): if it throws an
exception, `ec-crud-ajax-form-complete` is not dispatched.


### updateDom

Allows updating the DOM.

```js
import * as ajax from '@e-commit/crud-bundle/js/ajax.js';

//Argument 1: Element to update (CSS selector, HTML element or jQuery object)
//Argument 2: Update mode
//Argument 3: Content
ajax.updateDom('#myDiv', 'update', 'Hello world');
```

Available update modes:

| Mode    | Description                                                             |
|---------|-------------------------------------------------------------------------|
| update  | Replaces the content of the element with the new content                |
| before  | Adds the new content before the element                                 |
| after   | Adds the new content after the element                                  |
| prepend | Modifies the content of the element by adding the new content at the beginning |
| append  | Modifies the content of the element by adding the new content at the end |

The DOM update uses the [innerHTML](https://developer.mozilla.org/en-US/docs/Web/API/Element/innerHTML) function
(`update` mode) or [insertAdjacentHTML](https://developer.mozilla.org/en-US/docs/Web/API/Element/insertAdjacentHTML)
(other modes: the existing content is kept). If the new content contains `<script>` tags, they will not
be executed. However, this does not protect against XSS vulnerabilities. [Learn more](https://developer.mozilla.org/en-US/docs/Web/API/Element/innerHTML#security_considerations)

If the element to update is not found, an error is displayed in the console and the DOM is not modified (with the
`update` option of `sendRequest`, the request is still successful).

**Events:**

| Event                          | Object | Description | Available properties |
|--------------------------------|--------|-------------|----------------------|
| ec-crud-ajax-update-dom-before | [CustomEvent](https://developer.mozilla.org/en-US/docs/Web/API/CustomEvent) (cancelable) | Dispatched on the element to update (bubbles up to `document`), before the update. Can cancel the update with `event.preventDefault()`, or modify `event.detail.updateMode` and `event.detail.content` | <ul><li>event.detail.element (HTML element to update)</li><li>event.detail.updateMode</li><li>event.detail.content</li></ul> |
| ec-crud-ajax-update-dom-after  | [CustomEvent](https://developer.mozilla.org/en-US/docs/Web/API/CustomEvent) | Dispatched on the updated element (bubbles up to `document`), after the update. With the `before` and `after` modes, the new content is next to this element, not inside it | <ul><li>event.detail.element (updated HTML element)</li><li>event.detail.updateMode</li><li>event.detail.content</li></ul> |
