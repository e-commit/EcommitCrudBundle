/*
 * This file is part of the EcommitCrudBundle package.
 *
 * (c) E-commit <contact@e-commit.fr>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

import * as callbackManager from './callback-manager.js'

export default function (callbacks, ...args) {
  if (undefined === callbacks || callbacks === null) {
    return
  }

  // Single callback (function, name or object {callback, priority}): array of one callback. A value of another type is
  // ignored by addCallbacksToStack
  if (Array !== callbacks.constructor) {
    callbacks = [callbacks]
  }

  const newCallbacks = []
  callbacks.forEach((value) => {
    addCallbacksToStack(value, newCallbacks)
  })

  // Highest priority first. Same priority: order of declaration, as the sort is stable. The comparison must return 0 in
  // this case: otherwise, the order depends on the browser
  newCallbacks.sort((a, b) => parseInt(b.priority, 10) - parseInt(a.priority, 10))

  newCallbacks.forEach((value) => {
    processCallback(value.callback, args)
  })
}

function addCallbacksToStack (value, stack) {
  if (typeof value === 'string' || value instanceof String || value instanceof Function) {
    stack.push({
      callback: value,
      priority: 0
    })
  } else if (Array === value.constructor) {
    value.forEach((subValue) => {
      addCallbacksToStack(subValue, stack)
    })
  } else if (undefined !== value.callback) {
    stack.push({
      callback: value.callback,
      priority: (value.priority !== undefined) ? value.priority : 0
    })
  }
}

function processCallback (subject, args) {
  if (subject instanceof Function) {
    subject(...args)

    return
  }

  if (typeof subject !== 'string' && !(subject instanceof String)) {
    return
  }

  subject = callbackManager.getRegisteredCallback(subject)
  if (subject) {
    subject(...args)
  }
}
