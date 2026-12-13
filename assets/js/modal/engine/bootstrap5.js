/*
 * This file is part of the EcommitCrudBundle package.
 *
 * (c) E-commit <contact@e-commit.fr>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

import { Modal } from 'bootstrap'
import runCallback from '../../callback.js'
import { getElement } from '../../options-resolver.js'

// The last call (openModal or closeModal) wins. Bootstrap ignores show() and hide() while the modal is animated (opening
// or closing): the call is then applied at the end of the animation. Only the callbacks of the last call of openModal
// are run: onOpen when the modal is open, onClose when its closing starts (once the listeners of "hide.bs.modal", which
// can cancel it, have run; without animation, also after the listeners of "hidden.bs.modal").
// Not supported: jQuery handlers of the modal events that open or close the modal, or stop the propagation.

const EVENTS = ['show.bs.modal', 'shown.bs.modal', 'hide.bs.modal', 'hidden.bs.modal']

// Last event of each modal (also opened or closed without this engine). Capture phase: before the listeners of the
// application, which can stop the propagation
const lastEvents = new WeakMap()
const track = (event) => lastEvents.set(event.target, event)
EVENTS.forEach((type) => document.addEventListener(type, track, true))

// For each modal used by this engine: request waiting for the end of the animation ("open" or "close"), options of the
// last call of openModal (onOpen not run yet), onClose of the current opening, and "hide.bs.modal" event of the closing
// whose onClose is not run yet
const states = new WeakMap()

export function openModal (options) {
  addRequest(options.element, 'open', options)
}

export function closeModal (element) {
  addRequest(element, 'close', null)
}

function addRequest (selector, request, options) {
  const element = getElement(selector)
  if (!element) {
    console.error('Modal not found: ' + selector)

    return
  }
  const state = getState(element)
  if (request === 'open' || state.request === 'open') {
    state.options = options // closeModal: cancels an opening not started yet
  }
  // Nothing to wait for if the modal is already being opened (or closed)
  state.request = getAnimation(element) === (request === 'open' ? 'show.bs.modal' : 'hide.bs.modal') ? null : request
  update(element, state)
}

function getState (element) {
  let state = states.get(element)
  if (!state) {
    state = { request: null, options: null, onClose: null, hideEvent: null }
    states.set(element, state)
    // Capture phase (see above). The events of the nested modals are ignored
    EVENTS.forEach((type) => element.addEventListener(type, (event) => {
      if (event.target !== element) {
        return
      }
      track(event) // Also when the modal is outside the document
      queueMicrotask(() => update(element, state)) // After the listeners of the event (also if a callback throws an error)
      if (type === 'hide.bs.modal') {
        runOnClose(element, state) // Previous closing (its event is over)
        state.hideEvent = event
      } else if (type === 'shown.bs.modal' && state.options) {
        runOnOpen(element, state) // Before the listeners of the application, which can close the modal
      }
    }, true))
  }

  return state
}

// Runs the callbacks due, and applies the request if the modal is not animated
function update (element, state) {
  runOnClose(element, state)
  if (state.request && !getAnimation(element)) {
    const request = state.request
    state.request = null
    if (request === 'open') {
      // Instance created without configuration: the data-bs-* attributes of the modal are kept (e.g. data-bs-focus)
      Modal.getOrCreateInstance(element).show()
    } else if (Modal.getInstance(element)) {
      Modal.getInstance(element).hide()
    }
    runOnClose(element, state) // Closing started: onClose before closeModal returns
  }
  if (state.options && !state.request && !getAnimation(element)) {
    if (element.classList.contains('show')) {
      runOnOpen(element, state) // Already open: show() ignored by Bootstrap
    } else {
      state.options = null // Opening cancelled by a listener of "show.bs.modal"
    }
  }
}

// "show.bs.modal" or "hide.bs.modal" while the modal is being opened or closed (until "shown.bs.modal" or
// "hidden.bs.modal"), null otherwise
function getAnimation (element) {
  const event = lastEvents.get(element)
  if (!event || event.defaultPrevented || !Modal.getInstance(element)) {
    return null // Without instance (e.g. disposed): no end event
  }

  return event.type === 'show.bs.modal' || event.type === 'hide.bs.modal' ? event.type : null
}

function runOnOpen (element, state) {
  runOnClose(element, state) // Previous closing first
  const options = state.options
  state.options = null
  state.onClose = options.onClose
  runCallback(options.onOpen, element)
}

function runOnClose (element, state) {
  const event = state.hideEvent
  if (!event || event.eventPhase !== Event.NONE) {
    return // No closing, or listeners of "hide.bs.modal" not all run
  }
  state.hideEvent = null
  if (!event.defaultPrevented && state.onClose) {
    const onClose = state.onClose
    state.onClose = null
    runCallback(onClose, element)
  }
}
