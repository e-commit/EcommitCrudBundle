/*
 * This file is part of the EcommitCrudBundle package.
 *
 * (c) E-commit <contact@e-commit.fr>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

import { describe, expect, it, vi } from 'vitest'
import runCallback from '@e-commit/crud-bundle/js/callback.js'
import * as callbackManager from '@e-commit/crud-bundle/js/callback-manager.js'

describe('Test callback', function () {
  it('Test callback with function', function () {
    const callback = vi.fn()

    runCallback(function (arg) {
      callback(arg)
    }, 2)

    expect(callback).toHaveBeenCalledWith(2)
  })

  it('Test callback with string', function () {
    const myCallback = vi.fn()
    callbackManager.registerCallback('my_callback', function (arg) {
      myCallback(arg)
    })

    runCallback('my_callback', 3)

    expect(myCallback).toHaveBeenCalledWith(3)
    callbackManager.clear()
  })

  it('Test callback with string - Callback not registered', function () {
    vi.spyOn(window.console, 'error').mockImplementation(() => {})
    runCallback('my_callback_never_registered', 3)
    expect(window.console.error).toHaveBeenCalledWith('Callback not found: my_callback_never_registered')
  })

  it('Test callback with sub array', function () {
    const callback1 = vi.fn()
    const callback2 = vi.fn()
    const callback3 = vi.fn()
    const callback4 = vi.fn()
    const callback5 = vi.fn()

    runCallback([
      function () {
        callback1()
      },
      [
        [
          function () {
            callback2()
          },
          function () {
            callback3()
          }
        ],
        function () {
          callback4()
        }
      ],
      function () {
        callback5()
      }
    ])

    expect(callback1).toHaveBeenCalledTimes(1)
    expect(callback2).toHaveBeenCalledTimes(1)
    expect(callback3).toHaveBeenCalledTimes(1)
    expect(callback4).toHaveBeenCalledTimes(1)
    expect(callback5).toHaveBeenCalledTimes(1)
  })

  it('Test callback with priorities', function () {
    const callback1 = vi.fn()
    const callback2 = vi.fn()
    const callback3 = vi.fn()
    const callback4 = vi.fn()
    const callback5 = vi.fn()

    callbackManager.registerCallback('my_callback3', function (arg) {
      callback3(arg)
    })
    callbackManager.registerCallback('my_callback4', function (arg) {
      callback4(arg)
    })
    callbackManager.registerCallback('my_callback5', function (arg) {
      callback5(arg)
    })

    runCallback([
      // Called third
      function (arg) {
        callback1(arg)
      },
      // Called first
      {
        priority: '99',
        callback: function (arg) {
          callback2(arg)
        }
      },
      // Called second
      {
        priority: 10,
        callback: 'my_callback3'
      },
      // Called fourth
      {
        callback: 'my_callback4'
      },
      // Called in fifth
      'my_callback5'
    ], 'myValue')

    expect(callback1).toHaveBeenCalledTimes(1)
    expect(callback2).toHaveBeenCalledTimes(1)
    expect(callback3).toHaveBeenCalledTimes(1)
    expect(callback4).toHaveBeenCalledTimes(1)
    expect(callback5).toHaveBeenCalledTimes(1)

    expect(callback1).toHaveBeenCalledWith('myValue')
    expect(callback2).toHaveBeenCalledWith('myValue')

    expect(callback2).toHaveBeenCalledBefore(callback3)
    expect(callback3).toHaveBeenCalledBefore(callback1)
    expect(callback1).toHaveBeenCalledBefore(callback4)
    expect(callback4).toHaveBeenCalledBefore(callback5)

    callbackManager.clear()
  })

  it('Test single callback with object', function () {
    const callback = vi.fn()

    runCallback({
      priority: 10,
      callback: function (arg) {
        callback(arg)
      }
    }, 2)
    runCallback({ priority: 10 }, 3) // Without callback: ignored

    expect(callback).toHaveBeenCalledTimes(1)
    expect(callback).toHaveBeenCalledWith(2)
  })

  it('Test callback with many arguments', function () {
    const callback = vi.fn()

    runCallback(function (arg1, arg2) {
      callback(arg1, arg2)
    }, 2, 4)

    expect(callback).toHaveBeenCalledWith(2, 4)
  })
})
