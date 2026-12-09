/*
 * This file is part of the EcommitCrudBundle package.
 *
 * (c) E-commit <contact@e-commit.fr>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

const listeners = []

/**
 * Same as $(document).on(type, [selector], listener) with jQuery
 */
export function on (type, selectorOrListener, listener = null) {
  const selector = listener ? selectorOrListener : null
  const callback = listener || selectorOrListener
  const wrapper = function (event) {
    if (selector === null || (event.target instanceof Element && event.target.closest(selector))) {
      callback(event)
    }
  }

  document.addEventListener(type, wrapper)
  listeners.push({ type, selector, wrapper })
}

/**
 * Same as $(document).off(type, [selector]) with jQuery
 */
export function off (type, selector = null) {
  for (let i = listeners.length - 1; i >= 0; i--) {
    if (listeners[i].type === type && (selector === null || listeners[i].selector === selector)) {
      document.removeEventListener(type, listeners[i].wrapper)
      listeners.splice(i, 1)
    }
  }
}

/**
 * Object with the same API as a jQuery object (used to test the compatibility with jQuery)
 */
export function fakeJQuery (selector) {
  return {
    jquery: 'fake',
    get: function (index) {
      return (index === 0) ? document.querySelector(selector) : undefined
    }
  }
}
