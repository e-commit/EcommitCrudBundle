/*
 * This file is part of the EcommitCrudBundle package.
 *
 * (c) E-commit <contact@e-commit.fr>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest'
import * as fetchMock from './fetch-mock.js'
import * as ajax from '@e-commit/crud-bundle/js/ajax.js'
import '@e-commit/crud-bundle/js/ajax.js?second-copy' // Other instance of the module (e.g. two builds on the same page)
import * as callbackManager from '@e-commit/crud-bundle/js/callback-manager.js'
import wait from './wait.js'
import { fakeJQuery, off, on } from './dom.js'

describe('Test Ajax.sendRequest', function () {
  beforeEach(function () {
    fetchMock.install()

    fetchMock.stubRequest(/goodRequest/).andReturn({
      status: 200,
      statusText: 'OK',
      responseText: 'CONTENT'
    })

    fetchMock.stubRequest(/resultJSON/).andReturn({
      status: 200,
      statusText: 'OK',
      responseText: '{"var1": "value1", "var2": "value2"}'
    })

    fetchMock.stubRequest(/badJSON/).andReturn({
      status: 200,
      statusText: 'OK',
      responseText: '{"var1":'
    })

    fetchMock.stubRequest(/resultJavaScript/).andReturn({
      status: 200,
      statusText: 'OK',
      responseText: '<div id="subcontent">BEFORE</div><script>document.getElementById("subcontent").innerHTML="AFTER"</script>'
    })

    fetchMock.stubRequest(/error404/).andReturn({
      status: 404,
      statusText: 'Not Found',
      responseText: 'Page not found !'
    })

    fetchMock.stubRequest(/failure/).andError()
  })

  afterEach(function () {
    fetchMock.uninstall()
    document.querySelectorAll('.html-test').forEach((element) => element.remove())
    callbackManager.clear()
    off('ec-crud-ajax-success')
    off('ec-crud-ajax-error')
    off('ec-crud-ajax-complete')
  })

  it('Send request', async function () {
    const callbackSuccess = vi.fn()
    const callbackError = vi.fn()
    const callbackComplete = vi.fn()
    const callbackCatch = vi.fn()
    const eventSuccess = vi.fn()
    const eventError = vi.fn()
    const eventComplete = vi.fn()

    on('ec-crud-ajax-success', function (event) {
      expect(event.detail.data).toEqual('CONTENT')
      expect(event.detail.response).toBeInstanceOf(Response)
      eventSuccess()
    })
    on('ec-crud-ajax-error', function (event) {
      eventError()
    })
    on('ec-crud-ajax-complete', function (event) {
      expect(event.detail.statusText).toEqual('OK')
      expect(event.detail.response).toBeInstanceOf(Response)
      eventComplete()
    })

    const promise = ajax.sendRequest({
      url: '/goodRequest',
      onComplete: function (statusText, response) {
        expect(statusText).toEqual('OK')
        expect(response).toBeInstanceOf(Response)
        callbackComplete()
      },
      onSuccess: function (data, response) {
        expect(data).toEqual('CONTENT')
        expect(response).toBeInstanceOf(Response)
        callbackSuccess()
      },
      onError: function (statusText, response) {
        callbackError()
      }
    }).catch(() => {
      callbackCatch()
    })
    expect(promise).toBeInstanceOf(Promise)

    const response = await promise

    expect(response).toBeInstanceOf(Response)
    expect(fetchMock.requests.mostRecent().url).toMatch('/goodRequest')
    expect(fetchMock.requests.mostRecent().method).toBe('POST')
    expect(callbackSuccess).toHaveBeenCalledBefore(callbackComplete)
    expect(callbackError).not.toHaveBeenCalled()
    expect(callbackComplete).toHaveBeenCalled()
    expect(callbackCatch).not.toHaveBeenCalled()
    expect(eventSuccess).toHaveBeenCalledBefore(eventComplete)
    expect(eventError).not.toHaveBeenCalled()
    expect(eventComplete).toHaveBeenCalled()
  })

  it('Send bad request', async function () {
    const callbackSuccess = vi.fn()
    const callbackError = vi.fn()
    const callbackComplete = vi.fn()
    const callbackCatch = vi.fn()
    const eventSuccess = vi.fn()
    const eventError = vi.fn()
    const eventComplete = vi.fn()

    on('ec-crud-ajax-success', function (event) {
      eventSuccess()
    })
    on('ec-crud-ajax-error', function (event) {
      expect(event.detail.statusText).toEqual('Not Found')
      expect(event.detail.response).toBeInstanceOf(Response)
      eventError()
    })
    on('ec-crud-ajax-complete', function (event) {
      expect(event.detail.statusText).toEqual('Not Found')
      expect(event.detail.response).toBeInstanceOf(Response)
      eventComplete()
    })

    const promise = ajax.sendRequest({
      url: '/error404',
      onComplete: function (statusText, response) {
        expect(statusText).toEqual('Not Found')
        expect(response).toBeInstanceOf(Response)
        callbackComplete()
      },
      onSuccess: function (data, response) {
        callbackSuccess()
      },
      onError: function (statusText, response) {
        expect(statusText).toEqual('Not Found')
        expect(response).toBeInstanceOf(Response)
        callbackError()
      }
    }).catch(() => {
      callbackCatch()
    })
    expect(promise).toBeInstanceOf(Promise)

    const response = await promise

    expect(response).toBeInstanceOf(Response)
    expect(fetchMock.requests.mostRecent().url).toMatch('/error404')
    expect(callbackSuccess).not.toHaveBeenCalled()
    expect(callbackError).toHaveBeenCalledBefore(callbackComplete)
    expect(callbackComplete).toHaveBeenCalled()
    expect(callbackCatch).not.toHaveBeenCalled()
    expect(eventSuccess).not.toHaveBeenCalled()
    expect(eventError).toHaveBeenCalledBefore(eventComplete)
    expect(eventComplete).toHaveBeenCalled()
  })

  it('Send bad request with successfulResponseRequired', async function () {
    const callbackSuccess = vi.fn()
    const callbackError = vi.fn()
    const callbackComplete = vi.fn()
    const callbackCatch = vi.fn()
    const eventSuccess = vi.fn()
    const eventError = vi.fn()
    const eventComplete = vi.fn()

    on('ec-crud-ajax-success', function (event) {
      eventSuccess()
    })
    on('ec-crud-ajax-error', function (event) {
      expect(event.detail.statusText).toEqual('Not Found')
      expect(event.detail.response).toBeInstanceOf(Response)
      eventError()
    })
    on('ec-crud-ajax-complete', function (event) {
      expect(event.detail.statusText).toEqual('Not Found')
      expect(event.detail.response).toBeInstanceOf(Response)
      eventComplete()
    })

    const promise = ajax.sendRequest({
      url: '/error404',
      successfulResponseRequired: true,
      onComplete: function (statusText, response) {
        expect(statusText).toEqual('Not Found')
        expect(response).toBeInstanceOf(Response)
        callbackComplete()
      },
      onSuccess: function (data, response) {
        callbackSuccess()
      },
      onError: function (statusText, response) {
        expect(statusText).toEqual('Not Found')
        expect(response).toBeInstanceOf(Response)
        callbackError()
      }
    }).catch(error => {
      expect(error).toBeInstanceOf(Error)
      expect(error.message).toEqual('The response is not successful: Not Found')
      callbackCatch()
    })
    expect(promise).toBeInstanceOf(Promise)

    const response = await promise

    expect(response).toBeUndefined()
    expect(fetchMock.requests.mostRecent().url).toMatch('/error404')
    expect(callbackSuccess).not.toHaveBeenCalled()
    expect(callbackError).toHaveBeenCalledBefore(callbackComplete)
    expect(callbackComplete).toHaveBeenCalled()
    expect(callbackCatch).toHaveBeenCalled()
    expect(eventSuccess).not.toHaveBeenCalled()
    expect(eventError).toHaveBeenCalledBefore(eventComplete)
    expect(eventComplete).toHaveBeenCalled()
  })

  it('Send bad request with fetch error', async function () {
    const callbackSuccess = vi.fn()
    const callbackError = vi.fn()
    const callbackComplete = vi.fn()
    const callbackCatch = vi.fn()
    const eventSuccess = vi.fn()
    const eventError = vi.fn()
    const eventComplete = vi.fn()

    on('ec-crud-ajax-success', function (event) {
      eventSuccess()
    })
    on('ec-crud-ajax-error', function (event) {
      expect(event.detail.statusText).toMatch(/Error during query execution:.+failed/)
      expect(event.detail.response).toBeNull()
      eventError()
    })
    on('ec-crud-ajax-complete', function (event) {
      expect(event.detail.statusText).toMatch(/Error during query execution:.+failed/)
      expect(event.detail.response).toBeNull()
      eventComplete()
    })

    const promise = ajax.sendRequest({
      url: '/failure',
      onComplete: function (statusText, response) {
        expect(statusText).toMatch('failed')
        expect(response).toBeNull()
        callbackComplete()
      },
      onSuccess: function (data, response) {
        callbackSuccess()
      },
      onError: function (statusText, response) {
        expect(statusText).toMatch(/Error during query execution:.+failed/)
        expect(response).toBeNull()
        callbackError()
      }
    }).catch(error => {
      expect(error).toMatch(/Error during query execution:.+failed/)
      callbackCatch()
    })
    expect(promise).toBeInstanceOf(Promise)

    const response = await promise

    expect(response).toBeUndefined()
    expect(fetchMock.requests.mostRecent().url).toMatch('/failure')
    expect(callbackSuccess).not.toHaveBeenCalled()
    expect(callbackError).toHaveBeenCalledBefore(callbackComplete)
    expect(callbackComplete).toHaveBeenCalled()
    expect(callbackCatch).toHaveBeenCalled()
    expect(eventSuccess).not.toHaveBeenCalled()
    expect(eventError).toHaveBeenCalledBefore(eventComplete)
    expect(eventComplete).toHaveBeenCalled()
  })

  it('Send request with callback priorities', async function () {
    const callbackSuccess1 = vi.fn()
    const callbackSuccess2 = vi.fn()

    await ajax.sendRequest({
      url: '/goodRequest',
      onSuccess: [
        function (data, response) {
          callbackSuccess1()
        },
        {
          priority: 99,
          callback: function (data, response) {
            callbackSuccess2()
          }
        }
      ]
    })

    expect(callbackSuccess1).toHaveBeenCalled()
    expect(callbackSuccess2).toHaveBeenCalledBefore(callbackSuccess1)
  })

  it('Send request without URL', async function () {
    const callbackSuccess = vi.fn()
    const callbackError = vi.fn()
    const callbackComplete = vi.fn()
    const callbackCatch = vi.fn()

    const promise = ajax.sendRequest({
      onComplete: function (statusText, response) {
        callbackComplete()
      },
      onSuccess: function (data, response) {
        callbackSuccess()
      },
      onError: function (statusText, response) {
        callbackError()
      }
    }).catch(error => {
      expect(error).toBeInstanceOf(TypeError)
      expect(error.message).toEqual('Value required: url')
      callbackCatch()
    })
    expect(promise).toBeInstanceOf(Promise)

    const response = await promise

    expect(response).toBeUndefined()
    expect(fetchMock.requests.mostRecent()).toBeUndefined()
    expect(callbackSuccess).not.toHaveBeenCalled()
    expect(callbackError).not.toHaveBeenCalled()
    expect(callbackComplete).not.toHaveBeenCalled()
    expect(callbackCatch).toHaveBeenCalled()
  })

  it('Send request with string body', async function () {
    const callbackSuccess = vi.fn()
    const callbackError = vi.fn()
    const callbackComplete = vi.fn()
    const callbackCatch = vi.fn()

    const promise = ajax.sendRequest({
      url: '/goodRequest',
      body: 'body-content',
      onComplete: function (statusText, response) {
        callbackComplete()
      },
      onSuccess: function (data, response) {
        callbackSuccess()
      },
      onError: function (statusText, response) {
        callbackError()
      }
    }).catch(() => {
      callbackCatch()
    })
    expect(promise).toBeInstanceOf(Promise)

    const response = await promise

    expect(response).toBeInstanceOf(Response)
    expect(fetchMock.requests.mostRecent().url).toMatch('/goodRequest')
    expect(fetchMock.requests.mostRecent().params).toEqual('body-content')
    expect(callbackSuccess).toHaveBeenCalled()
    expect(callbackError).not.toHaveBeenCalled()
    expect(callbackComplete).toHaveBeenCalled()
    expect(callbackCatch).not.toHaveBeenCalled()
  })

  it('Send request with FormData body', async function () {
    const callbackSuccess = vi.fn()
    const callbackError = vi.fn()
    const callbackComplete = vi.fn()
    const callbackCatch = vi.fn()

    const formData = new FormData()
    formData.append('var1', 'My value 1')
    formData.append('var2[]', 'val2A')
    formData.append('var2[]', 'val2C')

    const promise = ajax.sendRequest({
      url: '/goodRequest',
      body: formData,
      onComplete: function (statusText, response) {
        callbackComplete()
      },
      onSuccess: function (data, response) {
        callbackSuccess()
      },
      onError: function (statusText, response) {
        callbackError()
      }
    }).catch(() => {
      callbackCatch()
    })
    expect(promise).toBeInstanceOf(Promise)

    const response = await promise

    expect(response).toBeInstanceOf(Response)
    expect(fetchMock.requests.mostRecent().url).toMatch('/goodRequest')
    expect(fetchMock.requests.mostRecent().data()).toEqual([['var1', 'My value 1'], ['var2[]', 'val2A'], ['var2[]', 'val2C']])
    expect(callbackSuccess).toHaveBeenCalled()
    expect(callbackError).not.toHaveBeenCalled()
    expect(callbackComplete).toHaveBeenCalled()
    expect(callbackCatch).not.toHaveBeenCalled()
  })

  it('Send request with object body', async function () {
    const callbackSuccess = vi.fn()
    const callbackError = vi.fn()
    const callbackComplete = vi.fn()
    const callbackCatch = vi.fn()
    const file = new File(['file content'], 'file.txt')

    const promise = ajax.sendRequest({
      url: '/goodRequest',
      body: {
        var1: 'My value 1',
        var2: ['val2A', 'val2C'],
        'var[': 'value', // Ignored
        object: {
          property1: 'A',
          property2: ['B', 'C'],
          subObject: {
            property3: 'D'
          }
        },
        file // Added as is (not its properties)
      },
      onComplete: function (statusText, response) {
        callbackComplete()
      },
      onSuccess: function (data, response) {
        callbackSuccess()
      },
      onError: function (statusText, response) {
        callbackError()
      }
    }).catch(() => {
      callbackCatch()
    })
    expect(promise).toBeInstanceOf(Promise)

    const response = await promise

    expect(response).toBeInstanceOf(Response)
    expect(fetchMock.requests.mostRecent().url).toMatch('/goodRequest')
    expect(fetchMock.requests.mostRecent().data()).toEqual([
      ['var1', 'My value 1'],
      ['var2[0]', 'val2A'],
      ['var2[1]', 'val2C'],
      ['object[property1]', 'A'],
      ['object[property2][0]', 'B'],
      ['object[property2][1]', 'C'],
      ['object[subObject][property3]', 'D'],
      ['file', file]
    ])
    expect(callbackSuccess).toHaveBeenCalled()
    expect(callbackError).not.toHaveBeenCalled()
    expect(callbackComplete).toHaveBeenCalled()
    expect(callbackCatch).not.toHaveBeenCalled()
  })

  ;[
    ['URLSearchParams', () => new URLSearchParams('var1=value1')],
    ['Blob', () => new Blob(['content'], { type: 'text/plain' })],
    ['File', () => new File(['content'], 'file.txt')],
    ['ArrayBuffer', () => new ArrayBuffer(8)],
    ['Uint8Array', () => new Uint8Array([1, 2, 3])]
  ].forEach(([type, createBody]) => {
    it('Send request with ' + type + ' body: sent as is', async function () {
      const body = createBody()

      await ajax.sendRequest({
        url: '/goodRequest',
        body
      })

      expect(fetchMock.requests.mostRecent().params).toBe(body)
    })
  })

  it('Send request with bad body', async function () {
    const callbackSuccess = vi.fn()
    const callbackError = vi.fn()
    const callbackComplete = vi.fn()
    const callbackCatch = vi.fn()

    const promise = ajax.sendRequest({
      url: '/goodRequest',
      body: true,
      onComplete: function (statusText, response) {
        callbackComplete()
      },
      onSuccess: function (data, response) {
        callbackSuccess()
      },
      onError: function (statusText, response) {
        callbackError()
      }
    }).catch(error => {
      expect(error).toBeInstanceOf(TypeError)
      expect(error.message).toEqual('Bad type for option "body"')
      callbackCatch()
    })
    expect(promise).toBeInstanceOf(Promise)

    const response = await promise

    expect(response).toBeUndefined()
    expect(fetchMock.requests.mostRecent()).toBeUndefined()
    expect(callbackSuccess).not.toHaveBeenCalled()
    expect(callbackError).not.toHaveBeenCalled()
    expect(callbackComplete).not.toHaveBeenCalled()
    expect(callbackCatch).toHaveBeenCalled()
  })

  it('Send request with query option', async function () {
    const promise = ajax.sendRequest({
      url: '/goodRequest',
      query: {
        // Same example as https://www.php.net/manual/fr/function.http-build-query.php
        user: {
          name: 'Bob Smith',
          age: 47,
          sex: 'M',
          dob: '5/12/1956'
        },
        'var[': 'value', // Ignored
        pastimes: ['golf', 'opera', 'poker', 'rap'],
        children: {
          bobby: {
            age: 12,
            sex: 'M'
          },
          sally: {
            age: 8,
            sex: 'F'
          }
        }
      },
      cache: true
    })
    expect(promise).toBeInstanceOf(Promise)

    const response = await promise

    expect(response).toBeInstanceOf(Response)
    expect(fetchMock.requests.mostRecent().url).toEqual(window.location.origin + '/goodRequest?user%5Bname%5D=Bob+Smith&user%5Bage%5D=47&user%5Bsex%5D=M&user%5Bdob%5D=5%2F12%2F1956&pastimes%5B0%5D=golf&pastimes%5B1%5D=opera&pastimes%5B2%5D=poker&pastimes%5B3%5D=rap&children%5Bbobby%5D%5Bage%5D=12&children%5Bbobby%5D%5Bsex%5D=M&children%5Bsally%5D%5Bage%5D=8&children%5Bsally%5D%5Bsex%5D=F')
  })

  it('Send request with null, undefined and Date values in query and body objects', async function () {
    const values = {
      a: undefined,
      b: null,
      c: 'x',
      d: new Date(Date.UTC(2026, 11, 13, 9, 0, 0)),
      e: new Date('invalid'),
      f: { g: null }
    }

    await ajax.sendRequest({
      url: '/goodRequest',
      method: 'POST',
      query: values,
      body: values,
      cache: true
    })

    // null and undefined: empty value (like jQuery in 2.x and the empty fields of a form). Date: ISO 8601 format (empty if invalid)
    expect(fetchMock.requests.mostRecent().url).toEqual(window.location.origin + '/goodRequest?a=&b=&c=x&d=2026-12-13T09%3A00%3A00.000Z&e=&f%5Bg%5D=')
    expect(fetchMock.requests.mostRecent().data()).toEqual([['a', ''], ['b', ''], ['c', 'x'], ['d', '2026-12-13T09:00:00.000Z'], ['e', ''], ['f[g]', '']])
  })

  it('Send request with query option and override', async function () {
    const promise = ajax.sendRequest({
      url: '/goodRequest?var1=value1&var2=value2',
      query: {
        var1: 'newValue1'
      },
      cache: true
    })
    expect(promise).toBeInstanceOf(Promise)

    const response = await promise

    expect(response).toBeInstanceOf(Response)
    expect(fetchMock.requests.mostRecent().url).toEqual(window.location.origin + '/goodRequest?var1=newValue1&var2=value2')
  })

  ;[
    ['text', () => 'var1=newValue1&tags[]=a&tags[]=b'],
    ['String object', () => new String('var1=newValue1&tags[]=a&tags[]=b')], // eslint-disable-line no-new-wrappers
    ['URLSearchParams', () => new URLSearchParams('var1=newValue1&tags[]=a&tags[]=b')]
  ].forEach(([type, createQuery]) => {
    it('Send request with query option as ' + type + ' and override', async function () {
      await ajax.sendRequest({
        url: '/goodRequest?var1=value1&var2=value2',
        query: createQuery(),
        cache: true
      })

      expect(fetchMock.requests.mostRecent().url).toEqual(window.location.origin + '/goodRequest?var1=newValue1&var2=value2&tags%5B%5D=a&tags%5B%5D=b')
    })
  })

  it('Send request with cache', async function () {
    const promise = ajax.sendRequest({
      url: '/goodRequest',
      cache: true
    })
    expect(promise).toBeInstanceOf(Promise)

    const response = await promise

    expect(response).toBeInstanceOf(Response)
    expect(fetchMock.requests.mostRecent().url).toMatch(/goodRequest$/)
  })

  it('Send request with default cache', async function () {
    const promise = ajax.sendRequest({
      url: '/goodRequest'
    })
    expect(promise).toBeInstanceOf(Promise)

    const response = await promise

    expect(response).toBeInstanceOf(Response)
    expect(fetchMock.requests.mostRecent().url).toMatch(/goodRequest\?_=\d+$/)
  })

  it('Send request without cache', async function () {
    const promise = ajax.sendRequest({
      url: '/goodRequest',
      cache: false
    })
    expect(promise).toBeInstanceOf(Promise)

    const response = await promise

    expect(response).toBeInstanceOf(Response)
    expect(fetchMock.requests.mostRecent().url).toMatch(/goodRequest\?_=\d+$/)
  })

  it('Send request without cache but param is already used', async function () {
    const promise = ajax.sendRequest({
      url: '/goodRequest?_=val',
      cache: false
    })
    expect(promise).toBeInstanceOf(Promise)

    const response = await promise

    expect(response).toBeInstanceOf(Response)
    expect(fetchMock.requests.mostRecent().url).toMatch(/goodRequest\?_=val$/)
  })

  it('Send request with relative URL', async function () {
    const promise = ajax.sendRequest({
      url: '/goodRequest',
      cache: true
    })
    expect(promise).toBeInstanceOf(Promise)

    const response = await promise

    expect(response).toBeInstanceOf(Response)
    expect(fetchMock.requests.mostRecent().url).toEqual(window.location.origin + '/goodRequest')
  })

  it('Send request with URL relative to the page', async function () {
    // Resolved like the browser: from the URL of the page or from <base href>
    document.head.insertAdjacentHTML('beforeend', '<base href="/folder/page" class="html-test">')
    await ajax.sendRequest({
      url: 'goodRequest?var1=value1',
      cache: true
    })

    expect(fetchMock.requests.mostRecent().url).toEqual(window.location.origin + '/folder/goodRequest?var1=value1')
  })

  it('Send request with absolute URL', async function () {
    const promise = ajax.sendRequest({
      url: window.location.origin + '/goodRequest',
      cache: true
    })
    expect(promise).toBeInstanceOf(Promise)

    const response = await promise

    expect(response).toBeInstanceOf(Response)
    expect(fetchMock.requests.mostRecent().url).toEqual(window.location.origin + '/goodRequest')
  })

  it('Send cross-origin request with allowCrossOrigin option', async function () {
    const response = await ajax.sendRequest({
      url: 'http://test.demo/goodRequest',
      cache: true,
      allowCrossOrigin: true
    })

    expect(response).toBeInstanceOf(Response)
    expect(fetchMock.requests.mostRecent().url).toEqual('http://test.demo/goodRequest')
  })

  it('Send cross-origin request allowed by ec-crud-ajax event', async function () {
    const listener = (event) => {
      event.detail.options.allowCrossOrigin = true
    }
    document.addEventListener('ec-crud-ajax', listener)

    const response = await ajax.sendRequest({
      url: 'http://test.demo/goodRequest',
      cache: true
    })
    document.removeEventListener('ec-crud-ajax', listener)

    expect(response).toBeInstanceOf(Response)
    expect(fetchMock.requests.mostRecent().url).toEqual('http://test.demo/goodRequest')
  });

  [
    'http://test.demo/goodRequest',
    '//test.demo/goodRequest',
    '/\\test.demo/goodRequest',
    'data:text/html,goodRequest'
  ].forEach((url) => {
    it('Cross-origin request is forbidden by default: ' + url, async function () {
      document.body.insertAdjacentHTML('beforeend', '<div id="ajax-result" class="html-test">BEFORE</div>')
      const callbackSuccess = vi.fn()
      const callbackError = vi.fn()
      const callbackComplete = vi.fn()

      await expect(ajax.sendRequest({
        url,
        update: '#ajax-result',
        onSuccess: callbackSuccess,
        onError: callbackError,
        onComplete: callbackComplete
      })).rejects.toEqual(expect.stringContaining('Cross-origin request forbidden'))

      expect(fetchMock.requests.mostRecent()).toBeUndefined()
      expect(callbackSuccess).not.toHaveBeenCalled()
      expect(callbackError).toHaveBeenCalledTimes(1)
      expect(callbackComplete).toHaveBeenCalledTimes(1)
      expect(document.querySelector('#ajax-result').innerHTML).toBe('BEFORE')
    })
  })

  it('Cross-origin redirects are forbidden by default (same-origin mode)', async function () {
    await ajax.sendRequest({
      url: '/goodRequest',
      options: { mode: 'cors' }
    })
    expect(fetchMock.requests.mostRecent().mode).toBe('same-origin')

    await ajax.sendRequest({
      url: '/goodRequest',
      allowCrossOrigin: true,
      options: { mode: 'cors' }
    })
    expect(fetchMock.requests.mostRecent().mode).toBe('cors')
  });

  [
    'http://other.demo/redirected',
    'data:text/html,redirected'
  ].forEach((redirectedTo) => {
    it('Redirect to another origin is forbidden with allowCrossOrigin option: ' + redirectedTo, async function () {
      fetchMock.stubRequest(/redirectRequest/).andReturn({
        status: 200,
        responseText: 'REDIRECTED',
        redirectedTo
      })
      document.body.insertAdjacentHTML('beforeend', '<div id="ajax-result" class="html-test">BEFORE</div>')
      const callbackSuccess = vi.fn()
      const callbackError = vi.fn()
      const callbackComplete = vi.fn()

      await expect(ajax.sendRequest({
        url: 'http://test.demo/redirectRequest',
        update: '#ajax-result',
        allowCrossOrigin: true,
        onSuccess: callbackSuccess,
        onError: callbackError,
        onComplete: callbackComplete
      })).rejects.toEqual(expect.stringContaining('Redirect to another origin forbidden'))

      expect(fetchMock.requests.mostRecent().url).toContain('http://test.demo/redirectRequest')
      expect(callbackSuccess).not.toHaveBeenCalled()
      expect(callbackError).toHaveBeenCalledTimes(1)
      expect(callbackError).toHaveBeenCalledWith(expect.stringContaining('Redirect to another origin forbidden'), null)
      expect(callbackComplete).toHaveBeenCalledTimes(1)
      expect(document.querySelector('#ajax-result').innerHTML).toBe('BEFORE')
    })
  });

  [
    ['http://test.demo/redirectRequest', 'http://test.demo/redirected'],
    ['http://test.demo/redirectRequest', window.location.origin + '/redirected'],
    ['/redirectRequest', window.location.origin + '/redirected']
  ].forEach(([url, redirectedTo]) => {
    it('Redirect to the origin of the URL or of the page is allowed: ' + url + ' -> ' + redirectedTo, async function () {
      fetchMock.stubRequest(/redirectRequest/).andReturn({
        status: 200,
        responseText: 'REDIRECTED',
        redirectedTo
      })
      document.body.insertAdjacentHTML('beforeend', '<div id="ajax-result" class="html-test">BEFORE</div>')

      const response = await ajax.sendRequest({
        url,
        update: '#ajax-result',
        allowCrossOrigin: url.startsWith('http')
      })

      expect(response.url).toBe(redirectedTo)
      expect(document.querySelector('#ajax-result').innerHTML).toBe('REDIRECTED')
    })
  })

  it('Send request and update DOM with default mode', async function () {
    document.body.insertAdjacentHTML('beforeend', '<div id="ajax-result" class="html-test"><div class="content"></div></div>')
    const callbackSuccess = vi.fn()

    await ajax.sendRequest({
      url: '/goodRequest',
      onSuccess: {
        callback: function (data, response) {
          callbackSuccess(document.querySelector('#ajax-result').innerHTML)
        },
        priority: -99
      },
      update: '#ajax-result .content'
    })

    expect(callbackSuccess).toHaveBeenCalledWith('<div class="content">CONTENT</div>')
  })

  it('Send request and update DOM with an empty select element', async function () {
    fetchMock.stubRequest(/selectOptions/).andReturn({
      status: 200,
      responseText: '<option value="1">A</option>'
    })
    document.body.insertAdjacentHTML('beforeend', '<select id="ajax-result" class="html-test"></select>')

    await ajax.sendRequest({
      url: '/selectOptions',
      update: document.querySelector('#ajax-result')
    })

    expect(document.querySelector('#ajax-result').options).toHaveLength(1)
  })

  it('Send request and update DOM with "update" mode', async function () {
    await testUpdate('update', '<div class="content">CONTENT</div>')
  })

  it('Send request and update DOM with "before" mode', async function () {
    await testUpdate('before', 'CONTENT<div class="content">X</div>')
  })

  it('Send request and update DOM with "after" mode', async function () {
    await testUpdate('after', '<div class="content">X</div>CONTENT')
  })

  it('Send request and update DOM with "prepend" mode', async function () {
    await testUpdate('prepend', '<div class="content">CONTENTX</div>')
  })

  it('Send request and update DOM with "append" mode', async function () {
    await testUpdate('append', '<div class="content">XCONTENT</div>')
  })

  it('Send request and update DOM with bad mode', async function () {
    vi.spyOn(window.console, 'error').mockImplementation(() => {})
    await testUpdate('badMode', '<div class="content">X</div>')
    expect(window.console.error).toHaveBeenCalledWith('Bad updateMode: badMode')
  })

  it('Send request and update DOM with element not found', async function () {
    vi.spyOn(window.console, 'error').mockImplementation(() => {})
    const callbackSuccess = vi.fn()
    const callbackError = vi.fn()

    const response = await ajax.sendRequest({
      url: '/goodRequest',
      update: '#not-found',
      onSuccess: callbackSuccess, // Executed after the update
      onError: callbackError
    })

    expect(response).toBeInstanceOf(Response)
    expect(window.console.error).toHaveBeenCalledWith('Element to update not found:', '#not-found')
    expect(callbackSuccess).toHaveBeenCalledTimes(1)
    expect(callbackError).not.toHaveBeenCalled()
  })

  it('Send request with method option', async function () {
    await ajax.sendRequest({
      url: '/goodRequest',
      method: 'GET'
    })

    expect(fetchMock.requests.mostRecent().method).toEqual('GET')
  })

  it('Send request with onBeforeSend option', async function () {
    const callbackSuccess = vi.fn()
    const callbackBeforeSend = vi.fn()

    const promise = ajax.sendRequest({
      url: '/goodRequest',
      onBeforeSend: function (options) {
        expect(options).toBeInstanceOf(Object)
        expect(options.url).toEqual('/goodRequest')
        callbackBeforeSend()
      },
      onSuccess: function (data, response) {
        callbackSuccess()
      }
    })

    const response = await promise

    expect(response).toBeInstanceOf(Response)
    expect(callbackSuccess).toHaveBeenCalled()
    expect(callbackBeforeSend).toHaveBeenCalledBefore(callbackSuccess)
  })

  it('Send request canceled by onBeforeSend option', async function () {
    const callbackSuccess = vi.fn()
    const callbackBeforeSend = vi.fn()

    const promise = ajax.sendRequest({
      url: '/goodRequest',
      onBeforeSend: function (options) {
        expect(options).toBeInstanceOf(Object)
        expect(options.url).toEqual('/goodRequest')
        callbackBeforeSend()
        options.stop = true
      },
      onSuccess: function (data, response) {
        callbackSuccess()
      }
    })

    const response = await promise

    expect(response).toBeNull()
    expect(callbackSuccess).not.toHaveBeenCalled()
    expect(callbackBeforeSend).toHaveBeenCalled()
  })

  it('Send request with onValidate option', async function () {
    const callbackSuccess = vi.fn()
    const callbackValidate = vi.fn()
    const callbackBeforeSend = vi.fn()
    const eventBeforeSend = vi.fn()

    on('ec-crud-ajax-before-send', function (event) {
      eventBeforeSend()
    })

    const promise = ajax.sendRequest({
      url: '/goodRequest',
      onValidate: function (options) {
        expect(options).toBeInstanceOf(Object)
        expect(options.url).toEqual('/goodRequest')
        expect(options.urlResolved).toBeUndefined() // The URL is not resolved yet
        callbackValidate()
      },
      onBeforeSend: function (options) {
        callbackBeforeSend()
      },
      onSuccess: function (data, response) {
        callbackSuccess()
      }
    })

    const response = await promise

    expect(response).toBeInstanceOf(Response)
    expect(fetchMock.requests.mostRecent().url).toMatch('/goodRequest')
    expect(callbackValidate).toHaveBeenCalledBefore(eventBeforeSend)
    expect(eventBeforeSend).toHaveBeenCalledBefore(callbackBeforeSend)
    expect(callbackBeforeSend).toHaveBeenCalledBefore(callbackSuccess)
    expect(callbackSuccess).toHaveBeenCalled()

    off('ec-crud-ajax-before-send')
  })

  it('Send request canceled by onValidate option', async function () {
    const callbackSuccess = vi.fn()
    const callbackValidate = vi.fn()
    const callbackBeforeSend = vi.fn()
    const eventBeginning = vi.fn()
    const eventBeforeSend = vi.fn()

    on('ec-crud-ajax', function (event) {
      eventBeginning()
    })
    on('ec-crud-ajax-before-send', function (event) {
      eventBeforeSend()
    })

    const promise = ajax.sendRequest({
      url: '/goodRequest',
      onValidate: function (options) {
        expect(options).toBeInstanceOf(Object)
        expect(options.url).toEqual('/goodRequest')
        callbackValidate()
        options.stop = true
      },
      onBeforeSend: function (options) {
        callbackBeforeSend()
      },
      onSuccess: function (data, response) {
        callbackSuccess()
      }
    })

    const response = await promise

    expect(response).toBeNull()
    expect(fetchMock.requests.mostRecent()).toBeUndefined() // No request is sent
    expect(callbackValidate).toHaveBeenCalled()
    expect(eventBeginning).toHaveBeenCalled()
    expect(eventBeforeSend).not.toHaveBeenCalled() // The event is not dispatched
    expect(callbackBeforeSend).not.toHaveBeenCalled()
    expect(callbackSuccess).not.toHaveBeenCalled()

    off('ec-crud-ajax')
    off('ec-crud-ajax-before-send')
  })

  it('Send request without onValidate option', async function () {
    const callbackSuccess = vi.fn()
    const callbackComplete = vi.fn()
    const callbackBeforeSend = vi.fn()
    const eventBeginning = vi.fn()
    const eventBeforeSend = vi.fn()

    on('ec-crud-ajax', function (event) {
      eventBeginning()
    })
    on('ec-crud-ajax-before-send', function (event) {
      expect(event.detail.options.onValidate).toBeNull() // Default value
      eventBeforeSend()
    })

    const promise = ajax.sendRequest({
      url: '/goodRequest',
      onBeforeSend: function (options) {
        callbackBeforeSend()
      },
      onSuccess: function (data, response) {
        callbackSuccess()
      },
      onComplete: function (statusText, response) {
        callbackComplete()
      }
    })

    const response = await promise

    expect(response).toBeInstanceOf(Response)
    expect(fetchMock.requests.mostRecent().url).toMatch('/goodRequest')
    expect(eventBeginning).toHaveBeenCalledBefore(eventBeforeSend)
    expect(eventBeforeSend).toHaveBeenCalledBefore(callbackBeforeSend)
    expect(callbackBeforeSend).toHaveBeenCalledBefore(callbackSuccess)
    expect(callbackSuccess).toHaveBeenCalledBefore(callbackComplete)
    expect(callbackComplete).toHaveBeenCalled()

    off('ec-crud-ajax')
    off('ec-crud-ajax-before-send')
  })

  it('Send request with callbacks without parameter', async function () {
    const callbackValidate = vi.fn()
    const callbackBeforeSend = vi.fn()
    const callbackSuccess = vi.fn()
    const callbackComplete = vi.fn()

    const response = await ajax.sendRequest({
      url: '/goodRequest',
      onValidate: () => callbackValidate(),
      onBeforeSend: function () {
        callbackBeforeSend()
      },
      onSuccess: (...args) => callbackSuccess(),
      onComplete: () => callbackComplete()
    })

    expect(response).toBeInstanceOf(Response)
    expect(callbackValidate).toHaveBeenCalledBefore(callbackBeforeSend)
    expect(callbackBeforeSend).toHaveBeenCalledBefore(callbackSuccess)
    expect(callbackSuccess).toHaveBeenCalledBefore(callbackComplete)
    expect(callbackComplete).toHaveBeenCalledTimes(1)
  })

  it('Test ec-crud-ajax-before-send event', async function () {
    const callbackSuccess = vi.fn()
    const callbackBeforeSend = vi.fn()

    on('ec-crud-ajax-before-send', function (event) {
      expect(event.detail.options).toBeInstanceOf(Object)
      expect(event.detail.options.url).toEqual('/goodRequest')
      callbackBeforeSend()
    })

    const promise = ajax.sendRequest({
      url: '/goodRequest',
      onSuccess: function (data, response) {
        callbackSuccess()
      }
    })

    const response = await promise

    expect(response).toBeInstanceOf(Response)
    expect(callbackSuccess).toHaveBeenCalled()
    expect(callbackBeforeSend).toHaveBeenCalledBefore(callbackSuccess)

    off('ec-crud-ajax-before-send')
  })

  it('Send request canceled by ec-crud-ajax-before-send event', async function () {
    const callbackSuccess = vi.fn()
    const callbackBeforeSend = vi.fn()

    on('ec-crud-ajax-before-send', function (event) {
      expect(event.detail.options).toBeInstanceOf(Object)
      expect(event.detail.options.url).toEqual('/goodRequest')
      event.preventDefault()
      callbackBeforeSend()
    })

    const promise = ajax.sendRequest({
      url: '/goodRequest',
      onSuccess: function (data, response) {
        callbackSuccess()
      }
    })

    const response = await promise

    expect(response).toBeNull()
    expect(callbackSuccess).not.toHaveBeenCalled()
    expect(callbackBeforeSend).toHaveBeenCalled()

    off('ec-crud-ajax-before-send')
  })

  it('Test ec-crud-ajax event', async function () {
    const callbackSuccess = vi.fn()
    const callbackBeginning = vi.fn()

    on('ec-crud-ajax', function (event) {
      expect(event.detail.options).toBeInstanceOf(Object)
      expect(event.detail.options.url).toEqual('/goodRequest')
      callbackBeginning()
    })

    const promise = ajax.sendRequest({
      url: '/goodRequest',
      onSuccess: function (data, response) {
        callbackSuccess()
      }
    })

    const response = await promise

    expect(response).toBeInstanceOf(Response)
    expect(callbackSuccess).toHaveBeenCalled()
    expect(callbackBeginning).toHaveBeenCalled()

    off('ec-crud-ajax')
  })

  it('Send request canceled by ec-crud-ajax event', async function () {
    const callbackSuccess = vi.fn()
    const callbackBeginning = vi.fn()

    on('ec-crud-ajax', function (event) {
      expect(event.detail.options).toBeInstanceOf(Object)
      expect(event.detail.options.url).toEqual('/goodRequest')
      event.preventDefault()
      callbackBeginning()
    })

    const promise = ajax.sendRequest({
      url: '/goodRequest',
      onSuccess: function (data, response) {
        callbackSuccess()
      }
    })

    const response = await promise

    expect(response).toBeNull()
    expect(callbackSuccess).not.toHaveBeenCalled()
    expect(callbackBeginning).toHaveBeenCalled()

    off('ec-crud-ajax')
  })

  it('Send request with options changed by ec-crud-ajax event', async function () {
    const callbackSuccess = vi.fn()
    const callbackBeginning = vi.fn()

    on('ec-crud-ajax', function (event) {
      expect(event.detail.options).toBeInstanceOf(Object)
      expect(event.detail.options.body).toBeUndefined()
      event.detail.options.body = 'BODY ADDED BY EVENT'
      callbackBeginning()
    })

    const promise = ajax.sendRequest({
      url: '/goodRequest',
      onSuccess: function (data, response) {
        callbackSuccess()
      }
    })

    const response = await promise

    expect(response).toBeInstanceOf(Response)
    expect(fetchMock.requests.mostRecent().params).toEqual('BODY ADDED BY EVENT')
    expect(callbackSuccess).toHaveBeenCalled()
    expect(callbackBeginning).toHaveBeenCalled()

    off('ec-crud-ajax')
  })

  it('Send request with text responseDataType', async function () {
    const callbackSuccess = vi.fn()

    await ajax.sendRequest({
      url: '/goodRequest',
      responseDataType: 'text',
      onSuccess: function (data, response) {
        expect(data).toBeTypeOf('string')
        expect(data).toEqual('CONTENT')
        expect(response).toBeInstanceOf(Response)
        callbackSuccess()
      }
    })

    expect(callbackSuccess).toHaveBeenCalled()
  })

  it('Send request with json responseDataType', async function () {
    const callbackSuccess = vi.fn()

    await ajax.sendRequest({
      url: '/resultJSON',
      responseDataType: 'json',
      onSuccess: function (data, response) {
        expect(data).not.toBeInstanceOf(String)
        expect(data).toEqual({ var1: 'value1', var2: 'value2' })
        expect(response).toBeInstanceOf(Response)
        callbackSuccess()
      }
    })

    expect(callbackSuccess).toHaveBeenCalled()
  })

  it('Send request with json responseDataType and bad result', async function () {
    const callbackSuccess = vi.fn()
    const callbackError = vi.fn()
    const callbackCatch = vi.fn()

    await ajax.sendRequest({
      url: '/badJSON',
      responseDataType: 'json',
      onSuccess: function (data, response) {
        callbackSuccess()
      },
      onError: function (statusText, response) {
        expect(statusText).toMatch(/Error during fetching response body:.+JSON\.parse/)
        expect(response).toBeInstanceOf(Response)
        callbackError()
      }
    }).catch(error => {
      expect(error).toMatch(/Error during fetching response body:.+JSON\.parse/)
      callbackCatch()
    })

    expect(callbackSuccess).not.toHaveBeenCalled()
    expect(callbackError).toHaveBeenCalled()
    expect(callbackCatch).toHaveBeenCalled()
  })

  it('Send request with no responseDataType', async function () {
    const callbackSuccess = vi.fn()

    await ajax.sendRequest({
      url: '/goodRequest',
      responseDataType: null,
      onSuccess: function (data, response) {
        expect(data).toBeNull()
        expect(response).toBeInstanceOf(Response)
        callbackSuccess()
      }
    })

    expect(callbackSuccess).toHaveBeenCalled()
  })

  it('Send request with SCRIPT tag in response', async function () {
    document.body.insertAdjacentHTML('beforeend', '<div id="ajax-result" class="html-test"><div class="content">X</div></div>')
    const callbackSuccess = vi.fn()

    await ajax.sendRequest({
      url: '/resultJavaScript',
      onSuccess: {
        callback: function (data, response) {
          callbackSuccess(document.querySelector('#ajax-result').innerHTML)
        },
        priority: -99
      },
      update: '#ajax-result .content'
    })

    expect(callbackSuccess).toHaveBeenCalledWith('<div class="content"><div id="subcontent">BEFORE</div><script>document.getElementById("subcontent").innerHTML="AFTER"</script></div>')
  })

  async function testUpdate (updateMode, expectedContent) {
    document.body.insertAdjacentHTML('beforeend', '<div id="ajax-result" class="html-test"><div class="content">X</div></div>')
    const callbackSuccess = vi.fn()

    await ajax.sendRequest({
      url: '/goodRequest',
      onSuccess: {
        callback: function (data, response) {
          callbackSuccess(document.querySelector('#ajax-result').innerHTML)
        },
        priority: -99
      },
      update: '#ajax-result .content',
      updateMode
    })

    expect(callbackSuccess).toHaveBeenCalledWith(expectedContent)
  }
})

describe('Test Ajax.click', function () {
  beforeEach(function () {
    fetchMock.install()

    fetchMock.stubRequest(/goodRequest/).andReturn({
      status: 200,
      responseText: 'CONTENT'
    })
  })

  afterEach(function () {
    fetchMock.uninstall()
    document.querySelectorAll('.html-test').forEach((element) => element.remove())
    callbackManager.clear()
  })

  it('Send request with button', async function () {
    document.body.insertAdjacentHTML('beforeend', '<button class="html-test" id="buttonToTest">Go !</button>')

    const callbackSuccess = vi.fn()

    const promise = ajax.click('#buttonToTest', {
      url: '/goodRequest',
      onSuccess: function (data, response) {
        callbackSuccess()
      }
    })
    expect(promise).toBeInstanceOf(Promise)

    const response = await promise

    expect(response).toBeInstanceOf(Response)
    expect(fetchMock.requests.mostRecent().url).toMatch('/goodRequest')
    expect(callbackSuccess).toHaveBeenCalled()
  })

  it('Send request with button and Element', async function () {
    document.body.insertAdjacentHTML('beforeend', '<button class="html-test" id="buttonToTest">Go !</button>')

    const callbackSuccess = vi.fn()

    const promise = ajax.click(document.querySelector('#buttonToTest'), {
      url: '/goodRequest',
      onSuccess: function (data, response) {
        callbackSuccess()
      }
    })
    expect(promise).toBeInstanceOf(Promise)

    const response = await promise

    expect(response).toBeInstanceOf(Response)
    expect(fetchMock.requests.mostRecent().url).toMatch('/goodRequest')
    expect(callbackSuccess).toHaveBeenCalled()
  })

  it('Send request with button and jQuery object', async function () {
    document.body.insertAdjacentHTML('beforeend', '<button class="html-test" id="buttonToTest">Go !</button>')

    const callbackSuccess = vi.fn()

    const promise = ajax.click(fakeJQuery('#buttonToTest'), {
      url: '/goodRequest',
      onSuccess: function (data, response) {
        callbackSuccess()
      }
    })
    expect(promise).toBeInstanceOf(Promise)

    const response = await promise

    expect(response).toBeInstanceOf(Response)
    expect(fetchMock.requests.mostRecent().url).toMatch('/goodRequest')
    expect(callbackSuccess).toHaveBeenCalled()
  })

  it('Send request with button and data-*', async function () {
    document.body.insertAdjacentHTML('beforeend', '<button id="buttonToTest" class="html-test" data-ec-crud-ajax-url="/goodRequest" data-ec-crud-ajax-on-success="my_callback_on_success">Go !</button>')

    const callbackSuccess = vi.fn()

    callbackManager.registerCallback('my_callback_on_success', function (data, response) {
      callbackSuccess()
    })

    await ajax.click('#buttonToTest')

    expect(fetchMock.requests.mostRecent().url).toMatch('/goodRequest')
    expect(callbackSuccess).toHaveBeenCalled()
  })

  it('Send request with button and data-* and options', async function () {
    document.body.insertAdjacentHTML('beforeend', '<button id="buttonToTest" class="html-test" data-ec-crud-ajax-on-success="my_callback_on_success_1" data-ec-crud-ajax-method="PUT" data-ec-crud-ajax-url="/goodRequest">Go !</a>')

    const callbackSuccess1 = vi.fn()
    const callbackSuccess2 = vi.fn()
    const callbackComplete = vi.fn()

    callbackManager.registerCallback('my_callback_on_success_1', function (data, response) {
      callbackSuccess1()
    })

    await ajax.click('#buttonToTest', {
      url: '/badRequest', // overridden by data-ec-crud-ajax-url
      method: 'GET', // overridden by data-ec-crud-ajax-method
      onSuccess: function (data, response) { // Kept (callback): run before data-ec-crud-ajax-on-success
        callbackSuccess2()
      },
      onComplete: function (statusText, response) {
        callbackComplete()
      }
    })

    expect(fetchMock.requests.mostRecent().url).toMatch('/goodRequest')
    expect(fetchMock.requests.mostRecent().method).toBe('PUT')
    expect(callbackSuccess1).toHaveBeenCalled()
    expect(callbackSuccess2).toHaveBeenCalledBefore(callbackSuccess1)
    expect(callbackComplete).toHaveBeenCalled()
  })

  ;['', '[]', 'null'].forEach((value) => {
    it('Send request with button, empty callback in data-* and callback in options: callback of the options kept - "' + value + '"', async function () {
      document.body.insertAdjacentHTML('beforeend', '<button id="buttonToTest" class="html-test" data-ec-crud-ajax-url="/goodRequest" data-ec-crud-ajax-on-success="' + value + '">Go !</button>')
      const callbackSuccess = vi.fn()

      await ajax.click('#buttonToTest', {
        onSuccess: callbackSuccess
      })

      expect(callbackSuccess).toHaveBeenCalled()
    })
  })

  it('Send auto-request with button', async function () {
    document.body.insertAdjacentHTML('beforeend', '<button class="html-test" data-ec-crud-toggle="ajax-click" id="buttonToTest" data-ec-crud-ajax-url="/goodRequest">Go !</a>')

    document.querySelector('#buttonToTest').click()

    await wait(() => {
      return false
    }, 500)

    expect(fetchMock.requests.mostRecent().url).toMatch('/goodRequest')
  })

  it('Send auto-request with button and two copies of the module (e.g. two builds): one request', async function () {
    document.body.insertAdjacentHTML('beforeend', '<button class="html-test" data-ec-crud-toggle="ajax-click" id="buttonToTest" data-ec-crud-ajax-url="/goodRequest">Go !</button>')

    document.querySelector('#buttonToTest').click()
    await wait(() => false, 500)

    expect(fetchMock.requests.count()).toBe(1)
  })

  it('Send auto-request with button and child', async function () {
    document.body.insertAdjacentHTML('beforeend', '<button class="html-test" data-ec-crud-toggle="ajax-click" id="buttonToTest" data-ec-crud-ajax-url="/goodRequest"><span id="childToTest">Go !</span></button>')

    document.querySelector('#childToTest').click()

    await wait(() => {
      return false
    }, 500)

    expect(fetchMock.requests.mostRecent().url).toMatch('/goodRequest')
  })

  it('Send auto-request with button canceled', async function () {
    on('ec-crud-ajax-click-auto-before', '#clickToTest', function (event) {
      event.preventDefault()
    })
    document.body.insertAdjacentHTML('beforeend', '<button class="html-test" data-ec-crud-toggle="ajax-click" id="clickToTest" data-ec-crud-ajax-url="/goodRequest">Go !</button>')

    document.querySelector('#clickToTest').click()

    await wait(() => {
      return false
    }, 500)

    expect(fetchMock.requests.mostRecent()).toBeUndefined()

    off('ec-crud-ajax-click-auto-before', '#clickToTest')
  })

  it('Send auto-request canceled by onBeforeSend option', async function () {
    document.body.insertAdjacentHTML('beforeend', '<button class="html-test" data-ec-crud-toggle="ajax-click" id="clickToTest" data-ec-crud-ajax-url="/goodRequest" data-ec-crud-ajax-on-before-send="my_callback_on_before_send">Go !</button>')

    callbackManager.registerCallback('my_callback_on_before_send', function (options) {
      options.stop = true
    })

    document.querySelector('#clickToTest').click()

    await wait(() => {
      return false
    }, 500)

    expect(fetchMock.requests.mostRecent()).toBeUndefined()

    off('ec-crud-ajax-click-auto-before', '#clickToTest')
  })

  it('Send auto-request canceled by onValidate option', async function () {
    document.body.insertAdjacentHTML('beforeend', '<button class="html-test" data-ec-crud-toggle="ajax-click" id="clickToTest" data-ec-crud-ajax-url="/goodRequest" data-ec-crud-ajax-on-validate="my_callback_on_validate">Go !</button>')

    const callbackValidate = vi.fn()

    callbackManager.registerCallback('my_callback_on_validate', function (options) {
      callbackValidate()
      options.stop = true
    })

    document.querySelector('#clickToTest').click()

    await wait(() => {
      return false
    }, 500)

    expect(fetchMock.requests.mostRecent()).toBeUndefined()
    expect(callbackValidate).toHaveBeenCalled()

    off('ec-crud-ajax-click-auto-before', '#clickToTest')
  })

  it('Send auto-request with button and error', async function () {
    document.body.insertAdjacentHTML('beforeend', '<button class="html-test" data-ec-crud-toggle="ajax-click" id="buttonToTest">Go !</a>')
    vi.spyOn(window.console, 'error').mockImplementation(() => {})

    document.querySelector('#buttonToTest').click()

    await wait(() => {
      return false
    }, 500)

    expect(fetchMock.requests.mostRecent()).toBeUndefined()
    expect(window.console.error).toHaveBeenCalledWith(new TypeError('Value required: url'))
  })
})

describe('Test allowCrossOrigin option with data attributes', function () {
  const attributes = [
    'data-ec-crud-ajax-allow-cross-origin="true"',
    'data-ec-crud-ajax-__proto__=\'{"allowCrossOrigin": true}\''
  ]

  beforeEach(function () {
    fetchMock.install()

    fetchMock.stubRequest(/goodRequest/).andReturn({
      status: 200,
      responseText: 'CONTENT'
    })
  })

  afterEach(function () {
    fetchMock.uninstall()
    document.querySelectorAll('.html-test').forEach((element) => element.remove())
    off('ec-crud-ajax-form-complete')
    off('ec-crud-ajax-form-cancel')
  })

  attributes.forEach((attribute) => {
    it('Attribute is ignored by click: ' + attribute, async function () {
      document.body.insertAdjacentHTML('beforeend', '<button class="html-test" id="buttonToTest" data-ec-crud-ajax-url="http://test.demo/goodRequest" ' + attribute + '>Go !</button>')

      await expect(ajax.click('#buttonToTest', {})).rejects.toEqual(expect.stringContaining('Cross-origin request forbidden'))
      expect(fetchMock.requests.mostRecent()).toBeUndefined()
    })

    it('Attribute is ignored by link: ' + attribute, async function () {
      document.body.insertAdjacentHTML('beforeend', '<a href="http://test.demo/goodRequest" class="html-test" id="linkToTest" ' + attribute + '>Go !</a>')

      await expect(ajax.link('#linkToTest', {})).rejects.toEqual(expect.stringContaining('Cross-origin request forbidden'))
      expect(fetchMock.requests.mostRecent()).toBeUndefined()
    })

    it('Attribute is ignored by sendForm: ' + attribute, async function () {
      document.body.insertAdjacentHTML('beforeend', '<form action="http://test.demo/goodRequest" method="POST" class="html-test" id="formToTest" ' + attribute + '></form>')
      const callbackFormComplete = vi.fn()
      const callbackFormCancel = vi.fn()
      on('ec-crud-ajax-form-complete', () => callbackFormComplete())
      on('ec-crud-ajax-form-cancel', () => callbackFormCancel())

      await expect(ajax.sendForm('#formToTest')).rejects.toEqual(expect.stringContaining('Cross-origin request forbidden'))
      expect(fetchMock.requests.mostRecent()).toBeUndefined()
      expect(callbackFormComplete).toHaveBeenCalledTimes(1)
      expect(callbackFormCancel).not.toHaveBeenCalled()
    })
  })

  it('JavaScript option is not ignored', async function () {
    document.body.insertAdjacentHTML('beforeend', '<a href="http://test.demo/goodRequest" class="html-test" id="linkToTest" data-ec-crud-ajax-allow-cross-origin="false">Go !</a>')

    const response = await ajax.link('#linkToTest', { allowCrossOrigin: true })

    expect(response).toBeInstanceOf(Response)
    expect(fetchMock.requests.mostRecent().url).toMatch('http://test.demo/goodRequest')
  })
})

describe('Test Ajax.link', function () {
  beforeEach(function () {
    fetchMock.install()

    fetchMock.stubRequest(/goodRequest/).andReturn({
      status: 200,
      responseText: 'CONTENT'
    })
  })

  afterEach(function () {
    fetchMock.uninstall()
    document.querySelectorAll('.html-test').forEach((element) => element.remove())
    callbackManager.clear()
  })

  it('Send request with link', async function () {
    document.body.insertAdjacentHTML('beforeend', '<a href="/goodRequest" class="html-test" id="linkToTest">Go !</a>')

    const callbackSuccess = vi.fn()

    const promise = ajax.link('#linkToTest', {
      onSuccess: function (data, response) {
        callbackSuccess()
      }
    })
    expect(promise).toBeInstanceOf(Promise)

    const response = await promise

    expect(response).toBeInstanceOf(Response)
    expect(fetchMock.requests.mostRecent().url).toMatch('/goodRequest')
    expect(callbackSuccess).toHaveBeenCalled()
  })

  it('Send request with link and Element', async function () {
    document.body.insertAdjacentHTML('beforeend', '<a href="/goodRequest" class="html-test" id="linkToTest">Go !</a>')

    const callbackSuccess = vi.fn()

    const promise = ajax.link(document.querySelector('#linkToTest'), {
      onSuccess: function (data, response) {
        callbackSuccess()
      }
    })
    expect(promise).toBeInstanceOf(Promise)

    const response = await promise

    expect(response).toBeInstanceOf(Response)
    expect(fetchMock.requests.mostRecent().url).toMatch('/goodRequest')
    expect(callbackSuccess).toHaveBeenCalled()
  })

  it('Send request with link and jQuery object', async function () {
    document.body.insertAdjacentHTML('beforeend', '<a href="/goodRequest" class="html-test" id="linkToTest">Go !</a>')

    const callbackSuccess = vi.fn()

    const promise = ajax.link(fakeJQuery('#linkToTest'), {
      onSuccess: function (data, response) {
        callbackSuccess()
      }
    })
    expect(promise).toBeInstanceOf(Promise)

    const response = await promise

    expect(response).toBeInstanceOf(Response)
    expect(fetchMock.requests.mostRecent().url).toMatch('/goodRequest')
    expect(callbackSuccess).toHaveBeenCalled()
  })

  it('Send request with link and data-*', async function () {
    document.body.insertAdjacentHTML('beforeend', '<a href="/goodRequest" id="linkToTest" class="html-test" data-ec-crud-ajax-on-success="my_callback_on_success">Go !</a>')

    const callbackSuccess = vi.fn()

    callbackManager.registerCallback('my_callback_on_success', function (data, response) {
      callbackSuccess()
    })

    await ajax.link('#linkToTest')

    expect(fetchMock.requests.mostRecent().url).toMatch('/goodRequest')
    expect(callbackSuccess).toHaveBeenCalled()
  })

  it('Send request with link and data-* and options', async function () {
    document.body.insertAdjacentHTML('beforeend', '<a href="/badRequest" id="linkToTest" class="html-test" data-ec-crud-ajax-on-success="my_callback_on_success_1" data-ec-crud-ajax-method="PUT" data-ec-crud-ajax-url="/goodRequest">Go !</a>')
    // href is overridden by url option

    const callbackSuccess1 = vi.fn()
    const callbackSuccess2 = vi.fn()
    const callbackComplete = vi.fn()

    callbackManager.registerCallback('my_callback_on_success_1', function (data, response) {
      callbackSuccess1()
    })

    await ajax.link('#linkToTest', {
      url: '/badRequest', // overridden by data-ec-crud-ajax-url
      method: 'GET', // overridden by data-ec-crud-ajax-method
      onSuccess: function (data, response) { // Kept (callback): run before data-ec-crud-ajax-on-success
        callbackSuccess2()
      },
      onComplete: function (statusText, response) {
        callbackComplete()
      }
    })

    expect(fetchMock.requests.mostRecent().url).toMatch('/goodRequest')
    expect(fetchMock.requests.mostRecent().method).toBe('PUT')
    expect(callbackSuccess1).toHaveBeenCalled()
    expect(callbackSuccess2).toHaveBeenCalledBefore(callbackSuccess1)
    expect(callbackComplete).toHaveBeenCalled()
  })

  it('Send auto-request with link', async function () {
    document.body.insertAdjacentHTML('beforeend', '<a href="/goodRequest" class="html-test" data-ec-crud-toggle="ajax-link" id="linkToTest">Go !</a>')

    document.querySelector('#linkToTest').click()

    await wait(() => {
      return false
    }, 500)

    expect(fetchMock.requests.mostRecent().url).toMatch('/goodRequest')
  })

  it('Send auto-request with link and child', async function () {
    document.body.insertAdjacentHTML('beforeend', '<a href="/goodRequest" class="html-test" data-ec-crud-toggle="ajax-link" id="linkToTest"><span id="childToTest">Go !</span></a>')

    document.querySelector('#childToTest').click()

    await wait(() => {
      return false
    }, 500)

    expect(fetchMock.requests.mostRecent().url).toMatch('/goodRequest')
  })

  it('Send auto-request with link canceled', async function () {
    on('ec-crud-ajax-link-auto-before', '#linkToTest', function (event) {
      event.preventDefault()
    })
    document.body.insertAdjacentHTML('beforeend', '<a href="/goodRequest" class="html-test" data-ec-crud-toggle="ajax-link" id="linkToTest">Go !</a>')

    document.querySelector('#linkToTest').click()

    await wait(() => {
      return false
    }, 500)

    expect(fetchMock.requests.mostRecent()).toBeUndefined()

    off('ec-crud-ajax-link-auto-before', '#linkToTest')
  })

  it('Send auto-request with link and error', async function () {
    document.body.insertAdjacentHTML('beforeend', '<a class="html-test" data-ec-crud-toggle="ajax-link" id="linkToTest">Go !</a>')
    vi.spyOn(window.console, 'error').mockImplementation(() => {})

    document.querySelector('#linkToTest').click()

    await wait(() => {
      return false
    }, 500)

    expect(fetchMock.requests.mostRecent()).toBeUndefined()
    expect(window.console.error).toHaveBeenCalledWith(new TypeError('Value required: url'))
  })
})

describe('Test Ajax.form', function () {
  beforeEach(function () {
    fetchMock.install()

    fetchMock.stubRequest(/goodRequest/).andReturn({
      status: 200,
      responseText: 'CONTENT'
    })

    fetchMock.stubRequest(/error404/).andReturn({
      status: 404,
      statusText: 'Not Found',
      responseText: 'Page not found !'
    })
  })

  afterEach(function () {
    fetchMock.uninstall()
    document.querySelectorAll('.html-test').forEach((element) => element.remove())
    callbackManager.clear()
    off('ec-crud-ajax-form-before')
    off('ec-crud-ajax-form-complete')
    off('ec-crud-ajax-form-cancel')
    off('ec-crud-ajax-before-send')
  })

  it('Send request with form', async function () {
    document.body.insertAdjacentHTML('beforeend', '<form action="/goodRequest" method="POST" class="html-test" id="formToTest"><input type="text" name="var1" /><input type="text" name="var2" /></form>')
    document.querySelector('#formToTest input[name=var1]').value = 'My value 1'
    document.querySelector('#formToTest input[name=var2]').value = 'My value 2'

    const callbackFormBefore = vi.fn()
    const callbackFormComplete = vi.fn()
    const callbackSuccess = vi.fn()

    on('ec-crud-ajax-form-before', function (event) {
      callbackFormBefore()
    })
    on('ec-crud-ajax-form-complete', function (event) {
      callbackFormComplete()
    })

    const promise = ajax.sendForm('#formToTest', {
      onSuccess: function (data, response) {
        callbackSuccess()
      }
    })
    expect(promise).toBeInstanceOf(Promise)

    const response = await promise

    expect(response).toBeInstanceOf(Response)
    expect(fetchMock.requests.mostRecent().url).toMatch('/goodRequest')
    expect(fetchMock.requests.mostRecent().method).toBe('POST')
    expect(fetchMock.requests.mostRecent().data()).toEqual([['var1', 'My value 1'], ['var2', 'My value 2']])
    expect(callbackFormBefore).toHaveBeenCalled()
    expect(callbackFormComplete).toHaveBeenCalled()
    expect(callbackSuccess).toHaveBeenCalled()
  })

  it('Send request with form canceled', async function () {
    document.body.insertAdjacentHTML('beforeend', '<form action="/goodRequest" method="POST" class="html-test" id="formToTest"><input type="text" name="var1" /><input type="text" name="var2" /></form>')
    document.querySelector('#formToTest input[name=var1]').value = 'My value 1'
    document.querySelector('#formToTest input[name=var2]').value = 'My value 2'

    const callbackFormComplete = vi.fn()

    on('ec-crud-ajax-form-before', function (event) {
      event.preventDefault()
    })
    on('ec-crud-ajax-form-complete', function (event) {
      callbackFormComplete()
    })

    const promise = ajax.sendForm('#formToTest')
    expect(promise).toBeInstanceOf(Promise)

    await promise

    expect(callbackFormComplete).not.toHaveBeenCalled()
  });

  [
    ['selector', () => '#formToTest'],
    ['Element', () => document.querySelector('#formToTest')],
    ['jQuery object', () => fakeJQuery('#formToTest')]
  ].forEach(([type, getForm]) => {
    it('Send request with form (' + type + '): ec-crud-ajax-form-before and ec-crud-ajax-form-complete events contain the HTML element', async function () {
      document.body.insertAdjacentHTML('beforeend', '<form action="/goodRequest" method="POST" class="html-test" id="formToTest"></form>')
      const expectedForm = document.querySelector('#formToTest')
      const forms = []
      on('ec-crud-ajax-form-before', (event) => forms.push(event.detail.form))
      on('ec-crud-ajax-form-complete', (event) => forms.push(event.detail.form))

      await ajax.sendForm(getForm())
      expect(forms).toHaveLength(2)
      forms.forEach((form) => expect(form).toBe(expectedForm))
    })
  })

  it('Send request with form: ec-crud-ajax-form-complete is dispatched and ec-crud-ajax-form-cancel is not dispatched', async function () {
    document.body.insertAdjacentHTML('beforeend', '<form action="/goodRequest" method="POST" class="html-test" id="formToTest"><input type="text" name="var1" /></form>')

    const callbackFormComplete = vi.fn()
    const callbackFormCancel = vi.fn()

    on('ec-crud-ajax-form-complete', function (event) {
      callbackFormComplete()
    })
    on('ec-crud-ajax-form-cancel', function (event) {
      callbackFormCancel()
    })

    const response = await ajax.sendForm('#formToTest')

    expect(response).toBeInstanceOf(Response)
    expect(fetchMock.requests.mostRecent().url).toMatch('/goodRequest')
    expect(callbackFormComplete).toHaveBeenCalledTimes(1)
    expect(callbackFormCancel).not.toHaveBeenCalled()
  })

  it('Send request with form with error: ec-crud-ajax-form-complete is dispatched and ec-crud-ajax-form-cancel is not dispatched', async function () {
    document.body.insertAdjacentHTML('beforeend', '<form action="/error404" method="POST" class="html-test" id="formToTest"><input type="text" name="var1" /></form>')

    const callbackFormComplete = vi.fn()
    const callbackFormCancel = vi.fn()

    on('ec-crud-ajax-form-complete', function (event) {
      callbackFormComplete()
    })
    on('ec-crud-ajax-form-cancel', function (event) {
      callbackFormCancel()
    })

    const response = await ajax.sendForm('#formToTest')

    expect(response).toBeInstanceOf(Response)
    expect(callbackFormComplete).toHaveBeenCalledTimes(1)
    expect(callbackFormCancel).not.toHaveBeenCalled()
  })

  ;[
    ['onSuccess', '/goodRequest', 0],
    ['onError', '/error404', 1],
    ['onComplete', '/goodRequest', 0]
  ].forEach(([callbackName, url, expectedOnErrorCalls]) => {
    it('Send request with form and exception in ' + callbackName + ': ec-crud-ajax-form-complete is dispatched once and the promise is rejected with the exception', async function () {
      document.body.insertAdjacentHTML('beforeend', '<form action="' + url + '" method="POST" class="html-test" id="formToTest"></form>')
      const exception = new Error('Exception in callback')
      const callbackFormComplete = vi.fn()
      on('ec-crud-ajax-form-complete', function (event) {
        callbackFormComplete()
      })

      const callbacks = { onSuccess: vi.fn(), onError: vi.fn(), onComplete: vi.fn() }
      callbacks[callbackName] = vi.fn(() => { throw exception })
      await expect(ajax.sendForm('#formToTest', callbacks)).rejects.toBe(exception)

      expect(callbacks[callbackName]).toHaveBeenCalledTimes(1)
      expect(callbacks.onError).toHaveBeenCalledTimes(expectedOnErrorCalls) // Exception in a callback: not an error of the request
      expect(callbacks.onComplete).toHaveBeenCalledTimes(1)
      expect(callbackFormComplete).toHaveBeenCalledTimes(1)
    })
  })

  it('Send request with form canceled by ec-crud-ajax-form-before event: ec-crud-ajax-form-cancel is dispatched', async function () {
    document.body.insertAdjacentHTML('beforeend', '<form action="/goodRequest" method="POST" class="html-test" id="formToTest"><input type="text" name="var1" /></form>')

    const callbackFormComplete = vi.fn()
    const callbackFormCancel = vi.fn()

    on('ec-crud-ajax-form-before', function (event) {
      event.preventDefault()
    })
    on('ec-crud-ajax-form-complete', function (event) {
      callbackFormComplete()
    })
    on('ec-crud-ajax-form-cancel', function (event) {
      expect(event.detail.form).toBe(document.querySelector('#formToTest'))
      callbackFormCancel()
    })

    const response = await ajax.sendForm('#formToTest')

    expect(response).toBeNull()
    expect(fetchMock.requests.mostRecent()).toBeUndefined()
    expect(callbackFormComplete).not.toHaveBeenCalled()
    expect(callbackFormCancel).toHaveBeenCalledTimes(1)
  })

  it('Send request with form stopped by onValidate: ec-crud-ajax-form-cancel is dispatched', async function () {
    document.body.insertAdjacentHTML('beforeend', '<form action="/goodRequest" method="POST" class="html-test" id="formToTest"><input type="text" name="var1" /></form>')

    const callbackFormBefore = vi.fn()
    const callbackFormComplete = vi.fn()
    const callbackFormCancel = vi.fn()

    on('ec-crud-ajax-form-before', function (event) {
      callbackFormBefore()
    })
    on('ec-crud-ajax-form-complete', function (event) {
      callbackFormComplete()
    })
    on('ec-crud-ajax-form-cancel', function (event) {
      expect(event.detail.form).toBe(document.querySelector('#formToTest'))
      callbackFormCancel()
    })

    const response = await ajax.sendForm('#formToTest', {
      onValidate: function (options) {
        options.stop = true
      }
    })

    expect(response).toBeNull()
    expect(fetchMock.requests.mostRecent()).toBeUndefined()
    expect(callbackFormBefore).toHaveBeenCalledTimes(1)
    expect(callbackFormComplete).not.toHaveBeenCalled()
    expect(callbackFormCancel).toHaveBeenCalledTimes(1)
  })

  it('Send request with form and callbacks without parameter', async function () {
    document.body.insertAdjacentHTML('beforeend', '<form action="/goodRequest" method="POST" class="html-test" id="formToTest"><input type="text" name="var1" /></form>')

    const callbackValidate = vi.fn()
    const callbackBeforeSend = vi.fn()
    const callbackSuccess = vi.fn()
    const callbackComplete = vi.fn()

    const response = await ajax.sendForm('#formToTest', {
      onValidate: function () {
        callbackValidate()
      },
      onBeforeSend: () => callbackBeforeSend(),
      onSuccess: (...args) => callbackSuccess(),
      onComplete: () => callbackComplete()
    })

    expect(response).toBeInstanceOf(Response)
    expect(fetchMock.requests.mostRecent().url).toMatch('/goodRequest')
    expect(callbackValidate).toHaveBeenCalledBefore(callbackBeforeSend)
    expect(callbackBeforeSend).toHaveBeenCalledBefore(callbackSuccess)
    expect(callbackSuccess).toHaveBeenCalledBefore(callbackComplete)
    expect(callbackComplete).toHaveBeenCalledTimes(1)
  })

  it('Send request with form stopped by onBeforeSend: ec-crud-ajax-form-cancel is dispatched', async function () {
    document.body.insertAdjacentHTML('beforeend', '<form action="/goodRequest" method="POST" class="html-test" id="formToTest"><input type="text" name="var1" /></form>')

    const callbackFormComplete = vi.fn()
    const callbackFormCancel = vi.fn()

    on('ec-crud-ajax-form-complete', function (event) {
      callbackFormComplete()
    })
    on('ec-crud-ajax-form-cancel', function (event) {
      callbackFormCancel()
    })

    const response = await ajax.sendForm('#formToTest', {
      onBeforeSend: function (options) {
        options.stop = true
      }
    })

    expect(response).toBeNull()
    expect(fetchMock.requests.mostRecent()).toBeUndefined()
    expect(callbackFormComplete).not.toHaveBeenCalled()
    expect(callbackFormCancel).toHaveBeenCalledTimes(1)
  })

  it('Send request with form canceled by ec-crud-ajax-before-send event: ec-crud-ajax-form-cancel is dispatched', async function () {
    document.body.insertAdjacentHTML('beforeend', '<form action="/goodRequest" method="POST" class="html-test" id="formToTest"><input type="text" name="var1" /></form>')

    const callbackFormComplete = vi.fn()
    const callbackFormCancel = vi.fn()

    on('ec-crud-ajax-before-send', function (event) {
      event.preventDefault()
    })
    on('ec-crud-ajax-form-complete', function (event) {
      callbackFormComplete()
    })
    on('ec-crud-ajax-form-cancel', function (event) {
      callbackFormCancel()
    })

    const response = await ajax.sendForm('#formToTest')

    expect(response).toBeNull()
    expect(fetchMock.requests.mostRecent()).toBeUndefined()
    expect(callbackFormComplete).not.toHaveBeenCalled()
    expect(callbackFormCancel).toHaveBeenCalledTimes(1)
  })

  ;[
    ['POST', 'without action', ''],
    ['POST', 'with empty action', ' action=""'],
    ['GET', 'without action', '']
  ].forEach(([method, type, action]) => {
    it('Send request with ' + method + ' form ' + type + ': sent to the URL of the page, like the browser', async function () {
      document.body.insertAdjacentHTML('beforeend', '<form method="' + method + '"' + action + ' class="html-test" id="formToTest"><input type="text" name="var1" value="abc" /></form>')

      ajax.sendForm('#formToTest') // The fake server does not answer this URL: the promise is never resolved
      await wait(() => fetchMock.requests.mostRecent() !== undefined, 1000)

      const expectedUrl = new URL(document.URL)
      if (method === 'GET') {
        expectedUrl.search = '?var1=abc' // Like the browser, the fields replace the query of the URL
      }
      const sentUrl = new URL(fetchMock.requests.mostRecent().url)
      sentUrl.searchParams.delete('_') // Parameter added by the "cache" option
      expect(sentUrl.href).toBe(new Request(expectedUrl.href).url)
      expect(fetchMock.requests.mostRecent().method).toBe(method)
    })
  })

  it('Send request with form and empty URL: promise rejected, neither ec-crud-ajax-form-complete nor ec-crud-ajax-form-cancel is dispatched', async function () {
    document.body.insertAdjacentHTML('beforeend', '<form method="POST" class="html-test" id="formToTest" data-ec-crud-ajax-url=""><input type="text" name="var1" /></form>')

    const callbackFormBefore = vi.fn()
    const callbackFormComplete = vi.fn()
    const callbackFormCancel = vi.fn()

    on('ec-crud-ajax-form-before', function (event) {
      callbackFormBefore()
    })
    on('ec-crud-ajax-form-complete', function (event) {
      callbackFormComplete()
    })
    on('ec-crud-ajax-form-cancel', function (event) {
      callbackFormCancel()
    })

    await expect(ajax.sendForm('#formToTest')).rejects.toEqual(new TypeError('Value required: url'))

    expect(fetchMock.requests.mostRecent()).toBeUndefined()
    expect(callbackFormBefore).toHaveBeenCalledTimes(1)
    expect(callbackFormComplete).not.toHaveBeenCalled()
    expect(callbackFormCancel).not.toHaveBeenCalled()
  })

  it('Send request with form without options argument and options changed by ec-crud-ajax-form-before event', async function () {
    document.body.insertAdjacentHTML('beforeend', '<form action="/goodRequest" method="POST" class="html-test" id="formToTest"><input type="hidden" name="_token" value="my-csrf-token" /><input type="text" name="var1" /></form>')
    document.querySelector('#formToTest input[name=var1]').value = 'My value 1'

    const callbackFormBefore = vi.fn()

    on('ec-crud-ajax-form-before', function (event) {
      expect(event.detail.options).toBeInstanceOf(Object)
      event.detail.options.options = {
        headers: {
          'X-Test': '1'
        }
      }
      callbackFormBefore()
    })

    // The "options" argument is omitted, like in onSubmitFormAuto
    const promise = ajax.sendForm('#formToTest')
    expect(promise).toBeInstanceOf(Promise)

    const response = await promise

    const requestHeaders = {}
    Object.entries(fetchMock.requests.mostRecent().requestHeaders).forEach((header) => {
      requestHeaders[header[0].toLowerCase()] = header[1]
    })

    expect(response).toBeInstanceOf(Response)
    expect(fetchMock.requests.mostRecent().url).toMatch('/goodRequest')
    expect(fetchMock.requests.mostRecent().data()).toEqual([['_token', 'my-csrf-token'], ['var1', 'My value 1']])
    expect(requestHeaders['x-test']).toEqual('1')
    expect(callbackFormBefore).toHaveBeenCalled()
  })

  it('Send request with form and complete callback', async function () {
    document.body.insertAdjacentHTML('beforeend', '<form action="/goodRequest" method="POST" class="html-test" id="formToTest"><input type="text" name="var1" /><input type="text" name="var2" /></form>')
    document.querySelector('#formToTest input[name=var1]').value = 'My value 1'
    document.querySelector('#formToTest input[name=var2]').value = 'My value 2'

    const callbackFormBefore = vi.fn()
    const callbackFormComplete = vi.fn()
    const callbackComplete = vi.fn()

    on('ec-crud-ajax-form-before', function (event) {
      callbackFormBefore()
    })
    on('ec-crud-ajax-form-complete', function (event) {
      callbackFormComplete()
    })

    const promise = ajax.sendForm('#formToTest', {
      onComplete: function (statusText, response) {
        callbackComplete()
      }
    })
    expect(promise).toBeInstanceOf(Promise)

    const response = await promise

    expect(response).toBeInstanceOf(Response)
    expect(fetchMock.requests.mostRecent().url).toMatch('/goodRequest')
    expect(fetchMock.requests.mostRecent().method).toBe('POST')
    expect(fetchMock.requests.mostRecent().data()).toEqual([['var1', 'My value 1'], ['var2', 'My value 2']])
    expect(callbackFormBefore).toHaveBeenCalled()
    expect(callbackFormComplete).toHaveBeenCalled()
    expect(callbackComplete).toHaveBeenCalled()
  })

  it('Send request with form and error', async function () {
    document.body.insertAdjacentHTML('beforeend', '<form action="/error404" method="POST" class="html-test" id="formToTest"><input type="text" name="var1" /><input type="text" name="var2" /></form>')
    document.querySelector('#formToTest input[name=var1]').value = 'My value 1'
    document.querySelector('#formToTest input[name=var2]').value = 'My value 2'

    const callbackFormComplete = vi.fn()
    const callbackSuccess = vi.fn()

    on('ec-crud-ajax-form-complete', function (event) {
      callbackFormComplete()
    })

    const promise = ajax.sendForm('#formToTest', {
      onSuccess: function (data, response) {
        callbackSuccess()
      }
    })
    expect(promise).toBeInstanceOf(Promise)

    await promise

    expect(callbackFormComplete).toHaveBeenCalled()
    expect(callbackSuccess).not.toHaveBeenCalled()
  })

  it('Send request with form and submitter', async function () {
    document.body.insertAdjacentHTML('beforeend', '<form action="/goodRequest" method="POST" class="html-test" id="formToTest"><input type="text" name="var1" value="My value 1" /><button type="submit" name="action" value="save" id="buttonSave"></button></form>')

    await ajax.sendForm('#formToTest', {}, '#buttonSave')
    expect(fetchMock.requests.mostRecent().data()).toEqual([['var1', 'My value 1'], ['action', 'save']])

    await ajax.sendForm('#formToTest') // Without submitter: the buttons are not sent
    expect(fetchMock.requests.mostRecent().data()).toEqual([['var1', 'My value 1']])
  })

  ;[
    ['CSS selector', () => '#missingButton'],
    ['jQuery object', () => fakeJQuery('#missingButton')]
  ].forEach(([type, createSubmitter]) => {
    it('Send request with form and submitter not found - ' + type + ': exception (its name and value would be missing)', function () {
      document.body.insertAdjacentHTML('beforeend', '<form action="/goodRequest" method="POST" class="html-test" id="formToTest"><input type="text" name="var1" value="My value 1" /></form>')

      expect(() => ajax.sendForm('#formToTest', {}, createSubmitter())).toThrow(new TypeError('Submit button not found (3rd argument of sendForm)'))
      expect(fetchMock.requests.mostRecent()).toBeUndefined()
    })
  })

  it('Send request with form with Element', async function () {
    document.body.insertAdjacentHTML('beforeend', '<form action="/goodRequest" method="POST" class="html-test" id="formToTest"><input type="text" name="var1" /><input type="text" name="var2" /></form>')
    document.querySelector('#formToTest input[name=var1]').value = 'My value 1'
    document.querySelector('#formToTest input[name=var2]').value = 'My value 2'

    const callbackSuccess = vi.fn()

    const promise = ajax.sendForm(document.querySelector('#formToTest'), {
      onSuccess: function (data, response) {
        callbackSuccess()
      }
    })
    expect(promise).toBeInstanceOf(Promise)

    const response = await promise

    expect(response).toBeInstanceOf(Response)
    expect(fetchMock.requests.mostRecent().url).toMatch('/goodRequest')
    expect(fetchMock.requests.mostRecent().method).toBe('POST')
    expect(fetchMock.requests.mostRecent().data()).toEqual([['var1', 'My value 1'], ['var2', 'My value 2']])
    expect(callbackSuccess).toHaveBeenCalled()
  })

  it('Send request with form with jQuery object', async function () {
    document.body.insertAdjacentHTML('beforeend', '<form action="/goodRequest" method="POST" class="html-test" id="formToTest"><input type="text" name="var1" /><input type="text" name="var2" /></form>')
    document.querySelector('#formToTest input[name=var1]').value = 'My value 1'
    document.querySelector('#formToTest input[name=var2]').value = 'My value 2'

    const callbackSuccess = vi.fn()

    const promise = ajax.sendForm(fakeJQuery('#formToTest'), {
      onSuccess: function (data, response) {
        callbackSuccess()
      }
    })
    expect(promise).toBeInstanceOf(Promise)

    const response = await promise

    expect(response).toBeInstanceOf(Response)
    expect(fetchMock.requests.mostRecent().url).toMatch('/goodRequest')
    expect(fetchMock.requests.mostRecent().method).toBe('POST')
    expect(fetchMock.requests.mostRecent().data()).toEqual([['var1', 'My value 1'], ['var2', 'My value 2']])
    expect(callbackSuccess).toHaveBeenCalled()
  })

  it('Send request with form with multi values', async function () {
    document.body.insertAdjacentHTML('beforeend', '<form action="/goodRequest" method="POST" class="html-test" id="formToTest"><input type="text" name="var1" /><select name="var2[]" multiple><option value="val2A">val2A</option><option value="val2B">val2B</option><option value="val2C">val2C</option></select></form>')
    document.querySelector('#formToTest input[name=var1]').value = 'My value 1'
    document.querySelector('#formToTest option[value=val2A]').selected = true
    document.querySelector('#formToTest option[value=val2C]').selected = true

    const callbackSuccess = vi.fn()

    await ajax.sendForm('#formToTest', {
      onSuccess: function (data, response) {
        callbackSuccess()
      }
    })

    expect(fetchMock.requests.mostRecent().url).toMatch('/goodRequest')
    expect(fetchMock.requests.mostRecent().method).toBe('POST')
    expect(fetchMock.requests.mostRecent().data()).toEqual([['var1', 'My value 1'], ['var2[]', 'val2A'], ['var2[]', 'val2C']])
    expect(callbackSuccess).toHaveBeenCalled()
  })

  it('Send request with PUT form', async function () {
    document.body.insertAdjacentHTML('beforeend', '<form action="/goodRequest" method="PUT" class="html-test" id="formToTest"><input type="text" name="var1" /><input type="text" name="var2" /></form>')
    document.querySelector('#formToTest input[name=var1]').value = 'My value 1'
    document.querySelector('#formToTest input[name=var2]').value = 'My value 2'

    const callbackSuccess = vi.fn()

    await ajax.sendForm('#formToTest', {
      onSuccess: function (data, response) {
        callbackSuccess()
      }
    })

    expect(fetchMock.requests.mostRecent().url).toMatch('/goodRequest')
    expect(fetchMock.requests.mostRecent().method).toBe('PUT')
    expect(fetchMock.requests.mostRecent().data()).toEqual([['var1', 'My value 1'], ['var2', 'My value 2']])
    expect(callbackSuccess).toHaveBeenCalled()
  })

  it('Send request with form without method: GET with the fields in the URL', async function () {
    // A field named "method" must not change the method
    document.body.insertAdjacentHTML('beforeend', '<form action="/goodRequest?old=1" class="html-test" id="formToTest"><input type="text" name="var1" /><input type="text" name="var2[]" /><input type="text" name="method" /></form>')
    document.querySelector('#formToTest input[name=var1]').value = 'My value 1'
    document.querySelector('#formToTest input[name="var2[]"]').value = 'My value 2'

    await ajax.sendForm('#formToTest')

    const url = new URL(fetchMock.requests.mostRecent().url)
    expect(fetchMock.requests.mostRecent().method).toBe('GET')
    expect(fetchMock.requests.mostRecent().params).toBeUndefined()
    expect(url.pathname).toBe('/goodRequest')
    expect(url.searchParams.get('var1')).toBe('My value 1')
    expect(url.searchParams.get('var2[]')).toBe('My value 2')
    expect(url.searchParams.has('old')).toBe(false) // Like the browser, the query of the action is replaced
  })

  it('Send request with GET form', async function () {
    document.body.insertAdjacentHTML('beforeend', '<form action="/goodRequest" method="get" class="html-test" id="formToTest"><input type="text" name="var1" /></form>')
    document.querySelector('#formToTest input[name=var1]').value = 'My value 1'

    await ajax.sendForm('#formToTest')

    expect(fetchMock.requests.mostRecent().method).toBe('GET')
    expect(new URL(fetchMock.requests.mostRecent().url).searchParams.get('var1')).toBe('My value 1')
  })

  it('Send request with form and data-*', async function () {
    document.body.insertAdjacentHTML('beforeend', '<form action="/goodRequest" method="POST" class="html-test" id="formToTest" data-ec-crud-ajax-on-success="my_callback_on_success"><input type="text" name="var1" /><input type="text" name="var2" /></form>')
    document.querySelector('#formToTest input[name=var1]').value = 'My value 1'
    document.querySelector('#formToTest input[name=var2]').value = 'My value 2'

    const callbackSuccess = vi.fn()
    callbackManager.registerCallback('my_callback_on_success', function (data, response) {
      callbackSuccess()
    })

    await ajax.sendForm('#formToTest')

    expect(fetchMock.requests.mostRecent().url).toMatch('/goodRequest')
    expect(fetchMock.requests.mostRecent().method).toBe('POST')
    expect(fetchMock.requests.mostRecent().data()).toEqual([['var1', 'My value 1'], ['var2', 'My value 2']])
    expect(callbackSuccess).toHaveBeenCalled()
  })

  it('Send request with form and data-* and options', async function () {
    document.body.insertAdjacentHTML('beforeend', '<form action="/badRequest" method="POST" class="html-test" id="formToTest" data-ec-crud-ajax-on-success="my_callback_on_success_1" data-ec-crud-ajax-method="PUT" data-ec-crud-ajax-url="/goodRequest"><input type="text" name="var1" /><input type="text" name="var2" /></form>')
    // action is overridden by url option
    document.querySelector('#formToTest input[name=var1]').value = 'My value 1'
    document.querySelector('#formToTest input[name=var2]').value = 'My value 2'

    const callbackSuccess1 = vi.fn()
    const callbackSuccess2 = vi.fn()
    const callbackComplete = vi.fn()

    callbackManager.registerCallback('my_callback_on_success_1', function (data, response) {
      callbackSuccess1()
    })

    await ajax.sendForm('#formToTest', {
      url: '/badRequest', // overridden by data-ec-crud-ajax-url
      method: 'GET', // overridden by data-ec-crud-ajax-method
      onSuccess: function (data, response) { // Kept (callback): run before data-ec-crud-ajax-on-success
        callbackSuccess2()
      },
      onComplete: function (statusText, response) {
        callbackComplete()
      }
    })

    expect(fetchMock.requests.mostRecent().url).toMatch('/goodRequest')
    expect(fetchMock.requests.mostRecent().method).toBe('PUT')
    expect(fetchMock.requests.mostRecent().data()).toEqual([['var1', 'My value 1'], ['var2', 'My value 2']])
    expect(callbackSuccess1).toHaveBeenCalled()
    expect(callbackSuccess2).toHaveBeenCalledBefore(callbackSuccess1)
    expect(callbackComplete).toHaveBeenCalled()
  })

  it('Send auto-request with form', async function () {
    document.body.insertAdjacentHTML('beforeend', '<form action="/goodRequest" method="POST" class="html-test" data-ec-crud-toggle="ajax-form" id="formToTest"><input type="text" name="var1" /><input type="text" name="var2" /><button type="submit"></button></form>')
    document.querySelector('#formToTest input[name=var1]').value = 'My value 1'
    document.querySelector('#formToTest input[name=var2]').value = 'My value 2'

    const callbackFormBefore = vi.fn()
    const callbackFormComplete = vi.fn()

    on('ec-crud-ajax-form-before', function (event) {
      callbackFormBefore()
    })
    on('ec-crud-ajax-form-complete', function (event) {
      callbackFormComplete()
    })

    document.querySelector('#formToTest button[type="submit"]').click()

    await wait(() => {
      return false
    }, 500)

    expect(fetchMock.requests.mostRecent().url).toMatch('/goodRequest')
    expect(fetchMock.requests.mostRecent().method).toBe('POST')
    expect(fetchMock.requests.mostRecent().data()).toEqual([['var1', 'My value 1'], ['var2', 'My value 2']])
    expect(callbackFormBefore).toHaveBeenCalled()
    expect(callbackFormComplete).toHaveBeenCalled()
  })

  it('Send auto-request with form and several submit buttons: the clicked button is sent', async function () {
    document.body.insertAdjacentHTML('beforeend', '<form action="/goodRequest" method="POST" class="html-test" data-ec-crud-toggle="ajax-form" id="formToTest"><input type="text" name="var1" value="My value 1" /><button type="submit" name="action" value="save"></button><button type="submit" name="action" value="delete" id="buttonDelete"></button></form>')

    document.querySelector('#buttonDelete').click()
    await wait(() => fetchMock.requests.mostRecent() !== undefined)

    expect(fetchMock.requests.mostRecent().data()).toEqual([['var1', 'My value 1'], ['action', 'delete']])
  })

  it('Send auto-request with form canceled', async function () {
    on('ec-crud-ajax-form-auto-before', '#formToTest', function (event) {
      event.preventDefault()
    })
    document.body.insertAdjacentHTML('beforeend', '<form action="/goodRequest" method="POST" class="html-test" data-ec-crud-toggle="ajax-form" id="formToTest"><input type="text" name="var1" /><input type="text" name="var2" /><button type="submit"></button></form>')
    document.querySelector('#formToTest input[name=var1]').value = 'My value 1'
    document.querySelector('#formToTest input[name=var2]').value = 'My value 2'

    document.querySelector('#formToTest button[type="submit"]').click()

    await wait(() => {
      return false
    }, 500)

    expect(fetchMock.requests.mostRecent()).toBeUndefined()

    off('ec-crud-ajax-form-auto-before', '#formToTest')
  })

  it('Send auto-request with form and error', async function () {
    document.body.insertAdjacentHTML('beforeend', '<form  method="POST" class="html-test" data-ec-crud-toggle="ajax-form" data-ec-crud-ajax-url="" id="formToTest"><input type="text" name="var1" /><button type="submit"></button></form>')
    vi.spyOn(window.console, 'error').mockImplementation(() => {})

    document.querySelector('#formToTest button[type="submit"]').click()

    await wait(() => {
      return false
    }, 500)

    expect(fetchMock.requests.mostRecent()).toBeUndefined()
    expect(window.console.error).toHaveBeenCalledWith(new TypeError('Value required: url'))
  })
})

describe('Test Ajax.updateDom', function () {
  beforeEach(function () {
    document.body.insertAdjacentHTML('beforeend', '<div id="container" class="html-test"><div class="content">X</div></div>')
  })

  afterEach(function () {
    document.querySelectorAll('.html-test').forEach((element) => element.remove())
    off('ec-crud-ajax-update-dom-before')
    off('ec-crud-ajax-update-dom-after')
    callbackManager.clear()
  })

  it('Update with "update" mode', function () {
    testUpdateDom('update', '<div class="content">OK</div>')
  })

  it('Update with "before" mode', function () {
    testUpdateDom('before', 'OK<div class="content">X</div>')
  })

  it('Update with "after" mode', function () {
    testUpdateDom('after', '<div class="content">X</div>OK')
  })

  it('Update with "prepend" mode', function () {
    testUpdateDom('prepend', '<div class="content">OKX</div>')
  })

  it('Update with "append" mode', function () {
    testUpdateDom('append', '<div class="content">XOK</div>')
  })

  it('Update with "update" mode and ec-crud-ajax-update-dom-before event - change updateMode', function () {
    on('ec-crud-ajax-update-dom-before', function (event) {
      event.detail.updateMode = 'append'
    })

    testUpdateDom('update', '<div class="content">XOK</div>')
  })

  it('Update with "update" mode and ec-crud-ajax-update-dom-before event - change content', function () {
    on('ec-crud-ajax-update-dom-before', function (event) {
      event.detail.content = 'NEW OK'
    })

    testUpdateDom('update', '<div class="content">NEW OK</div>')
  })

  it('Update with "update" mode and ec-crud-ajax-update-dom-before event - preventDefault', function () {
    on('ec-crud-ajax-update-dom-before', function (event) {
      event.preventDefault()
    })

    testUpdateDom('update', '<div class="content">X</div>')
  })

  it('Update with "update" mode and ec-crud-ajax-update-dom-after event', function () {
    on('ec-crud-ajax-update-dom-after', function (event) {
      event.detail.element.querySelector('.content').innerHTML = 'OK'
    })

    ajax.updateDom('#container .content', 'update', '<div><span class="content"></span></div>')
    expect(document.querySelector('#container').innerHTML).toEqual('<div class="content"><div><span class="content">OK</span></div></div>')
  })

  it('Update with "update" mode and ec-crud-ajax-update-dom-after event - with scopes', function () {
    const callbackCalled1 = vi.fn()
    const callbackCalled2 = vi.fn()
    const callbackNotCalled = vi.fn()

    on('ec-crud-ajax-update-dom-before', function (event) {
      callbackCalled1()
    })
    on('ec-crud-ajax-update-dom-before', '#container', function (event) {
      callbackCalled2()
    })
    on('ec-crud-ajax-update-dom-before', '#id-does-not-exit', function (event) {
      callbackNotCalled()
    })

    testUpdateDom('update', '<div class="content">OK</div>')
    expect(callbackCalled1).toHaveBeenCalled()
    expect(callbackCalled2).toHaveBeenCalled()
    expect(callbackNotCalled).not.toHaveBeenCalled()
  })

  function testUpdateDom (updateMode, expected) {
    ajax.updateDom('#container .content', updateMode, 'OK')
    expect(document.querySelector('#container').innerHTML).toEqual(expected)
  }

  it('Update with bad mode', function () {
    vi.spyOn(window.console, 'error').mockImplementation(() => {})
    ajax.updateDom('#container .content', 'badMode', 'OK')
    expect(window.console.error).toHaveBeenCalledWith('Bad updateMode: badMode')
    expect(document.querySelector('#container').innerHTML).toEqual('<div class="content">X</div>')
  })

  it('Update with "update" mode and Element', function () {
    ajax.updateDom(document.querySelector('#container .content'), 'update', 'OK')
    expect(document.querySelector('#container').innerHTML).toEqual('<div class="content">OK</div>')
  })

  it('Update with "update" mode and jQuery object', function () {
    ajax.updateDom(fakeJQuery('#container .content'), 'update', 'OK')
    expect(document.querySelector('#container').innerHTML).toEqual('<div class="content">OK</div>')
  });

  [
    ['selector', () => '#container .content'],
    ['Element', () => document.querySelector('#container .content')],
    ['jQuery object', () => fakeJQuery('#container .content')]
  ].forEach(([type, getElementToUpdate]) => {
    it('Update with ' + type + ': ec-crud-ajax-update-dom-before and ec-crud-ajax-update-dom-after events contain the HTML element', function () {
      const expectedElement = document.querySelector('#container .content')
      const elements = []
      on('ec-crud-ajax-update-dom-before', (event) => elements.push(event.detail.element))
      on('ec-crud-ajax-update-dom-after', (event) => elements.push(event.detail.element))

      ajax.updateDom(getElementToUpdate(), 'update', 'OK')
      expect(elements).toHaveLength(2)
      elements.forEach((element) => expect(element).toBe(expectedElement))
    })
  });

  ['update', 'before', 'after', 'prepend', 'append'].forEach((updateMode) => {
    it('Update with "' + updateMode + '" mode: ec-crud-ajax-update-dom-after event is received by document', function () {
      const callbackAfter = vi.fn()
      on('ec-crud-ajax-update-dom-after', callbackAfter)

      ajax.updateDom('#container .content', updateMode, 'OK')
      expect(callbackAfter).toHaveBeenCalledTimes(1)
    })
  });

  ['before', 'after', 'prepend', 'append'].forEach((updateMode) => {
    it('Update with "' + updateMode + '" mode: existing elements are kept', function () {
      const element = document.querySelector('#container .content')
      element.insertAdjacentHTML('beforeend', '<input type="text">')
      const input = element.querySelector('input')
      input.value = 'Typed value'

      ajax.updateDom(element, updateMode, 'OK')
      expect(element.isConnected).toBe(true)
      expect(input.isConnected).toBe(true)
      expect(input.value).toBe('Typed value')
    })
  })
})
