/*
 * This file is part of the EcommitCrudBundle package.
 *
 * (c) E-commit <contact@e-commit.fr>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

import { afterEach, describe, expect, it, vi } from 'vitest'
import * as callbackManager from '@e-commit/crud-bundle/js/callback-manager.js'

describe('Test callback manager', function () {
  afterEach(function () {
    callbackManager.clear()
  })

  it('Test registerCallback with invalid name', function () {
    vi.spyOn(window.console, 'error').mockImplementation(() => {})
    callbackManager.registerCallback(function () {}, function () {})
    expect(window.console.error).toHaveBeenCalledWith('Bad name')
  })

  it('Test registerCallback with null name', function () {
    vi.spyOn(window.console, 'error').mockImplementation(() => {})
    callbackManager.registerCallback(null, function () {})
    expect(window.console.error).toHaveBeenCalledWith('Bad name')
  })

  it('Test registerCallback with invalid callback', function () {
    vi.spyOn(window.console, 'error').mockImplementation(() => {})
    callbackManager.registerCallback('my_callback', 'callback')
    expect(window.console.error).toHaveBeenCalledWith('Invalid callback my_callback')
  })

  it('Test registerCallback with null callback', function () {
    vi.spyOn(window.console, 'error').mockImplementation(() => {})
    callbackManager.registerCallback('my_callback', null)
    expect(window.console.error).toHaveBeenCalledWith('Invalid callback my_callback')
  })

  it('Test isCallbackRegistered with invalid name', function () {
    vi.spyOn(window.console, 'error').mockImplementation(() => {})
    callbackManager.isCallbackRegistered(function () {})
    expect(window.console.error).toHaveBeenCalledWith('Bad name')
  })

  it('Test isCallbackRegistered with null name', function () {
    vi.spyOn(window.console, 'error').mockImplementation(() => {})
    callbackManager.isCallbackRegistered(null)
    expect(window.console.error).toHaveBeenCalledWith('Bad name')
  })

  it('Test isCallbackRegistered with found callback', function () {
    callbackManager.registerCallback('my_callback', function () {})
    expect(callbackManager.isCallbackRegistered('my_callback')).toBe(true)
  })

  it('Test isCallbackRegistered with not found callback', function () {
    expect(callbackManager.isCallbackRegistered('my_callback')).toBe(false)
  })

  it('Test getRegisteredCallback with invalid name', function () {
    vi.spyOn(window.console, 'error').mockImplementation(() => {})
    callbackManager.getRegisteredCallback(function () {})
    expect(window.console.error).toHaveBeenCalledWith('Bad name')
  })

  it('Test getRegisteredCallback with null name', function () {
    vi.spyOn(window.console, 'error').mockImplementation(() => {})
    callbackManager.getRegisteredCallback(null)
    expect(window.console.error).toHaveBeenCalledWith('Bad name')
  })

  it('Test getRegisteredCallback with found callback', function () {
    callbackManager.registerCallback('my_callback', function () {})
    const callback = callbackManager.getRegisteredCallback('my_callback')
    expect(callback).toBeInstanceOf(Function)
  })

  it('Test getRegisteredCallback with not found callback', function () {
    vi.spyOn(window.console, 'error').mockImplementation(() => {})
    const callback = callbackManager.getRegisteredCallback('my_callback')
    expect(window.console.error).toHaveBeenCalledWith('Callback not found: my_callback')
    expect(callback).toBeNull()
  })

  ;['constructor', 'sort', 'length', 'toString', '__proto__'].forEach((name) => {
    it('Test native property name: ' + name, function () {
      vi.spyOn(window.console, 'error').mockImplementation(() => {})
      expect(callbackManager.isCallbackRegistered(name)).toBe(false)
      expect(callbackManager.getRegisteredCallback(name)).toBeNull()
      expect(window.console.error).toHaveBeenCalledWith('Callback not found: ' + name)

      const callback = function () {}
      callbackManager.registerCallback(name, callback)
      expect(callbackManager.getRegisteredCallback(name)).toBe(callback)
    })
  })

  it('Test clear', function () {
    callbackManager.registerCallback('my_callback', function () {})
    expect(callbackManager.getRegisteredCallback('my_callback')).toBeInstanceOf(Function)

    callbackManager.clear()

    vi.spyOn(window.console, 'error').mockImplementation(() => {})
    const callback = callbackManager.getRegisteredCallback('my_callback')
    expect(window.console.error).toHaveBeenCalledWith('Callback not found: my_callback')
    expect(callback).toBeNull()
  })
})
