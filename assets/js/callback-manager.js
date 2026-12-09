/*
 * This file is part of the EcommitCrudBundle package.
 *
 * (c) E-commit <contact@e-commit.fr>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

// Object without prototype: native property names ("constructor", "sort"...) are not registered callbacks
const createRegistry = () => Object.create(null)

const ENGINE_KEY = Symbol.for('ecommit.crudbundle.callbackengine')
const globalSymbols = Object.getOwnPropertySymbols(globalThis)
if (globalSymbols.indexOf(ENGINE_KEY) === -1) {
  globalThis[ENGINE_KEY] = createRegistry()
}

export function registerCallback (name, callback) {
  if (typeof name !== 'string' && !(name instanceof String)) {
    console.error('Bad name')
  }
  if (!(callback instanceof Function)) {
    console.error('Invalid callback ' + name)
  }

  globalThis[ENGINE_KEY][name] = callback
}

export function isCallbackRegistered (name) {
  if (typeof name !== 'string' && !(name instanceof String)) {
    console.error('Bad name')
  }

  return (undefined !== globalThis[ENGINE_KEY][name])
}

export function getRegisteredCallback (name) {
  if (!isCallbackRegistered(name)) {
    console.error('Callback not found: ' + name)

    return null
  }

  return globalThis[ENGINE_KEY][name]
}

export function clear () {
  globalThis[ENGINE_KEY] = createRegistry()
}
