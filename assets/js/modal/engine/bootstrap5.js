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

// Listeners of the callbacks waiting for each modal element
const pendingListeners = new WeakMap()

// "hide" event of each modal element being closed, until its "hidden" event (closing in progress if not cancelled).
// On document: also for the modals opened or closed without this engine (e.g. data-bs-dismiss)
const hideEvents = new WeakMap()
document.addEventListener('hide.bs.modal', (event) => hideEvents.set(event.target, event))
document.addEventListener('hidden.bs.modal', (event) => hideEvents.delete(event.target))

export function openModal (options) {
  const element = getElement(options.element)

  // Only the callbacks of the last call are kept (modal reopened before being closed, or opening cancelled)
  removePendingListeners(element)
  // Before getOrCreateInstance: without instance (e.g. disposed during the closing), no "hidden" event will come
  const closing = isClosing(element)
  // Same instance for each call: a second instance would add a second backdrop, never removed
  const modal = Modal.getOrCreateInstance(element, {
    focus: true
  })
  const listeners = {
    shown: () => runCallback(options.onOpen, element),
    hide: (event) => {
      // After the other listeners of the event, which can cancel the closing (e.g. confirmation asked to the user)
      queueMicrotask(() => {
        if (event.defaultPrevented) {
          return // Closing cancelled: the listener is kept, onClose will be run at the real closing
        }
        if (pendingListeners.get(element) === listeners) { // Otherwise, already removed by a new call of openModal
          removePendingListeners(element)
        }
        runCallback(options.onClose, element)
      })
    },
    hidden: () => {
      hideEvents.delete(element)
      show(element, modal, listeners, options)
    }
  }
  pendingListeners.set(element, listeners)
  element.addEventListener('hide.bs.modal', listeners.hide)

  if (closing) {
    // Modal reopened while it is being closed: Bootstrap would ignore show() until the end of the closing animation
    element.addEventListener('hidden.bs.modal', listeners.hidden, { once: true })

    return
  }
  show(element, modal, listeners, options)
}

export function closeModal (element) {
  element = getElement(element)
  if (isClosing(element)) {
    // Already being closed (Bootstrap would ignore hide()): cancels the reopening waiting for the end of the closing
    removePendingListeners(element)

    return
  }
  const modal = Modal.getInstance(element)
  if (modal) {
    modal.hide()
  }
}

function removePendingListeners (element) {
  const listeners = pendingListeners.get(element)
  if (listeners) {
    element.removeEventListener('shown.bs.modal', listeners.shown)
    element.removeEventListener('hide.bs.modal', listeners.hide)
    element.removeEventListener('hidden.bs.modal', listeners.hidden)
    pendingListeners.delete(element)
  }
}

function show (element, modal, listeners, options) {
  if (element.classList.contains('show')) {
    // Modal already open (e.g. remote modal reopened from its own content): Bootstrap would ignore show()
    runCallback(options.onOpen, element)

    return
  }
  element.addEventListener('shown.bs.modal', listeners.shown, { once: true })
  modal.show()
}

function isClosing (element) {
  const hideEvent = hideEvents.get(element)

  return hideEvent !== undefined && !hideEvent.defaultPrevented && Modal.getInstance(element) !== null
}
