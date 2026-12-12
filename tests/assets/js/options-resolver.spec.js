/*
 * This file is part of the EcommitCrudBundle package.
 *
 * (c) E-commit <contact@e-commit.fr>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

import { afterEach, beforeEach, describe, expect, it } from 'vitest'
import * as optionsRevolser from '@e-commit/crud-bundle/js/options-resolver.js'
import { fakeJQuery } from './dom.js'

describe('Test options-resolver.resolve', function () {
  const defaultOptions = {
    var1: 'hello',
    var2: null,
    var3: true,
    var4: 1,
    var5: 'world',
    var6: null
  }

  it('Empty options', function () {
    expect(optionsRevolser.resolve(defaultOptions, {})).toEqual(defaultOptions)
  })

  it('Options with values', function () {
    const options = {
      var3: null,
      var5: 'world',
      var6: 'hello',
      var7: 'extra',
      var8: null
    }

    const expected = {
      var1: 'hello',
      var2: null,
      var3: null,
      var4: 1,
      var5: 'world',
      var6: 'hello',
      var7: 'extra',
      var8: null
    }

    expect(optionsRevolser.resolve(defaultOptions, options)).toEqual(expected)
  })

  it('Options with undefined values: ignored, and the options object is not modified', function () {
    const options = {
      var1: undefined,
      var7: 'extra'
    }

    expect(optionsRevolser.resolve(defaultOptions, options)).toEqual({ ...defaultOptions, var7: 'extra' }) // Default value of var1 kept
    expect(Object.keys(options)).toEqual(['var1', 'var7'])
  })
})

describe('Test options-resolver.getDataAttributes', function () {
  afterEach(function () {
    document.querySelectorAll('.html-test').forEach((element) => element.remove())
  })

  it('Element doesn\'t exist', function () {
    expect(optionsRevolser.getDataAttributes('#badId', 'myPrefix')).toEqual({})
  })

  it('Element exists', function () {
    document.body.insertAdjacentHTML('beforeend', '<div id="myDiv" class="html-test" data-my-prefix-var1="value1" data-badprefix="1" data-my-prefix-var2="value2"></div>')

    const expected = {
      var1: 'value1',
      var2: 'value2'
    }

    expect(optionsRevolser.getDataAttributes('#myDiv', 'myPrefix')).toEqual(expected)
  })

  it('Element without attribute', function () {
    document.body.insertAdjacentHTML('beforeend', '<div id="myDiv" class="html-test"></div>')

    expect(optionsRevolser.getDataAttributes('#myDiv', 'myPrefix')).toEqual({})
  })

  it('Element with different data types', function () {
    document.body.insertAdjacentHTML('beforeend', '<div id="myDiv" class="html-test" data-my-prefix-var1="value1" data-badprefix="1" data-my-prefix-var2="16" data-my-prefix-var3="falSe" data-my-prefix-var4="[8]" data-my-prefix-var5="{&quot;result&quot;:true, &quot;count&quot;:100}" data-my-prefix-var6="trUe" data-my-prefix-var7="[a" data-my-prefix-var8="" data-my-prefix-var9="0" data-my-prefix-var10="007" data-my-prefix-var11="12345678901234567890"></div>')

    const expected = {
      var1: 'value1',
      var2: 16,
      var3: false,
      var4: [8],
      var5: {
        result: true,
        count: 100
      },
      var6: true,
      var7: '[a',
      var8: null,
      var9: 0,
      var10: '007', // Leading zero: text
      var11: '12345678901234567890' // Beyond Number.MAX_SAFE_INTEGER: text
    }

    expect(optionsRevolser.getDataAttributes('#myDiv', 'myPrefix')).toEqual(expected)
  })

  it('Element with Element', function () {
    document.body.insertAdjacentHTML('beforeend', '<div id="myDiv" class="html-test" data-my-prefix-var1="value1"></div>')
    const element = document.querySelector('#myDiv')

    expect(optionsRevolser.getDataAttributes(element, 'myPrefix')).toEqual({ var1: 'value1' })
  })

  it('Element with jQuery object', function () {
    document.body.insertAdjacentHTML('beforeend', '<div id="myDiv" class="html-test" data-my-prefix-var1="value1"></div>')
    const element = fakeJQuery('#myDiv')

    expect(optionsRevolser.getDataAttributes(element, 'myPrefix')).toEqual({ var1: 'value1' })
  })
})

describe('Test options-resolver.isNotBlank', function () {
  it('Undefined is blank', function () {
    expect(optionsRevolser.isNotBlank(undefined)).toBe(false)
  })

  it('Null is blank', function () {
    expect(optionsRevolser.isNotBlank(null)).toBe(false)
  })

  it('Empty string is blank', function () {
    expect(optionsRevolser.isNotBlank('')).toBe(false)
  })

  it('String is not blank', function () {
    expect(optionsRevolser.isNotBlank('string')).toBe(true)
  })

  it('Int is not blank', function () {
    expect(optionsRevolser.isNotBlank(8)).toBe(true)
  })

  it('Empty array is blank', function () {
    expect(optionsRevolser.isNotBlank([])).toBe(false)
  })

  it('Array is not blank', function () {
    expect(optionsRevolser.isNotBlank(['val'])).toBe(true)
  })

  it('Function without parameter is not blank', function () {
    expect(optionsRevolser.isNotBlank(() => {})).toBe(true)
    expect(optionsRevolser.isNotBlank(function () {})).toBe(true)
    expect(optionsRevolser.isNotBlank((...args) => {})).toBe(true)
    expect(optionsRevolser.isNotBlank((a = 1) => {})).toBe(true)
  })

  it('Function with parameter is not blank', function () {
    expect(optionsRevolser.isNotBlank((a) => {})).toBe(true)
  })

  it('Element is not blank, even without children', function () {
    // "length" of a <select> or a <form> is its number of options or fields
    expect(optionsRevolser.isNotBlank(document.createElement('select'))).toBe(true)
    expect(optionsRevolser.isNotBlank(document.createElement('form'))).toBe(true)
    expect(optionsRevolser.isNotBlank(document.createElement('div'))).toBe(true)
  })
})

describe('Test options-resolver.getElement', function () {
  beforeEach(function () {
    document.body.insertAdjacentHTML('beforeend', '<div id="container" class="html-test"><div id="myDiv1" class="myDiv"></div><div id="myDiv2" class="myDiv"></div></div>')
  })

  afterEach(function () {
    document.querySelectorAll('.html-test').forEach((element) => element.remove())
  })

  it('Test with null', function () {
    const result = optionsRevolser.getElement(null)

    expect(result).toBeNull()
  })

  it('Test with string - found', function () {
    const result = optionsRevolser.getElement('#myDiv1')

    expect(result).toBeInstanceOf(Element)
    expect(result.getAttribute('id')).toEqual('myDiv1')
  })

  it('Test with string - found (multiple)', function () {
    const result = optionsRevolser.getElement('.myDiv')

    expect(result).toBeInstanceOf(Element)
    expect(result.getAttribute('id')).toEqual('myDiv1')
  })

  it('Test with string - not found', function () {
    const result = optionsRevolser.getElement('#myDiv3')

    expect(result).toBeNull()
  })

  it('Test with element', function () {
    const element = document.querySelector('#myDiv1')
    const result = optionsRevolser.getElement(element)

    expect(result).toBeInstanceOf(Element)
    expect(result.getAttribute('id')).toEqual('myDiv1')
    expect(result).toBe(element)
  })

  it('Test with fake jQuery', function () {
    const object = {
      get: function (index) {
        if (index === 0) {
          return document.querySelector('#myDiv1')
        }

        return undefined
      },
      jquery: 'fake'
    }
    const result = optionsRevolser.getElement(object)

    expect(result).toBeInstanceOf(Element)
    expect(result.getAttribute('id')).toEqual('myDiv1')
  })

  it('Test with fake empty jQuery', function () {
    const object = {
      get: function (index) {
        return undefined
      },
      jquery: 'fake'
    }
    const result = optionsRevolser.getElement(object)

    expect(result).toBeNull()
  })

  it('Test with other type', function () {
    const result = optionsRevolser.getElement({})

    expect(result).toBeNull()
  })

  it('Test with undefined', function () {
    const result = optionsRevolser.getElement(undefined)

    expect(result).toBeNull()
  })
})
