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

export function openModal (options) {
  const element = getElement(options.element)

  // Only the callbacks of the last call are kept (modal reopened before being closed, or opening cancelled)
  removePendingListeners(element)
  const listeners = {
    shown: () => runCallback(options.onOpen, element),
    hide: () => {
      removePendingListeners(element)
      runCallback(options.onClose, element)
    }
  }
  pendingListeners.set(element, listeners)
  element.addEventListener('hide.bs.modal', listeners.hide, { once: true })

  // Same instance for each call: a second instance would add a second backdrop, never removed
  const modal = Modal.getOrCreateInstance(element, {
    focus: true
  })
  if (element.classList.contains('show')) {
    // Modal already open (e.g. remote modal reopened from its own content): Bootstrap would ignore show()
    runCallback(options.onOpen, element)

    return
  }
  element.addEventListener('shown.bs.modal', listeners.shown, { once: true })
  modal.show()
}

export function closeModal (element) {
  const modal = Modal.getInstance(getElement(element))
  if (modal) {
    modal.hide()
  }
}

function removePendingListeners (element) {
  const listeners = pendingListeners.get(element)
  if (listeners) {
    element.removeEventListener('shown.bs.modal', listeners.shown)
    element.removeEventListener('hide.bs.modal', listeners.hide)
    pendingListeners.delete(element)
  }
}
