/*
 * This file is part of the EcommitCrudBundle package.
 *
 * (c) E-commit <contact@e-commit.fr>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

import * as optionsResolver from './options-resolver.js'
import runCallback from './callback.js'

const ready = (callback) => {
  if (document.readyState !== 'loading') callback()
  else document.addEventListener('DOMContentLoaded', callback)
}

// The listeners are added by only one copy of the module (e.g. two builds on the same page): otherwise each click would
// be handled twice (two requests)
const LISTENERS_KEY = Symbol.for('ecommit.crudbundle.ajax.listeners')

ready(function () {
  if (globalThis[LISTENERS_KEY] === true) {
    return
  }
  globalThis[LISTENERS_KEY] = true

  document.addEventListener('click', function (event) {
    if (event.target.closest('[data-ec-crud-toggle="ajax-click"]')) {
      onClickAuto(event)
    }

    if (event.target.closest('a[data-ec-crud-toggle="ajax-link"]')) {
      onClickLinkAuto(event)
    }
  })

  document.addEventListener('submit', function (event) {
    if (event.target.matches('form[data-ec-crud-toggle="ajax-form"]')) {
      onSubmitFormAuto(event)
    }
  })
})

function onClickAuto (event) {
  event.preventDefault()
  const element = event.target.closest('[data-ec-crud-toggle="ajax-click"]')
  const eventBefore = new CustomEvent('ec-crud-ajax-click-auto-before', {
    bubbles: true,
    cancelable: true
  })
  element.dispatchEvent(eventBefore)
  if (eventBefore.defaultPrevented) {
    return
  }

  click(element).catch((error) => console.error(error))
}

function onClickLinkAuto (event) {
  event.preventDefault()
  const aLink = event.target.closest('a[data-ec-crud-toggle="ajax-link"]')
  const eventBefore = new CustomEvent('ec-crud-ajax-link-auto-before', {
    bubbles: true,
    cancelable: true
  })
  aLink.dispatchEvent(eventBefore)
  if (eventBefore.defaultPrevented) {
    return
  }

  link(aLink).catch((error) => console.error(error))
}

function onSubmitFormAuto (event) {
  event.preventDefault()
  const eventBefore = new CustomEvent('ec-crud-ajax-form-auto-before', {
    bubbles: true,
    cancelable: true
  })
  event.target.dispatchEvent(eventBefore)
  if (eventBefore.defaultPrevented) {
    return
  }

  // Clicked button sent with the fields (like the browser), e.g. to know which button was clicked
  sendForm(event.target, {}, event.submitter).catch((error) => console.error(error))
}

export function sendRequest (options) {
  const eventBeginning = new CustomEvent('ec-crud-ajax', {
    cancelable: true,
    detail: {
      options
    }
  })
  document.dispatchEvent(eventBeginning)
  if (eventBeginning.defaultPrevented) {
    return new Promise((resolve, reject) => {
      resolve(null)
    })
  }

  options = optionsResolver.resolve(
    {
      url: null,
      update: null,
      updateMode: 'update',
      onValidate: null,
      onBeforeSend: null,
      onSuccess: null,
      onError: null,
      onComplete: null,
      responseDataType: 'text',
      method: 'POST',
      query: {},
      body: null,
      successfulResponseRequired: false,
      cache: false,
      allowCrossOrigin: false,
      options: {}
    },
    options
  )

  if (optionsResolver.isNotBlank(options.url) === false) {
    return new Promise((resolve, reject) => {
      reject(new TypeError('Value required: url'))
    })
  }

  if (optionsResolver.isNotBlank(options.onValidate)) {
    runCallback(options.onValidate, options)
  }
  if (options.stop !== undefined && options.stop === true) {
    return new Promise((resolve, reject) => {
      resolve(null)
    })
  }

  options.urlResolved = resolveUrl(options)

  const callbacksSuccess = []
  if (optionsResolver.isNotBlank(options.update)) {
    callbacksSuccess.push({
      priority: 10,
      callback: (data, response) => updateDom(options.update, options.updateMode, data)
    })
  }
  if (optionsResolver.isNotBlank(options.onSuccess)) {
    callbacksSuccess.push(options.onSuccess)
  }

  let fetchOptions = {
    method: options.method
  }
  if (options.body) {
    if (isBodySentAsIs(options.body)) {
      fetchOptions.body = options.body
    } else if (options.body instanceof Object) {
      const formData = new FormData()
      generateParameters([], '', '', options.body).forEach(entry => {
        formData.append(entry[0], entry[1])
      })
      fetchOptions.body = formData
    } else if (options.body !== null) {
      return new Promise((resolve, reject) => {
        reject(new TypeError('Bad type for option "body"'))
      })
    }
  }

  const eventBeforeSend = new CustomEvent('ec-crud-ajax-before-send', {
    cancelable: true,
    detail: {
      options
    }
  })
  document.dispatchEvent(eventBeforeSend)
  if (eventBeforeSend.defaultPrevented) {
    return new Promise((resolve, reject) => {
      resolve(null)
    })
  }
  if (optionsResolver.isNotBlank(options.onBeforeSend)) {
    runCallback(options.onBeforeSend, options)
  }
  if (options.stop !== undefined && options.stop === true) {
    return new Promise((resolve, reject) => {
      resolve(null)
    })
  }

  fetchOptions = optionsResolver.extend(fetchOptions, options.options)

  const fetchPromise = executeFetch(options, fetchOptions)
  const ajaxPromise = new Promise((resolve, reject) => {
    fetchPromise.then(response => {
      if (response.ok) {
        // Response OK (status in the range 200 – 299)

        let dataPromise
        if (options.responseDataType === 'text' || options.responseDataType === 'json') {
          // Using a clone avoids "TypeError: Already read" when response read is read a 2nd time later
          const responseCloned = response.clone()

          try {
            if (options.responseDataType === 'text') {
              dataPromise = responseCloned.text()
            } else if (options.responseDataType === 'json') {
              dataPromise = responseCloned.json()
            }
          } catch (e) {
            dataPromise = Promise.reject(e) // Error while reading the response
          }
        } else {
          dataPromise = new Promise((resolve, reject) => {
            resolve(null)
          })
        }

        // Second argument of "then" (not "catch"): an exception thrown by a callback is not an error of the response
        dataPromise.then(data => {
          executeEventsAndCallbacksSuccess(callbacksSuccess, options, data, response)
          resolve(response)
        }, error => {
          error = 'Error during fetching response body: ' + error
          executeEventsAndCallbacksError(options, error, response)
          reject(error)
        }).catch(reject) // Exception thrown by a callback: the promise is rejected with it
      } else {
        // Response not OK (status not in the range 200 – 299)
        executeEventsAndCallbacksError(options, response.statusText, response)
        if (options.successfulResponseRequired) {
          reject(new Error('The response is not successful: ' + response.statusText))
        } else {
          resolve(response)
        }
      }
    }, error => {
      // Second argument of "then" (not "catch"): an exception thrown by a callback is not an error of the request
      error = 'Error during query execution: ' + error
      executeEventsAndCallbacksError(options, error, null)
      reject(error)
    }).catch(reject) // Exception thrown by a callback: the promise is rejected with it
  })

  return ajaxPromise
}

export function click (element, options) {
  // Options in data-* override options argument (except callbacks: see resolveDataAttributes)
  options = resolveDataAttributes(element, options)

  return sendRequest(options)
}

export function link (link, options) {
  link = optionsResolver.getElement(link)
  // Options in data-* override options argument (except callbacks: see resolveDataAttributes)
  // Option argument override href
  options = optionsResolver.resolve(
    {
      url: link.getAttribute('href')
    },
    resolveDataAttributes(link, options)
  )

  return sendRequest(options)
}

export function sendForm (form, options = {}, submitter = null) {
  // Except in case of programming error (see documentation), each "ec-crud-ajax-form-before" event is
  // followed by exactly one "ec-crud-ajax-form-complete" event (request executed) or one
  // "ec-crud-ajax-form-cancel" event (request cancelled)
  form = optionsResolver.getElement(form) // The events always contain the HTML element (null if not found)
  const dispatchCancelEvent = () => {
    const eventOnCancel = new CustomEvent('ec-crud-ajax-form-cancel', {
      detail: {
        form
      }
    })
    document.dispatchEvent(eventOnCancel)
  }

  const eventBefore = new CustomEvent('ec-crud-ajax-form-before', {
    bubbles: true,
    cancelable: true,
    detail: {
      form,
      options
    }
  })
  document.dispatchEvent(eventBefore)
  if (eventBefore.defaultPrevented) {
    dispatchCancelEvent()

    return new Promise((resolve, reject) => {
      resolve(null)
    })
  }

  // Options in data-* override options argument (except callbacks: see resolveDataAttributes)
  // Option argument override action, method and data form
  options = optionsResolver.resolve(
    {
      // URL of the page if missing or empty, like the browser. "form.action" is not used: a field named "action" would replace it
      url: form.getAttribute('action') || document.URL,
      // "GET" if missing, like the browser. "form.method" is not used: a field named "method" would replace it
      method: form.getAttribute('method') || 'GET',
      body: new FormData(form, getSubmitter(submitter)) // With the name and value of the submitter, if any
    },
    resolveDataAttributes(form, options)
  )

  // GET form: like the browser, the fields replace the query of the URL ("fetch" refuses a body with GET or HEAD)
  if (['GET', 'HEAD'].includes(String(options.method).toUpperCase()) && options.body instanceof FormData && optionsResolver.isNotBlank(options.url)) {
    const url = new URL(options.url, document.baseURI)
    url.search = ''
    options.body.forEach((value, name) => {
      url.searchParams.append(name, typeof value === 'string' ? value : value.name) // File: its name, like the browser
    })
    options.url = url.href
    options.body = null
  }

  const callbacksComplete = []
  callbacksComplete.push({
    priority: 10,
    callback: (statusText, response) => {
      const eventOnComplete = new CustomEvent('ec-crud-ajax-form-complete', {
        detail: {
          form,
          statusText,
          response
        }
      })
      document.dispatchEvent(eventOnComplete)
    }
  })
  if (optionsResolver.isNotBlank(options.onComplete)) {
    callbacksComplete.push(options.onComplete)
  }
  options.onComplete = callbacksComplete

  // sendRequest resolves null only when the request is cancelled (ec-crud-ajax or
  // ec-crud-ajax-before-send prevented, stop in onValidate or onBeforeSend)
  return sendRequest(options).then((result) => {
    if (result === null) {
      dispatchCancelEvent()
    }

    return result
  })
}

export function updateDom (element, updateMode, content) {
  const htmlElement = optionsResolver.getElement(element) // The events always contain the HTML element
  if (htmlElement === null) {
    console.error('Element to update not found:', element)

    return
  }
  element = htmlElement
  const eventBefore = new CustomEvent('ec-crud-ajax-update-dom-before', {
    bubbles: true,
    cancelable: true,
    detail: {
      element,
      updateMode,
      content
    }
  })
  element.dispatchEvent(eventBefore)
  if (eventBefore.defaultPrevented) {
    return
  }
  updateMode = eventBefore.detail.updateMode
  content = eventBefore.detail.content

  // insertAdjacentHTML: the existing elements are kept (not recreated from their HTML) and stay in the page
  if (updateMode === 'update') {
    element.innerHTML = content
  } else if (updateMode === 'before') {
    element.insertAdjacentHTML('beforebegin', content)
  } else if (updateMode === 'after') {
    element.insertAdjacentHTML('afterend', content)
  } else if (updateMode === 'prepend') {
    element.insertAdjacentHTML('afterbegin', content)
  } else if (updateMode === 'append') {
    element.insertAdjacentHTML('beforeend', content)
  } else {
    console.error('Bad updateMode: ' + updateMode)

    return
  }

  const eventAfter = new CustomEvent('ec-crud-ajax-update-dom-after', {
    bubbles: true,
    detail: {
      element,
      updateMode,
      content
    }
  })
  element.dispatchEvent(eventAfter)
}

// Options in data-* override options argument, except callbacks: both are kept (those of the options argument
// first, at the same priority). So the callbacks of the bundle (e.g. update of the list by crud.js) are not lost
function resolveDataAttributes (element, options) {
  const attributes = getAjaxDataAttributes(element)
  ;['onValidate', 'onBeforeSend', 'onSuccess', 'onError', 'onComplete'].forEach((name) => {
    if (!optionsResolver.isNotBlank(attributes[name])) {
      // No callback in data-* (e.g. "" or "[]"): it must not replace those of the options argument
      delete attributes[name]
    } else if (options && optionsResolver.isNotBlank(options[name])) {
      attributes[name] = [options[name], attributes[name]]
    }
  })

  return optionsResolver.resolve(options, attributes)
}

// Submit button passed to sendForm (null if not passed). Not found (e.g. CSS selector without element): exception, otherwise
// its name and value would be missing from the data, without error
function getSubmitter (submitter) {
  if (submitter === null || submitter === undefined) {
    return null
  }
  const element = optionsResolver.getElement(submitter)
  if (element === null) {
    throw new TypeError('Submit button not found (3rd argument of sendForm)')
  }

  return element
}

function getAjaxDataAttributes (element) {
  const attributes = optionsResolver.getDataAttributes(element, 'ecCrudAjax')
  // Security: HTML must not be able to allow cross-origin requests (JavaScript only)
  delete attributes.allowCrossOrigin

  return attributes
}

function executeFetch (options, fetchOptions) {
  // An exception thrown in the executor rejects the promise
  return new Promise((resolve, reject) => {
    if (options.allowCrossOrigin !== true) {
      // Security: the response can be injected into the DOM. Both checks are required:
      // - URL check: "same-origin" mode accepts "data:" URLs
      // - "same-origin" mode: blocks redirects to another origin
      const origin = new URL(options.urlResolved, document.baseURI).origin
      if (origin !== window.location.origin) {
        throw new TypeError('Cross-origin request forbidden (see "allowCrossOrigin" option): ' + options.urlResolved)
      }
      fetchOptions.mode = 'same-origin'
    }

    resolve(fetch(options.urlResolved, fetchOptions).then((response) => {
      // Security: with "allowCrossOrigin", fetch() follows the redirects to any origin. The response is only accepted from
      // the origin of the requested URL or of the page
      if (response.redirected) {
        const origin = new URL(response.url).origin
        if (![new URL(options.urlResolved, document.baseURI).origin, window.location.origin].includes(origin)) {
          throw new TypeError('Redirect to another origin forbidden (see "allowCrossOrigin" option): ' + origin)
        }
      }

      return response
    }))
  })
}

function resolveUrl (options) {
  // Relative URL: resolved like the browser, from the URL of the page or from <base href> (not from the root of the site)
  const url = new URL(options.url, document.baseURI)
  const searchParams = url.searchParams

  // Text ("a=1&b=2") or URLSearchParams: read like a query string. Other object: converted (nested objects and arrays: name[key])
  const query = options.query
  const parameters = (typeof query === 'string' || query instanceof String || query instanceof URLSearchParams)
    ? new URLSearchParams(query.toString())
    : generateParameters([], '', '', query)
  const names = []
  for (const [name, value] of parameters) {
    if (names.includes(name)) {
      searchParams.append(name, value) // Repeated name (e.g. "tags[]=a&tags[]=b"): all the values are kept
    } else {
      searchParams.set(name, value) // Replaces the parameter of the URL with the same name
      names.push(name)
    }
  }

  if (!options.cache && !searchParams.has('_')) {
    searchParams.set('_', Date.now())
  }

  return url.toString()
}

// Types of body accepted by fetch: sent as is. The other objects are converted into FormData
function isBodySentAsIs (body) {
  return typeof body === 'string' || body instanceof String || body instanceof FormData || body instanceof URLSearchParams ||
    body instanceof Blob || body instanceof ArrayBuffer || ArrayBuffer.isView(body)
}

function generateParameters (result, propertyPath, property, value) {
  if (/[[\]]/.test(property)) {
    return result
  }

  if (propertyPath === '') {
    propertyPath = property
  } else {
    propertyPath = propertyPath + '[' + property + ']'
  }

  if (propertyPath !== '') { // Property (not the whole option)
    if (value === null || value === undefined) {
      // Empty value, like jQuery (2.x) and the empty fields of a form
      result.push([propertyPath, ''])

      return result
    }
    if (value instanceof Date) {
      // ISO 8601 format (an object without properties otherwise). Empty value if the date is invalid
      result.push([propertyPath, Number.isNaN(value.getTime()) ? '' : value.toISOString()])

      return result
    }
  }

  // File or Blob: added as is to the FormData of the body (its content is sent, not its properties)
  if (typeof (value) === 'undefined' || typeof (value) !== 'object' || value instanceof Blob) {
    result.push([propertyPath, value])

    return result
  }

  for (const param in value) {
    if (Object.prototype.hasOwnProperty.call(value, param)) {
      result = generateParameters(result, propertyPath, param, value[param])
    }
  }

  return result
}

function executeEventsAndCallbacksSuccess (callbacksSuccess, options, data, response) {
  const eventOnSuccess = new CustomEvent('ec-crud-ajax-success', {
    detail: {
      data,
      response
    }
  })
  document.dispatchEvent(eventOnSuccess)
  try {
    runCallback(callbacksSuccess, data, response)
  } finally {
    // Also executed after an exception thrown by a callback (e.g. to hide a loading indicator)
    executeEventsAndCallbacksComplete(options, response.statusText, response)
  }
}

function executeEventsAndCallbacksError (options, statusText, response) {
  const eventOnError = new CustomEvent('ec-crud-ajax-error', {
    detail: {
      statusText,
      response
    }
  })
  document.dispatchEvent(eventOnError)
  try {
    runCallback(options.onError, statusText, response)
  } finally {
    // Also executed after an exception thrown by a callback (e.g. to hide a loading indicator)
    executeEventsAndCallbacksComplete(options, statusText, response)
  }
}

function executeEventsAndCallbacksComplete (options, statusText, response) {
  const eventOnComplete = new CustomEvent('ec-crud-ajax-complete', {
    detail: {
      statusText,
      response
    }
  })
  document.dispatchEvent(eventOnComplete)
  runCallback(options.onComplete, statusText, response)
}
