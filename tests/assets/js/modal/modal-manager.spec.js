/*
 * This file is part of the EcommitCrudBundle package.
 *
 * (c) E-commit <contact@e-commit.fr>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest'
import * as fetchMock from '../fetch-mock.js'
import * as modalManager from '@e-commit/crud-bundle/js/modal/modal-manager.js'
import wait from './../wait.js'
import { off, on } from './../dom.js'
import * as testEngine from './engine/test.js'
import * as emptyEngine from '@e-commit/crud-bundle/js/modal/engine/empty.js'
import * as bootstrap5Engine from '@e-commit/crud-bundle/js/modal/engine/bootstrap5.js'
import { Modal } from 'bootstrap'

it('Get engine when not defined', function () {
  modalManager.defineEngine(null)

  vi.spyOn(window.console, 'error').mockImplementation(() => {})

  const engine = modalManager.getEngine()
  expect(window.console.error).toHaveBeenCalledWith('Engine not defined')

  expect(engine).toBeUndefined()
})

describe('Test Modal-manager with spy engine', function () {
  let spyEngine

  beforeEach(function () {
    document.body.insertAdjacentHTML('beforeend', '<div id="test-modal"><div class="content"></div></div>')
    spyEngine = {
      opened: false,
      openModal: function (options) {
        this.opened = true
      },
      closeModal: function (element) {
        this.opened = false
      }
    }
    vi.spyOn(spyEngine, 'openModal')
    vi.spyOn(spyEngine, 'closeModal')

    modalManager.defineEngine(spyEngine)

    fetchMock.install()
    fetchMock.stubRequest(/goodRequest/).andReturn({
      status: 200,
      responseText: 'OK'
    })
  })

  afterEach(function () {
    document.querySelectorAll('.html-test').forEach((element) => element.remove())
    document.querySelectorAll('#test-modal').forEach((element) => element.remove())
    fetchMock.uninstall()
  })

  it('Test openModal', function () {
    modalManager.openModal({
      element: '#test-modal'
    })

    expect(spyEngine.openModal).toHaveBeenCalled()
    expect(spyEngine.closeModal).not.toHaveBeenCalled()
  })

  it('Test openModal without element option', function () {
    vi.spyOn(window.console, 'error').mockImplementation(() => {})
    modalManager.openModal({})
    expect(window.console.error).toHaveBeenCalledWith('Value required: element')
  })

  it('Test closeModal', function () {
    modalManager.closeModal('#test-modal')

    expect(spyEngine.openModal).not.toHaveBeenCalled()
    expect(spyEngine.closeModal).toHaveBeenCalled()
  })

  it('Test auto openModal', function () {
    document.body.insertAdjacentHTML('beforeend', '<a href="#" class="html-test" id="linkToTest" data-ec-crud-toggle="modal" data-ec-crud-modal-element="#test-modal">Go !</a>')

    document.querySelector('#linkToTest').click()

    expect(spyEngine.openModal).toHaveBeenCalled()
    expect(spyEngine.closeModal).not.toHaveBeenCalled()
  })

  it('Test auto openModal with child', function () {
    document.body.insertAdjacentHTML('beforeend', '<a href="#" class="html-test" id="linkToTest" data-ec-crud-toggle="modal" data-ec-crud-modal-element="#test-modal"><span id="childToTest">Go !</span></a>')

    document.querySelector('#childToTest').click()

    expect(spyEngine.openModal).toHaveBeenCalled()
    expect(spyEngine.closeModal).not.toHaveBeenCalled()
  })

  it('Test auto openModal canceled', function () {
    on('ec-crud-modal-auto-before', '#linkToTest', function (event) {
      event.preventDefault()
    })
    document.body.insertAdjacentHTML('beforeend', '<a href="#" class="html-test" data-ec-crud-toggle="modal" id="linkToTest" data-ec-crud-modal-element="#test-modal">Go !</a>')

    document.querySelector('#linkToTest').click()

    expect(spyEngine.openModal).not.toHaveBeenCalled()
    expect(spyEngine.closeModal).not.toHaveBeenCalled()

    off('ec-crud-modal-auto-before', '#linkToTest')
  })

  it('Test auto openRemoteModal - link', async function () {
    document.body.insertAdjacentHTML('beforeend', '<a href="#" class="html-test" data-ec-crud-toggle="remote-modal" id="linkToTest" data-ec-crud-modal-element="#test-modal" data-ec-crud-modal-element-content="#test-modal .content" data-ec-crud-modal-url="/goodRequest">Go !</a>')

    document.querySelector('#linkToTest').click()
    await wait(() => {
      return spyEngine.opened
    })

    expect(spyEngine.openModal).toHaveBeenCalled()
    expect(spyEngine.closeModal).not.toHaveBeenCalled()
    expect(fetchMock.requests.mostRecent().url).toMatch('/goodRequest')
    expect(fetchMock.requests.mostRecent().method).toBe('POST')
  });

  [
    '{"allowCrossOrigin": true}',
    '{"__proto__": {"allowCrossOrigin": true}}'
  ].forEach((ajaxOptions) => {
    ['a', 'button'].forEach((tag) => {
      it('Test auto openRemoteModal - allowCrossOrigin is ignored in data attributes - ' + tag + ' - ' + ajaxOptions, async function () {
        document.body.insertAdjacentHTML('beforeend', '<' + tag + ' class="html-test" data-ec-crud-toggle="remote-modal" id="elementToTest" data-ec-crud-modal-element="#test-modal" data-ec-crud-modal-element-content="#test-modal .content" data-ec-crud-modal-url="http://test.demo/goodRequest" data-ec-crud-modal-ajax-options=\'' + ajaxOptions + '\'>Go !</' + tag + '>')
        let options = null
        const listener = (event) => {
          options = event.detail.options
          event.preventDefault()
        }
        document.addEventListener('ec-crud-ajax-before-send', listener)

        document.querySelector('#elementToTest').click()
        document.removeEventListener('ec-crud-ajax-before-send', listener)

        expect(options.url).toBe('http://test.demo/goodRequest')
        expect(options.allowCrossOrigin).toBe(false)
      })
    })
  })

  it('Test auto openRemoteModal - link with child', async function () {
    document.body.insertAdjacentHTML('beforeend', '<a href="#" class="html-test" data-ec-crud-toggle="remote-modal" id="linkToTest" data-ec-crud-modal-element="#test-modal" data-ec-crud-modal-element-content="#test-modal .content" data-ec-crud-modal-url="/goodRequest"><span id="childToTest">Go !</span></a>')

    document.querySelector('#childToTest').click()
    await wait(() => {
      return spyEngine.opened
    })

    expect(spyEngine.openModal).toHaveBeenCalled()
    expect(spyEngine.closeModal).not.toHaveBeenCalled()
    expect(fetchMock.requests.mostRecent().url).toMatch('/goodRequest')
    expect(fetchMock.requests.mostRecent().method).toBe('POST')
  })

  it('Test auto openRemoteModal - link with href', async function () {
    document.body.insertAdjacentHTML('beforeend', '<a href="/goodRequest" class="html-test" data-ec-crud-toggle="remote-modal" id="linkToTest" data-ec-crud-modal-element="#test-modal" data-ec-crud-modal-element-content="#test-modal .content">Go !</a>')

    document.querySelector('#linkToTest').click()
    await wait(() => {
      return spyEngine.opened
    })

    expect(spyEngine.openModal).toHaveBeenCalled()
    expect(spyEngine.closeModal).not.toHaveBeenCalled()
    expect(fetchMock.requests.mostRecent().url).toMatch('/goodRequest')
    expect(fetchMock.requests.mostRecent().method).toBe('POST')
  })

  it('Test auto openRemoteModal - link - prioriry url attr', async function () {
    document.body.insertAdjacentHTML('beforeend', '<a href="/badRequest" class="html-test" data-ec-crud-toggle="remote-modal" id="linkToTest" data-ec-crud-modal-element="#test-modal" data-ec-crud-modal-element-content="#test-modal .content" data-ec-crud-modal-url="/goodRequest">Go !</a>')

    document.querySelector('#linkToTest').click()
    await wait(() => {
      return spyEngine.opened
    })

    expect(spyEngine.openModal).toHaveBeenCalled()
    expect(spyEngine.closeModal).not.toHaveBeenCalled()
    expect(fetchMock.requests.mostRecent().url).toMatch('/goodRequest')
    expect(fetchMock.requests.mostRecent().method).toBe('POST')
  })

  it('Test auto openRemoteModal - link - canceled', async function () {
    on('ec-crud-remote-modal-auto-before', '#linkToTest', function (event) {
      event.preventDefault()
    })
    document.body.insertAdjacentHTML('beforeend', '<a href="#" class="html-test" data-ec-crud-toggle="remote-modal" id="linkToTest" data-ec-crud-modal-element="#test-modal" data-ec-crud-modal-element-content="#test-modal .content" data-ec-crud-modal-url="/goodRequest">Go !</a>')

    document.querySelector('#linkToTest').click()
    await wait(() => {
      return spyEngine.opened
    }, 500)

    expect(spyEngine.openModal).not.toHaveBeenCalled()
    expect(spyEngine.closeModal).not.toHaveBeenCalled()
    expect(fetchMock.requests.mostRecent()).toBeUndefined()

    off('ec-crud-remote-modal-auto-before', '#linkToTest')
  })

  it('Test auto openRemoteModal - button', async function () {
    document.body.insertAdjacentHTML('beforeend', '<button class="html-test" data-ec-crud-toggle="remote-modal" id="buttonToTest" data-ec-crud-modal-element="#test-modal" data-ec-crud-modal-element-content="#test-modal .content" data-ec-crud-modal-url="/goodRequest">Go !</button>')

    document.querySelector('#buttonToTest').click()
    await wait(() => {
      return spyEngine.opened
    })

    expect(spyEngine.openModal).toHaveBeenCalled()
    expect(spyEngine.closeModal).not.toHaveBeenCalled()
    expect(fetchMock.requests.mostRecent().url).toMatch('/goodRequest')
    expect(fetchMock.requests.mostRecent().method).toBe('POST')
  })

  it('Test auto openRemoteModal - button with child', async function () {
    document.body.insertAdjacentHTML('beforeend', '<button class="html-test" data-ec-crud-toggle="remote-modal" id="buttonToTest" data-ec-crud-modal-element="#test-modal" data-ec-crud-modal-element-content="#test-modal .content" data-ec-crud-modal-url="/goodRequest"><span id="childToTest">Go !</span></button>')

    document.querySelector('#childToTest').click()
    await wait(() => {
      return spyEngine.opened
    })

    expect(spyEngine.openModal).toHaveBeenCalled()
    expect(spyEngine.closeModal).not.toHaveBeenCalled()
    expect(fetchMock.requests.mostRecent().url).toMatch('/goodRequest')
    expect(fetchMock.requests.mostRecent().method).toBe('POST')
  })

  it('Test auto openRemoteModal - button - network error: error in the console (no unhandled rejection)', async function () {
    fetchMock.stubRequest(/failure/).andError()
    vi.spyOn(window.console, 'error').mockImplementation(() => {})
    document.body.insertAdjacentHTML('beforeend', '<button class="html-test" data-ec-crud-toggle="remote-modal" id="buttonToTest" data-ec-crud-modal-element="#test-modal" data-ec-crud-modal-element-content="#test-modal .content" data-ec-crud-modal-url="/failure">Go !</button>')

    document.querySelector('#buttonToTest').click()
    await wait(() => window.console.error.mock.calls.length > 0)

    expect(window.console.error).toHaveBeenCalledWith(expect.stringMatching(/^Error during query execution:/))
    expect(spyEngine.openModal).not.toHaveBeenCalled()
  })

  it('Test auto openRemoteModal - button - canceled', async function () {
    on('ec-crud-remote-modal-auto-before', '#buttonToTest', function (event) {
      event.preventDefault()
    })
    document.body.insertAdjacentHTML('beforeend', '<button class="html-test" data-ec-crud-toggle="remote-modal" id="buttonToTest" data-ec-crud-modal-element="#test-modal" data-ec-crud-modal-element-content="#test-modal .content" data-ec-crud-modal-url="/goodRequest">Go !</button>')

    document.querySelector('#buttonToTest').click()
    await wait(() => {
      return spyEngine.opened
    }, 500)

    expect(spyEngine.openModal).not.toHaveBeenCalled()
    expect(spyEngine.closeModal).not.toHaveBeenCalled()
    expect(fetchMock.requests.mostRecent()).toBeUndefined()

    off('ec-crud-remote-modal-auto-before', '#buttonToTest')
  })
})

describe('Test Modal-manager with test engine', function () {
  beforeEach(function () {
    modalManager.defineEngine(testEngine)
    document.body.insertAdjacentHTML('beforeend', '<div id="test-modal"><div class="content"></div></div>')

    fetchMock.install()
    fetchMock.stubRequest(/goodRequest/).andReturn({
      status: 200,
      responseText: 'OK'
    })
    fetchMock.stubRequest(/error404/).andReturn({
      status: 404,
      responseText: 'Page not found !'
    })
  })

  afterEach(function () {
    document.querySelectorAll('#test-modal').forEach((element) => element.remove())
    fetchMock.uninstall()
  })

  describe('Test Modal-manager.defineEngine/getEngine', function () {
    it('getEngine is testEngine', function () {
      expect(modalManager.getEngine()).toEqual(testEngine)
    })

    it('Define empty engine', function () {
      modalManager.defineEngine(emptyEngine)
      expect(modalManager.getEngine()).toEqual(emptyEngine)
    })

    it('Empty engine: onOpen run immediately with the element, closeModal does nothing', function () {
      modalManager.defineEngine(emptyEngine)
      vi.spyOn(window.console, 'error').mockImplementation(() => {})
      const callbackOpen = vi.fn()
      const callbackClose = vi.fn()

      modalManager.openModal({ element: '#test-modal', onOpen: callbackOpen, onClose: callbackClose })
      expect(callbackOpen).toHaveBeenCalledTimes(1)
      expect(callbackOpen).toHaveBeenCalledWith(document.querySelector('#test-modal'))

      modalManager.closeModal('#test-modal')
      expect(window.console.error).not.toHaveBeenCalled() // Not "Callback not found: #test-modal"
      expect(callbackClose).not.toHaveBeenCalled()
    })

    it('Test openModal with onOpen and onClose options', async function () {
      const callbackOpen = vi.fn()
      const callbackClose = vi.fn()
      let opened = false

      modalManager.openModal({
        element: '#test-modal',
        onOpen: function (element) {
          callbackOpen(element)
          opened = true
        },
        onClose: function (element) {
          callbackClose(element)
          opened = false
        }
      })

      await wait(() => {
        return opened
      })

      expect(callbackOpen).toHaveBeenCalledWith(document.querySelector('#test-modal'))
      expect(callbackClose).not.toHaveBeenCalled()

      modalManager.closeModal('#test-modal')

      expect(callbackOpen).toHaveBeenCalledTimes(1)
      expect(callbackClose).toHaveBeenCalledWith(document.querySelector('#test-modal'))
    })
  })

  describe('Test Modal-manager.openRemoteModal', function () {
    it('Test openRemoteModal', async function () {
      const callbackOpen = vi.fn()
      const callbackClose = vi.fn()

      const response = await modalManager.openRemoteModal({
        url: '/goodRequest',
        element: '#test-modal',
        elementContent: '#test-modal .content',
        onOpen: function (element) {
          callbackOpen(element)
        },
        onClose: function (element) {
          callbackClose(element)
        }
      })
      expect(response).toBeInstanceOf(Response) // Promise of sendRequest

      await wait(() => {
        return document.querySelector('#test-modal .content').textContent.length > 0
      })

      expect(callbackOpen).toHaveBeenCalledWith(document.querySelector('#test-modal'))
      expect(callbackClose).not.toHaveBeenCalled()
      expect(fetchMock.requests.mostRecent().url).toMatch('/goodRequest')
      expect(fetchMock.requests.mostRecent().method).toBe('POST')
      expect(document.querySelector('#test-modal .content').innerHTML).toBe('OK')
    })

    it('Test openRemoteModal without option', async function () {
      vi.spyOn(window.console, 'error').mockImplementation(() => {})
      await expect(modalManager.openRemoteModal({})).resolves.toBeNull() // Request not sent
      expect(window.console.error).toHaveBeenCalledWith('Value required: url')
      expect(window.console.error).toHaveBeenCalledWith('Value required: element')
      expect(window.console.error).toHaveBeenCalledWith('Value required: elementContent')
    })

    it('Test openRemoteModal without element option', function () {
      vi.spyOn(window.console, 'error').mockImplementation(() => {})
      const callbackOpen = vi.fn()
      const callbackClose = vi.fn()

      modalManager.openRemoteModal({
        url: '/goodRequest',
        elementContent: '#test-modal .content',
        onOpen: function (element) {
          callbackOpen(element)
        },
        onClose: function (element) {
          callbackClose(element)
        }
      })

      expect(window.console.error).toHaveBeenCalledWith('Value required: element')
      expect(callbackOpen).not.toHaveBeenCalled()
      expect(callbackClose).not.toHaveBeenCalled()
      expect(fetchMock.requests.mostRecent()).toBeUndefined()
    })

    it('Test openRemoteModal with ajaxOptions.onSuccess', async function () {
      const callbackOpen = vi.fn()
      const callbackClose = vi.fn()
      const callbackSuccess1 = vi.fn()
      const callbackSuccess2 = vi.fn()

      modalManager.openRemoteModal({
        url: '/goodRequest',
        element: '#test-modal',
        elementContent: '#test-modal .content',
        onOpen: function (element) {
          callbackOpen(element)
        },
        onClose: function (element) {
          callbackClose(element)
        },
        ajaxOptions: {
          onSuccess: [
            {
              priority: 6,
              callback: function (data, textStatus, jqXHR) {
                callbackSuccess1()
              }
            },
            {
              priority: -2,
              callback: function (data, textStatus, jqXHR) {
                callbackSuccess2()
              }
            }
          ]
        }
      })

      await wait(() => {
        return document.querySelector('#test-modal .content').textContent.length > 0
      })

      expect(callbackOpen).toHaveBeenCalledWith(document.querySelector('#test-modal'))
      expect(callbackSuccess1).toHaveBeenCalledBefore(callbackOpen)
      expect(callbackOpen).toHaveBeenCalledBefore(callbackSuccess2)
      expect(callbackClose).not.toHaveBeenCalled()
      expect(fetchMock.requests.mostRecent().url).toMatch('/goodRequest')
      expect(fetchMock.requests.mostRecent().method).toBe('POST')
      expect(document.querySelector('#test-modal .content').innerHTML).toBe('OK')
    })

    it('Test openRemoteModal with ajaxOptions.onSuccess without parameter', async function () {
      const callbackOpen = vi.fn()
      const callbackSuccess = vi.fn()

      modalManager.openRemoteModal({
        url: '/goodRequest',
        element: '#test-modal',
        elementContent: '#test-modal .content',
        onOpen: function (element) {
          callbackOpen(element)
        },
        ajaxOptions: {
          onSuccess: () => callbackSuccess()
        }
      })

      await wait(() => {
        return document.querySelector('#test-modal .content').textContent.length > 0
      })

      expect(callbackOpen).toHaveBeenCalledWith(document.querySelector('#test-modal'))
      expect(callbackSuccess).toHaveBeenCalledTimes(1)
    })

    it('Test openRemoteModal with method option', async function () {
      const callbackOpen = vi.fn()
      const callbackClose = vi.fn()

      modalManager.openRemoteModal({
        url: '/goodRequest',
        element: '#test-modal',
        elementContent: '#test-modal .content',
        onOpen: function (element) {
          callbackOpen(element)
        },
        onClose: function (element) {
          callbackClose(element)
        },
        method: 'PUT'
      })

      await wait(() => {
        return document.querySelector('#test-modal .content').textContent.length > 0
      })

      expect(callbackOpen).toHaveBeenCalledWith(document.querySelector('#test-modal'))
      expect(callbackClose).not.toHaveBeenCalled()
      expect(fetchMock.requests.mostRecent().url).toMatch('/goodRequest')
      expect(fetchMock.requests.mostRecent().method).toBe('PUT')
      expect(document.querySelector('#test-modal .content').innerHTML).toBe('OK')
    })

    it('Test openRemoteModal with bad request', async function () {
      const callbackOpen = vi.fn()
      const callbackClose = vi.fn()

      modalManager.openRemoteModal({
        url: '/error404',
        element: '#test-modal',
        elementContent: '#test-modal .content',
        onOpen: function (element) {
          callbackOpen(element)
        },
        onClose: function (element) {
          callbackClose(element)
        }
      })

      await wait(() => {
        return false
      }, 500)

      expect(callbackOpen).not.toHaveBeenCalled()
      expect(callbackClose).not.toHaveBeenCalled()
      expect(fetchMock.requests.mostRecent().url).toMatch('/error404')
      expect(fetchMock.requests.mostRecent().method).toBe('POST')
      expect(document.querySelector('#test-modal .content').innerHTML).toBe('')
    })
  })
})

describe('Test Modal-manager with Bootstrap 5 engine', function () {
  beforeEach(function () {
    // Without the "fade" class: no animation, so Bootstrap opens and closes the modal synchronously
    document.body.insertAdjacentHTML('beforeend', '<div class="modal html-test" id="bs-modal"><div class="modal-dialog"><div class="modal-content"></div></div></div>')
    modalManager.defineEngine(bootstrap5Engine)
  })

  afterEach(async function () {
    // End of the animation in progress ("fade" class, a few milliseconds without CSS): Bootstrap throws an error at its
    // end if the instance is disposed
    await new Promise((resolve) => setTimeout(resolve, 50))
    const modal = Modal.getInstance(document.querySelector('#bs-modal'))
    if (modal) {
      modal.dispose()
    }
    document.querySelectorAll('.html-test, .modal-backdrop').forEach((element) => element.remove())
    document.body.classList.remove('modal-open')
    document.body.removeAttribute('style')
  })

  it('Open twice then close: no backdrop left', function () {
    modalManager.openModal({ element: '#bs-modal' })
    modalManager.openModal({ element: '#bs-modal' })
    expect(document.querySelectorAll('.modal-backdrop')).toHaveLength(1)

    modalManager.closeModal('#bs-modal')
    expect(document.querySelectorAll('.modal-backdrop')).toHaveLength(0)
    expect(document.body.classList.contains('modal-open')).toBe(false)
  })

  it('Open twice then close: only the callbacks of the last call are kept', async function () {
    const calls = []
    modalManager.openModal({ element: '#bs-modal', onOpen: () => calls.push('open1'), onClose: () => calls.push('close1') })
    modalManager.openModal({ element: '#bs-modal', onOpen: () => calls.push('open2'), onClose: () => calls.push('close2') })
    modalManager.closeModal('#bs-modal')
    await Promise.resolve() // onClose: run after the listeners of the "hide.bs.modal" event

    expect(calls).toEqual(['open1', 'open2', 'close2'])
  })

  it('Opening cancelled: its callbacks are not called later', async function () {
    const calls = []
    const element = document.querySelector('#bs-modal')
    const preventShow = (event) => event.preventDefault()
    element.addEventListener('show.bs.modal', preventShow)
    modalManager.openModal({ element: '#bs-modal', onOpen: () => calls.push('open1'), onClose: () => calls.push('close1') })
    element.removeEventListener('show.bs.modal', preventShow)

    modalManager.openModal({ element: '#bs-modal', onOpen: () => calls.push('open2'), onClose: () => calls.push('close2') })
    modalManager.closeModal('#bs-modal')
    await Promise.resolve() // onClose: run after the listeners of the "hide.bs.modal" event

    expect(calls).toEqual(['open2', 'close2'])
  })

  it('Closing cancelled: onClose run at the real closing only', async function () {
    const element = document.querySelector('#bs-modal')
    const calls = []
    modalManager.openModal({ element: '#bs-modal', onOpen: () => calls.push('open'), onClose: () => calls.push('close') })

    // Listener of the application, added after the one of the engine (e.g. confirmation "unsaved changes")
    const preventHide = (event) => event.preventDefault()
    element.addEventListener('hide.bs.modal', preventHide)
    modalManager.closeModal('#bs-modal')
    await Promise.resolve()
    expect(calls).toEqual(['open'])
    expect(element.classList.contains('show')).toBe(true)

    element.removeEventListener('hide.bs.modal', preventHide)
    modalManager.closeModal('#bs-modal')
    await Promise.resolve()
    expect(calls).toEqual(['open', 'close'])
    expect(element.classList.contains('show')).toBe(false)
  })

  it('Reopened while closing: opened at the end of the closing', async function () {
    // "fade" class: Bootstrap closes the modal asynchronously (transition emulated without CSS)
    const element = document.querySelector('#bs-modal')
    element.classList.add('fade')
    const calls = []
    modalManager.openModal({ element: '#bs-modal', onOpen: () => calls.push('open1'), onClose: () => calls.push('close1') })
    await wait(() => calls.includes('open1'), 1000)

    modalManager.closeModal('#bs-modal')
    modalManager.openModal({ element: '#bs-modal', onOpen: () => calls.push('open2'), onClose: () => calls.push('close2') })
    await wait(() => calls.includes('open2'), 1000)

    expect(calls).toEqual(['open1', 'close1', 'open2'])
    expect(element.classList.contains('show')).toBe(true)
    expect(document.querySelectorAll('.modal-backdrop')).toHaveLength(1)
  })

  it('Propagation of the events stopped by the application: reopened at the end of the closing, then closed', async function () {
    const element = document.querySelector('#bs-modal')
    element.classList.add('fade')
    for (const type of ['hide.bs.modal', 'hidden.bs.modal']) {
      element.addEventListener(type, (event) => event.stopPropagation())
    }
    const calls = []
    modalManager.openModal({ element: '#bs-modal', onOpen: () => calls.push('open1'), onClose: () => calls.push('close1') })
    await wait(() => calls.includes('open1'), 1000)

    modalManager.closeModal('#bs-modal')
    modalManager.openModal({ element: '#bs-modal', onOpen: () => calls.push('open2'), onClose: () => calls.push('close2') })
    await wait(() => calls.includes('open2'), 1000)
    modalManager.closeModal('#bs-modal')
    await wait(() => calls.includes('close2'), 1000)

    expect(calls).toEqual(['open1', 'close1', 'open2', 'close2'])
    expect(element.classList.contains('show')).toBe(false)
  })

  it('Closed while opening: closed at the end of the opening', async function () {
    const element = document.querySelector('#bs-modal')
    element.classList.add('fade')
    const calls = []
    modalManager.openModal({ element: '#bs-modal', onOpen: () => calls.push('open'), onClose: () => calls.push('close') })
    modalManager.closeModal('#bs-modal')
    await wait(() => calls.includes('close'), 1000)

    expect(calls).toEqual(['open', 'close'])
    expect(element.classList.contains('show')).toBe(false)
    expect(document.querySelectorAll('.modal-backdrop')).toHaveLength(0)
  })

  it('Closing without its end event (instance disposed during the closing): the modal can be opened and closed again', function () {
    const element = document.querySelector('#bs-modal')
    modalManager.openModal({ element: '#bs-modal' })
    modalManager.closeModal('#bs-modal')
    element.dispatchEvent(new Event('hide.bs.modal', { bubbles: true })) // Closing started, never ended (no "hidden.bs.modal")
    Modal.getInstance(element).dispose()

    modalManager.openModal({ element: '#bs-modal' })
    expect(element.classList.contains('show')).toBe(true)
    modalManager.closeModal('#bs-modal')
    expect(element.classList.contains('show')).toBe(false)
  })

  it('Nested modal: its events do not run the callbacks of the parent modal', async function () {
    document.querySelector('#bs-modal .modal-content').insertAdjacentHTML('beforeend', '<div class="modal" id="bs-child"><div class="modal-dialog"><div class="modal-content"></div></div></div>')
    const calls = []
    modalManager.openModal({ element: '#bs-modal', onOpen: () => calls.push('open'), onClose: () => calls.push('close') })
    modalManager.openModal({ element: '#bs-child', onOpen: () => calls.push('openChild'), onClose: () => calls.push('closeChild') })
    modalManager.closeModal('#bs-child')
    Modal.getInstance(document.querySelector('#bs-child')).dispose()
    modalManager.closeModal('#bs-modal')
    await Promise.resolve() // onClose: run after the listeners of the "hide.bs.modal" event

    expect(calls).toEqual(['open', 'openChild', 'closeChild', 'close'])
  })

  it('Requests applied after the event ending the animation: the listeners of document see the events in order', async function () {
    const element = document.querySelector('#bs-modal')
    element.classList.add('fade')
    const events = []
    const listener = (event) => events.push(event.type.split('.')[0])
    const types = ['show.bs.modal', 'shown.bs.modal', 'hide.bs.modal', 'hidden.bs.modal']
    types.forEach((type) => document.addEventListener(type, listener))

    modalManager.openModal({ element: '#bs-modal' })
    modalManager.closeModal('#bs-modal') // While opening
    await wait(() => events.includes('hidden'), 1000)
    modalManager.openModal({ element: '#bs-modal' })
    await wait(() => events.filter((type) => type === 'shown').length === 2, 1000)
    modalManager.closeModal('#bs-modal')
    modalManager.openModal({ element: '#bs-modal' }) // While closing
    await wait(() => events.filter((type) => type === 'shown').length === 3, 1000)
    types.forEach((type) => document.removeEventListener(type, listener))

    expect(events).toEqual(['show', 'shown', 'hide', 'hidden', 'show', 'shown', 'hide', 'hidden', 'show', 'shown'])
  })

  it('Instance disposed by the application at the end of the closing: reopened with a new instance', async function () {
    const element = document.querySelector('#bs-modal')
    element.classList.add('fade')
    element.addEventListener('hidden.bs.modal', () => Modal.getInstance(element).dispose())
    const calls = []
    modalManager.openModal({ element: '#bs-modal', onOpen: () => calls.push('open1') })
    await wait(() => calls.includes('open1'), 1000)

    modalManager.closeModal('#bs-modal')
    modalManager.openModal({ element: '#bs-modal', onOpen: () => calls.push('open2') })
    await wait(() => calls.includes('open2'), 1000)

    expect(calls).toEqual(['open1', 'open2'])
    expect(element.classList.contains('show')).toBe(true)
  })

  it('Instance disposed while open: the modal can still be closed', function () {
    const element = document.querySelector('#bs-modal')
    modalManager.openModal({ element: '#bs-modal' })
    Modal.getInstance(element).dispose()

    modalManager.openModal({ element: '#bs-modal' })
    modalManager.closeModal('#bs-modal')

    expect(element.classList.contains('show')).toBe(false)
    expect(document.querySelectorAll('.modal-backdrop')).toHaveLength(0)
  })

  it('Modal removed from the document while being closed, then added again: it can be reopened', async function () {
    const element = document.querySelector('#bs-modal')
    element.classList.add('fade')
    let opened = false
    modalManager.openModal({ element: '#bs-modal', onOpen: () => { opened = true } })
    await wait(() => opened, 1000)

    let hidden = false
    element.addEventListener('hidden.bs.modal', () => { hidden = true })
    modalManager.closeModal('#bs-modal')
    element.remove()
    await wait(() => hidden, 1000)
    document.body.append(element)
    modalManager.openModal({ element: '#bs-modal' })
    await wait(() => element.classList.contains('show'), 1000)

    expect(element.classList.contains('show')).toBe(true)
  })

  it('Closed by a listener of "shown.bs.modal" of the application: onOpen then onClose', async function () {
    const element = document.querySelector('#bs-modal')
    element.addEventListener('shown.bs.modal', () => Modal.getInstance(element).hide(), { once: true })
    const calls = []
    modalManager.openModal({ element: '#bs-modal', onOpen: () => calls.push('open'), onClose: () => calls.push('close') })
    await Promise.resolve()

    expect(calls).toEqual(['open', 'close'])
  })

  it('Content loaded while closing (e.g. openRemoteModal): not removed by the onClose callback of the previous opening', async function () {
    const element = document.querySelector('#bs-modal')
    const content = element.querySelector('.modal-content')
    element.classList.add('fade')
    const calls = []
    modalManager.openModal({ element: '#bs-modal', onOpen: () => calls.push('open1'), onClose: () => { content.innerHTML = '' } })
    await wait(() => calls.includes('open1'), 1000)

    modalManager.closeModal('#bs-modal') // onClose run before the return
    content.innerHTML = 'New content' // E.g. Ajax response
    modalManager.openModal({ element: '#bs-modal', onOpen: () => calls.push('open2') })
    await wait(() => calls.includes('open2'), 1000)

    expect(content.innerHTML).toBe('New content')
  })

  it('Options of the modal in data-bs-* attributes: kept', function () {
    const element = document.querySelector('#bs-modal')
    element.setAttribute('data-bs-focus', 'false')
    modalManager.openModal({ element: '#bs-modal' })

    expect(Modal.getInstance(element)._config.focus).toBe(false)
  })

  it('Modal not found: error in the console', function () {
    vi.spyOn(window.console, 'error').mockImplementation(() => {})
    modalManager.openModal({ element: '#bad-modal' })
    modalManager.closeModal('#bad-modal')

    expect(window.console.error).toHaveBeenCalledTimes(2)
  })

  it('Closed then reopened without animation (engine and Bootstrap): callbacks in order, each run once', function () {
    const element = document.querySelector('#bs-modal')
    element.insertAdjacentHTML('beforeend', '<button type="button" data-bs-toggle="modal" data-bs-target="#bs-modal" class="html-test" id="bs-toggle"></button>')
    const calls = []
    modalManager.openModal({ element: '#bs-modal', onOpen: () => calls.push('open1'), onClose: () => calls.push('close1') })
    modalManager.closeModal('#bs-modal')
    modalManager.openModal({ element: '#bs-modal', onOpen: () => calls.push('open2'), onClose: () => calls.push('close2') })
    modalManager.closeModal('#bs-modal')
    document.querySelector('#bs-toggle').click() // Opened by Bootstrap: no callback
    modalManager.closeModal('#bs-modal')

    expect(calls).toEqual(['open1', 'close1', 'open2', 'close2'])
  })

  it('Reopening requested while closing, but reopened by the application: the next closing is not followed by a reopening', async function () {
    const element = document.querySelector('#bs-modal')
    element.classList.add('fade')
    let opened = false
    modalManager.openModal({ element: '#bs-modal', onOpen: () => { opened = true } })
    await wait(() => opened, 1000)
    element.addEventListener('hidden.bs.modal', () => Modal.getInstance(element).show(), { once: true })

    modalManager.closeModal('#bs-modal')
    modalManager.openModal({ element: '#bs-modal' })
    await wait(() => element.classList.contains('show') && document.querySelectorAll('.modal-backdrop.show').length === 1, 1000)
    await new Promise((resolve) => setTimeout(resolve, 100))
    Modal.getInstance(element).hide() // E.g. closed by the user
    await new Promise((resolve) => setTimeout(resolve, 300))

    expect(element.classList.contains('show')).toBe(false)
  })

  it('Closing requested while opening, but closed by the application: the next opening is not followed by a closing', async function () {
    const element = document.querySelector('#bs-modal')
    element.classList.add('fade')
    let hidden = false
    element.addEventListener('shown.bs.modal', () => Modal.getInstance(element).hide(), { once: true })
    element.addEventListener('hidden.bs.modal', () => { hidden = true }, { once: true })

    modalManager.openModal({ element: '#bs-modal' })
    modalManager.closeModal('#bs-modal')
    await wait(() => hidden, 1000)
    Modal.getInstance(element).show() // E.g. opened by the user
    await new Promise((resolve) => setTimeout(resolve, 300))

    expect(element.classList.contains('show')).toBe(true)
  })

  it('Reopening requested by a listener of "hide.bs.modal" that cancels the closing: the modal stays open, and the next closing is not followed by a reopening', async function () {
    const element = document.querySelector('#bs-modal')
    const calls = []
    modalManager.openModal({ element: '#bs-modal', onOpen: () => calls.push('open1'), onClose: () => calls.push('close1') })
    element.addEventListener('hide.bs.modal', (event) => {
      modalManager.openModal({ element: '#bs-modal', onOpen: () => calls.push('open2'), onClose: () => calls.push('close2') })
      event.preventDefault()
    }, { once: true })

    modalManager.closeModal('#bs-modal')
    await Promise.resolve()
    modalManager.closeModal('#bs-modal')
    await new Promise((resolve) => setTimeout(resolve, 100))

    expect(calls).toEqual(['open1', 'open2', 'close2'])
    expect(element.classList.contains('show')).toBe(false)
  })

  it('Reopened by a listener of "hide.bs.modal": reopened at the end of the closing, with its callbacks', async function () {
    const element = document.querySelector('#bs-modal')
    const calls = []
    modalManager.openModal({ element: '#bs-modal', onOpen: () => calls.push('open1'), onClose: () => calls.push('close1') })
    element.addEventListener('hide.bs.modal', () => {
      modalManager.openModal({ element: '#bs-modal', onOpen: () => calls.push('open2'), onClose: () => calls.push('close2') })
    }, { once: true })

    modalManager.closeModal('#bs-modal')
    await Promise.resolve()

    expect(calls).toEqual(['open1', 'close1', 'open2'])
    expect(element.classList.contains('show')).toBe(true)
  })

  it('Closed by a listener of "hide.bs.modal" whose closing is cancelled by another listener: stays open', async function () {
    const element = document.querySelector('#bs-modal')
    const calls = []
    modalManager.openModal({ element: '#bs-modal', onOpen: () => calls.push('open'), onClose: () => calls.push('close') })
    element.addEventListener('hide.bs.modal', () => modalManager.closeModal('#bs-modal'), { once: true })
    element.addEventListener('hide.bs.modal', (event) => event.preventDefault(), { once: true })

    Modal.getInstance(element).hide() // E.g. closed by the user
    await Promise.resolve()

    expect(calls).toEqual(['open'])
    expect(element.classList.contains('show')).toBe(true)
  })

  it('Error thrown by onOpen: a closing requested during the opening is applied', async function () {
    const element = document.querySelector('#bs-modal')
    element.classList.add('fade')
    let hidden = false
    element.addEventListener('hidden.bs.modal', () => { hidden = true }, { once: true })
    const onError = (event) => event.preventDefault() // Error of onOpen: not reported by Vitest
    window.addEventListener('error', onError)

    modalManager.openModal({ element: '#bs-modal', onOpen: () => { throw new Error('Error in onOpen') } })
    modalManager.closeModal('#bs-modal')
    await wait(() => hidden, 1000)
    window.removeEventListener('error', onError)

    expect(element.classList.contains('show')).toBe(false)
  })

  it('Reopened by onClose: the listeners of "hidden.bs.modal" run before the reopening', function () {
    const element = document.querySelector('#bs-modal')
    const types = ['show.bs.modal', 'shown.bs.modal', 'hide.bs.modal', 'hidden.bs.modal']
    const events = []
    const listener = (event) => events.push(event.type)
    modalManager.openModal({ element: '#bs-modal', onClose: () => modalManager.openModal({ element: '#bs-modal' }) })
    types.forEach((type) => document.addEventListener(type, listener))
    modalManager.closeModal('#bs-modal')
    types.forEach((type) => document.removeEventListener(type, listener))

    expect(events).toEqual(['hide.bs.modal', 'hidden.bs.modal', 'show.bs.modal', 'shown.bs.modal'])
    expect(element.classList.contains('show')).toBe(true)
  })

  it('Reopened then closed while closing: stays closed', async function () {
    const element = document.querySelector('#bs-modal')
    element.classList.add('fade')
    const calls = []
    modalManager.openModal({ element: '#bs-modal', onOpen: () => calls.push('open1'), onClose: () => calls.push('close1') })
    await wait(() => calls.includes('open1'), 1000)

    modalManager.closeModal('#bs-modal')
    modalManager.openModal({ element: '#bs-modal', onOpen: () => calls.push('open2'), onClose: () => calls.push('close2') })
    modalManager.closeModal('#bs-modal')
    await wait(() => document.querySelectorAll('.modal-backdrop').length === 0, 1000)
    await new Promise((resolve) => setTimeout(resolve, 100))

    expect(calls).toEqual(['open1', 'close1'])
    expect(element.classList.contains('show')).toBe(false)
    expect(document.querySelectorAll('.modal-backdrop')).toHaveLength(0)
  })
})
