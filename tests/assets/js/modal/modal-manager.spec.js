/*
 * This file is part of the EcommitCrudBundle package.
 *
 * (c) E-commit <contact@e-commit.fr>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

import * as modalManager from '@ecommit/crud-bundle/js/modal/modal-manager.js'
import wait from './../wait.js'
import { off, on } from './../dom.js'
import * as testEngine from './engine/test.js'
import * as emptyEngine from '@ecommit/crud-bundle/js/modal/engine/empty.js'

it('Get engine when not defined', function () {
  modalManager.defineEngine(null)

  spyOn(window.console, 'error')

  const engine = modalManager.getEngine()
  expect(window.console.error).toHaveBeenCalledWith('Engine not defined')

  expect(engine).toBeUndefined()
})

describe('Test Modal-manager with spy engine', function () {
  beforeEach(function () {
    document.body.insertAdjacentHTML('beforeend', '<div id="test-modal"><div class="content"></div></div>')
    this.spyEngine = {
      opened: false,
      openModal: function (options) {
        this.opened = true
      },
      closeModal: function (element) {
        this.opened = false
      }
    }
    spyOn(this.spyEngine, 'openModal').and.callThrough()
    spyOn(this.spyEngine, 'closeModal').and.callThrough()

    modalManager.defineEngine(this.spyEngine)

    jasmine.Ajax.install()
    jasmine.Ajax.stubRequest(/goodRequest/).andReturn({
      status: 200,
      response: 'OK',
      responseText: 'OK'
    })
  })

  afterEach(function () {
    document.querySelectorAll('.html-test').forEach((element) => element.remove())
    document.querySelectorAll('#test-modal').forEach((element) => element.remove())
    jasmine.Ajax.uninstall()
  })

  it('Test openModal', function () {
    modalManager.openModal({
      element: '#test-modal'
    })

    expect(this.spyEngine.openModal).toHaveBeenCalled()
    expect(this.spyEngine.closeModal).not.toHaveBeenCalled()
  })

  it('Test openModal without element option', function () {
    spyOn(window.console, 'error')
    modalManager.openModal({})
    expect(window.console.error).toHaveBeenCalledWith('Value required: element')
  })

  it('Test closeModal', function () {
    modalManager.closeModal('#test-modal')

    expect(this.spyEngine.openModal).not.toHaveBeenCalled()
    expect(this.spyEngine.closeModal).toHaveBeenCalled()
  })

  it('Test auto openModal', function () {
    document.body.insertAdjacentHTML('beforeend', '<a href="#" class="html-test" id="linkToTest" data-ec-crud-toggle="modal" data-ec-crud-modal-element="#test-modal">Go !</a>')

    document.querySelector('#linkToTest').click()

    expect(this.spyEngine.openModal).toHaveBeenCalled()
    expect(this.spyEngine.closeModal).not.toHaveBeenCalled()
  })

  it('Test auto openModal with child', function () {
    document.body.insertAdjacentHTML('beforeend', '<a href="#" class="html-test" id="linkToTest" data-ec-crud-toggle="modal" data-ec-crud-modal-element="#test-modal"><span id="childToTest">Go !</span></a>')

    document.querySelector('#childToTest').click()

    expect(this.spyEngine.openModal).toHaveBeenCalled()
    expect(this.spyEngine.closeModal).not.toHaveBeenCalled()
  })

  it('Test auto openModal canceled', function () {
    on('ec-crud-modal-auto-before', '#linkToTest', function (event) {
      event.preventDefault()
    })
    document.body.insertAdjacentHTML('beforeend', '<a href="#" class="html-test" data-ec-crud-toggle="modal" id="linkToTest" data-ec-crud-modal-element="#test-modal">Go !</a>')

    document.querySelector('#linkToTest').click()

    expect(this.spyEngine.openModal).not.toHaveBeenCalled()
    expect(this.spyEngine.closeModal).not.toHaveBeenCalled()

    off('ec-crud-modal-auto-before', '#linkToTest')
  })

  it('Test auto openRemoteModal - link', async function () {
    document.body.insertAdjacentHTML('beforeend', '<a href="#" class="html-test" data-ec-crud-toggle="remote-modal" id="linkToTest" data-ec-crud-modal-element="#test-modal" data-ec-crud-modal-element-content="#test-modal .content" data-ec-crud-modal-url="/goodRequest">Go !</a>')

    document.querySelector('#linkToTest').click()
    await wait(() => {
      return this.spyEngine.opened
    })

    expect(this.spyEngine.openModal).toHaveBeenCalled()
    expect(this.spyEngine.closeModal).not.toHaveBeenCalled()
    expect(jasmine.Ajax.requests.mostRecent().url).toMatch('/goodRequest')
    expect(jasmine.Ajax.requests.mostRecent().method).toBe('POST')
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
      return this.spyEngine.opened
    })

    expect(this.spyEngine.openModal).toHaveBeenCalled()
    expect(this.spyEngine.closeModal).not.toHaveBeenCalled()
    expect(jasmine.Ajax.requests.mostRecent().url).toMatch('/goodRequest')
    expect(jasmine.Ajax.requests.mostRecent().method).toBe('POST')
  })

  it('Test auto openRemoteModal - link with href', async function () {
    document.body.insertAdjacentHTML('beforeend', '<a href="/goodRequest" class="html-test" data-ec-crud-toggle="remote-modal" id="linkToTest" data-ec-crud-modal-element="#test-modal" data-ec-crud-modal-element-content="#test-modal .content">Go !</a>')

    document.querySelector('#linkToTest').click()
    await wait(() => {
      return this.spyEngine.opened
    })

    expect(this.spyEngine.openModal).toHaveBeenCalled()
    expect(this.spyEngine.closeModal).not.toHaveBeenCalled()
    expect(jasmine.Ajax.requests.mostRecent().url).toMatch('/goodRequest')
    expect(jasmine.Ajax.requests.mostRecent().method).toBe('POST')
  })

  it('Test auto openRemoteModal - link - prioriry url attr', async function () {
    document.body.insertAdjacentHTML('beforeend', '<a href="/badRequest" class="html-test" data-ec-crud-toggle="remote-modal" id="linkToTest" data-ec-crud-modal-element="#test-modal" data-ec-crud-modal-element-content="#test-modal .content" data-ec-crud-modal-url="/goodRequest">Go !</a>')

    document.querySelector('#linkToTest').click()
    await wait(() => {
      return this.spyEngine.opened
    })

    expect(this.spyEngine.openModal).toHaveBeenCalled()
    expect(this.spyEngine.closeModal).not.toHaveBeenCalled()
    expect(jasmine.Ajax.requests.mostRecent().url).toMatch('/goodRequest')
    expect(jasmine.Ajax.requests.mostRecent().method).toBe('POST')
  })

  it('Test auto openRemoteModal - link - canceled', async function () {
    on('ec-crud-remote-modal-auto-before', '#linkToTest', function (event) {
      event.preventDefault()
    })
    document.body.insertAdjacentHTML('beforeend', '<a href="#" class="html-test" data-ec-crud-toggle="remote-modal" id="linkToTest" data-ec-crud-modal-element="#test-modal" data-ec-crud-modal-element-content="#test-modal .content" data-ec-crud-modal-url="/goodRequest">Go !</a>')

    document.querySelector('#linkToTest').click()
    await wait(() => {
      return this.spyEngine.opened
    }, 500)

    expect(this.spyEngine.openModal).not.toHaveBeenCalled()
    expect(this.spyEngine.closeModal).not.toHaveBeenCalled()
    expect(jasmine.Ajax.requests.mostRecent()).toBeUndefined()

    off('ec-crud-remote-modal-auto-before', '#linkToTest')
  })

  it('Test auto openRemoteModal - button', async function () {
    document.body.insertAdjacentHTML('beforeend', '<button class="html-test" data-ec-crud-toggle="remote-modal" id="buttonToTest" data-ec-crud-modal-element="#test-modal" data-ec-crud-modal-element-content="#test-modal .content" data-ec-crud-modal-url="/goodRequest">Go !</button>')

    document.querySelector('#buttonToTest').click()
    await wait(() => {
      return this.spyEngine.opened
    })

    expect(this.spyEngine.openModal).toHaveBeenCalled()
    expect(this.spyEngine.closeModal).not.toHaveBeenCalled()
    expect(jasmine.Ajax.requests.mostRecent().url).toMatch('/goodRequest')
    expect(jasmine.Ajax.requests.mostRecent().method).toBe('POST')
  })

  it('Test auto openRemoteModal - button with child', async function () {
    document.body.insertAdjacentHTML('beforeend', '<button class="html-test" data-ec-crud-toggle="remote-modal" id="buttonToTest" data-ec-crud-modal-element="#test-modal" data-ec-crud-modal-element-content="#test-modal .content" data-ec-crud-modal-url="/goodRequest"><span id="childToTest">Go !</span></button>')

    document.querySelector('#childToTest').click()
    await wait(() => {
      return this.spyEngine.opened
    })

    expect(this.spyEngine.openModal).toHaveBeenCalled()
    expect(this.spyEngine.closeModal).not.toHaveBeenCalled()
    expect(jasmine.Ajax.requests.mostRecent().url).toMatch('/goodRequest')
    expect(jasmine.Ajax.requests.mostRecent().method).toBe('POST')
  })

  it('Test auto openRemoteModal - button - canceled', async function () {
    on('ec-crud-remote-modal-auto-before', '#buttonToTest', function (event) {
      event.preventDefault()
    })
    document.body.insertAdjacentHTML('beforeend', '<button class="html-test" data-ec-crud-toggle="remote-modal" id="buttonToTest" data-ec-crud-modal-element="#test-modal" data-ec-crud-modal-element-content="#test-modal .content" data-ec-crud-modal-url="/goodRequest">Go !</button>')

    document.querySelector('#buttonToTest').click()
    await wait(() => {
      return this.spyEngine.opened
    }, 500)

    expect(this.spyEngine.openModal).not.toHaveBeenCalled()
    expect(this.spyEngine.closeModal).not.toHaveBeenCalled()
    expect(jasmine.Ajax.requests.mostRecent()).toBeUndefined()

    off('ec-crud-remote-modal-auto-before', '#buttonToTest')
  })
})

describe('Test Modal-manager with test engine', function () {
  beforeEach(function () {
    modalManager.defineEngine(testEngine)
    document.body.insertAdjacentHTML('beforeend', '<div id="test-modal"><div class="content"></div></div>')

    jasmine.Ajax.install()
    jasmine.Ajax.stubRequest(/goodRequest/).andReturn({
      status: 200,
      response: 'OK',
      responseText: 'OK'
    })
    jasmine.Ajax.stubRequest(/error404/).andReturn({
      status: 404,
      response: 'Page not found !',
      responseText: 'Page not found !'
    })
  })

  afterEach(function () {
    document.querySelectorAll('#test-modal').forEach((element) => element.remove())
    jasmine.Ajax.uninstall()
  })

  describe('Test Modal-manager.defineEngine/getEngine', function () {
    it('getEngine is testEngine', function () {
      expect(modalManager.getEngine()).toEqual(testEngine)
    })

    it('Define empty engine', function () {
      modalManager.defineEngine(emptyEngine)
      expect(modalManager.getEngine()).toEqual(emptyEngine)
    })

    it('Test openModal with onOpen and onClose options', async function () {
      const callbackOpen = jasmine.createSpy('open')
      const callbackClose = jasmine.createSpy('close')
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
      const callbackOpen = jasmine.createSpy('open')
      const callbackClose = jasmine.createSpy('close')

      modalManager.openRemoteModal({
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

      await wait(() => {
        return document.querySelector('#test-modal .content').textContent.length > 0
      })

      expect(callbackOpen).toHaveBeenCalledWith(document.querySelector('#test-modal'))
      expect(callbackClose).not.toHaveBeenCalled()
      expect(jasmine.Ajax.requests.mostRecent().url).toMatch('/goodRequest')
      expect(jasmine.Ajax.requests.mostRecent().method).toBe('POST')
      expect(document.querySelector('#test-modal .content').innerHTML).toBe('OK')
    })

    it('Test openRemoteModal without option', function () {
      spyOn(window.console, 'error')
      modalManager.openRemoteModal({})
      expect(window.console.error).toHaveBeenCalledWith('Value required: url')
      expect(window.console.error).toHaveBeenCalledWith('Value required: element')
      expect(window.console.error).toHaveBeenCalledWith('Value required: elementContent')
    })

    it('Test openRemoteModal without element option', function () {
      spyOn(window.console, 'error')
      const callbackOpen = jasmine.createSpy('open')
      const callbackClose = jasmine.createSpy('close')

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
      expect(jasmine.Ajax.requests.mostRecent()).toBeUndefined()
    })

    it('Test openRemoteModal with ajaxOptions.onSuccess', async function () {
      const callbackOpen = jasmine.createSpy('open')
      const callbackClose = jasmine.createSpy('close')
      const callbackSuccess1 = jasmine.createSpy('success1')
      const callbackSuccess2 = jasmine.createSpy('success2')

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
      expect(jasmine.Ajax.requests.mostRecent().url).toMatch('/goodRequest')
      expect(jasmine.Ajax.requests.mostRecent().method).toBe('POST')
      expect(document.querySelector('#test-modal .content').innerHTML).toBe('OK')
    })

    it('Test openRemoteModal with ajaxOptions.onSuccess without parameter', async function () {
      const callbackOpen = jasmine.createSpy('open')
      const callbackSuccess = jasmine.createSpy('success')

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
      const callbackOpen = jasmine.createSpy('open')
      const callbackClose = jasmine.createSpy('close')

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
      expect(jasmine.Ajax.requests.mostRecent().url).toMatch('/goodRequest')
      expect(jasmine.Ajax.requests.mostRecent().method).toBe('PUT')
      expect(document.querySelector('#test-modal .content').innerHTML).toBe('OK')
    })

    it('Test openRemoteModal with bad request', async function () {
      const callbackOpen = jasmine.createSpy('open')
      const callbackClose = jasmine.createSpy('close')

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
      expect(jasmine.Ajax.requests.mostRecent().url).toMatch('/error404')
      expect(jasmine.Ajax.requests.mostRecent().method).toBe('POST')
      expect(document.querySelector('#test-modal .content').innerHTML).toBe('')
    })
  })
})
