/*
 * This file is part of the EcommitCrudBundle package.
 *
 * (c) E-commit <contact@e-commit.fr>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

import * as optionsResolver from '../options-resolver.js'
import * as ajax from '../ajax.js'

const ENGINE_KEY = Symbol.for('ecommit.crudbundle.modalengine')
const globalSymbols = Object.getOwnPropertySymbols(globalThis)
if (globalSymbols.indexOf(ENGINE_KEY) === -1) {
  globalThis[ENGINE_KEY] = null
}

const ready = (callback) => {
  if (document.readyState !== 'loading') callback()
  else document.addEventListener('DOMContentLoaded', callback)
}

// The listeners are added by only one copy of the module (e.g. two builds on the same page): otherwise each click would
// be handled twice (two requests)
const LISTENERS_KEY = Symbol.for('ecommit.crudbundle.modal.listeners')

ready(function () {
  if (globalThis[LISTENERS_KEY] === true) {
    return
  }
  globalThis[LISTENERS_KEY] = true

  document.addEventListener('click', function (event) {
    if (event.target.closest('[data-ec-crud-toggle="modal"]')) {
      onClickModalAuto(event)
    }

    if (event.target.closest('button[data-ec-crud-toggle="remote-modal"]')) {
      onClickButtonRemoteModalAuto(event)
    }

    if (event.target.closest('a[data-ec-crud-toggle="remote-modal"]')) {
      onClickLinkRemoteModalAuto(event)
    }
  })
})

function onClickModalAuto (event) {
  event.preventDefault()
  const element = event.target.closest('[data-ec-crud-toggle="modal"]')
  const eventBefore = new CustomEvent('ec-crud-modal-auto-before', {
    bubbles: true,
    cancelable: true
  })
  element.dispatchEvent(eventBefore)
  if (eventBefore.defaultPrevented) {
    return
  }

  openModal(optionsResolver.getDataAttributes(element, 'ecCrudModal'))
}

function onClickButtonRemoteModalAuto (event) {
  event.preventDefault()
  const button = event.target.closest('button[data-ec-crud-toggle="remote-modal"]')
  const eventBefore = new CustomEvent('ec-crud-remote-modal-auto-before', {
    bubbles: true,
    cancelable: true
  })
  button.dispatchEvent(eventBefore)
  if (eventBefore.defaultPrevented) {
    return
  }

  openRemoteModal(getRemoteModalDataAttributes(button)).catch((error) => console.error(error))
}

function onClickLinkRemoteModalAuto (event) {
  event.preventDefault()
  const aLink = event.target.closest('a[data-ec-crud-toggle="remote-modal"]')
  const eventBefore = new CustomEvent('ec-crud-remote-modal-auto-before', {
    bubbles: true,
    cancelable: true
  })
  aLink.dispatchEvent(eventBefore)
  if (eventBefore.defaultPrevented) {
    return
  }

  // Options in data-* override href
  const options = optionsResolver.resolve(
    {
      url: aLink.getAttribute('href')
    },
    getRemoteModalDataAttributes(aLink)
  )

  openRemoteModal(options).catch((error) => console.error(error))
}

function getRemoteModalDataAttributes (element) {
  const attributes = optionsResolver.getDataAttributes(element, 'ecCrudModal')
  // Security: HTML must not be able to allow cross-origin requests (JavaScript only)
  if (attributes.ajaxOptions instanceof Object) {
    delete attributes.ajaxOptions.allowCrossOrigin
  }

  return attributes
}

export function defineEngine (newEngine) {
  globalThis[ENGINE_KEY] = newEngine
}

export function getEngine () {
  if (globalThis[ENGINE_KEY] === null) {
    console.error('Engine not defined')

    return
  }

  return globalThis[ENGINE_KEY]
}

export function openModal (options) {
  options = optionsResolver.resolve(
    {
      element: null,
      onOpen: null,
      onClose: null
    },
    options
  )

  if (optionsResolver.isNotBlank(options.element) === false) {
    console.error('Value required: element')

    return
  }

  getEngine().openModal(options)
}

export function openRemoteModal (options) {
  options = optionsResolver.resolve(
    {
      url: null,
      element: null,
      elementContent: null,
      onOpen: null,
      onClose: null,
      method: 'POST',
      ajaxOptions: {}
    },
    options
  )

  let hasError = false;
  ['url', 'element', 'elementContent', 'method'].forEach((value) => {
    if (optionsResolver.isNotBlank(options[value]) === false) {
      console.error('Value required: ' + value)
      hasError = true
    }
  })
  if (hasError === true) {
    return Promise.resolve(null) // Request not sent (like a cancellation of sendRequest)
  }

  const ajaxOptions = optionsResolver.resolve(
    {
      url: options.url,
      method: options.method,
      update: options.elementContent
    },
    options.ajaxOptions
  )

  const callbacksSuccess = [
    {
      priority: 1,
      callback: function (data, textStatus, jqXHR) {
        openModal(options)
      }
    }
  ]
  if (optionsResolver.isNotBlank(ajaxOptions.onSuccess)) {
    callbacksSuccess.push(ajaxOptions.onSuccess)
  }
  ajaxOptions.onSuccess = callbacksSuccess

  return ajax.sendRequest(ajaxOptions)
}

export function closeModal (element) {
  getEngine().closeModal(element)
}
