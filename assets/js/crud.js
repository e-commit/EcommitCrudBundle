/*
 * This file is part of the EcommitCrudBundle package.
 *
 * (c) E-commit <contact@e-commit.fr>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

import { click, sendForm, sendRequest, updateDom } from './ajax.js'
import { closeModal, openModal } from './modal/modal-manager.js'
import { getElement } from './options-resolver.js'

const ready = (callback) => {
  if (document.readyState !== 'loading') callback()
  else document.addEventListener('DOMContentLoaded', callback)
}

// The listeners are added by only one copy of the module (e.g. two builds on the same page): otherwise each click would
// be handled twice (two requests)
const LISTENERS_KEY = Symbol.for('ecommit.crudbundle.crud.listeners')

ready(function () {
  if (globalThis[LISTENERS_KEY] === true) {
    return
  }
  globalThis[LISTENERS_KEY] = true

  document.addEventListener('submit', function (event) {
    if (event.target.matches('form[data-ec-crud-toggle="search-form"]')) {
      onSubmitCrudSearchForm(event)
    }

    if (event.target.matches('[data-ec-crud-toggle="display-settings"] form')) {
      onCrudDisplaySettingsSubmit(event)
    }
  })

  document.addEventListener('click', function (event) {
    if (event.target.closest('button[data-ec-crud-toggle="search-reset"]')) {
      onResetCrudSearchForm(event)
    }

    if (event.target.closest('button[data-ec-crud-toggle="display-settings-button"]')) {
      onCrudDisplaySettingsOpen(event)
    }

    if (event.target.closest('button[data-ec-crud-toggle="display-settings-check-all-columns"]')) {
      onCrudDisplaySettingsCheckAllColumns(event)
    }

    if (event.target.closest('button[data-ec-crud-toggle="display-settings-uncheck-all-columns"]')) {
      onCrudDisplaySettingsUncheckAllColumns(event)
    }

    if (event.target.closest('button[data-ec-crud-toggle="display-settings-reset"]')) {
      onCrudDisplaySettingsReset(event)
    }
  })
})

function onSubmitCrudSearchForm (event) {
  event.preventDefault()

  const form = event.target
  const searchContainer = getElement('#' + form.getAttribute('data-ec-crud-search-id'))
  const listContainer = getElement('#' + form.getAttribute('data-ec-crud-list-id'))

  sendForm(form, {
    responseDataType: 'json',
    onSuccess: function (json, response) {
      updateDom(searchContainer, 'update', json.render_search)
      updateDom(listContainer, 'update', json.render_list)
    }
  }).catch((error) => console.error(error))
}

function onResetCrudSearchForm (event) {
  const button = event.target.closest('button[data-ec-crud-toggle="search-reset"]')
  const searchContainer = getElement('#' + button.getAttribute('data-ec-crud-search-id'))
  const listContainer = getElement('#' + button.getAttribute('data-ec-crud-list-id'))

  click(button, {
    responseDataType: 'json',
    onSuccess: function (json, response) {
      updateDom(searchContainer, 'update', json.render_search)
      updateDom(listContainer, 'update', json.render_list)
    }
  }).catch((error) => console.error(error))
}

function onCrudDisplaySettingsOpen (event) {
  const button = event.target.closest('button[data-ec-crud-toggle="display-settings-button"]')
  const displaySettingsContainer = getElement('#' + button.getAttribute('data-ec-crud-display-settings'))
  const isModal = displaySettingsContainer.getAttribute('data-ec-crud-modal') === '1'

  if (isModal) {
    openDisplaySettings(displaySettingsContainer)

    return
  }

  if (!displaySettingsContainer.hidden) {
    closeDisplaySettings(displaySettingsContainer)
  } else {
    openDisplaySettings(displaySettingsContainer)
  }
}

function onCrudDisplaySettingsCheckAllColumns (event) {
  const button = event.target.closest('button[data-ec-crud-toggle="display-settings-check-all-columns"]')
  button.parentNode.closest('div[data-ec-crud-toggle="display-settings"]').querySelectorAll('input[type=checkbox]').forEach(checkbox => {
    checkbox.checked = true
  })
}

function onCrudDisplaySettingsUncheckAllColumns (event) {
  const button = event.target.closest('button[data-ec-crud-toggle="display-settings-uncheck-all-columns"]')
  button.parentNode.closest('div[data-ec-crud-toggle="display-settings"]').querySelectorAll('input[type=checkbox]').forEach(checkbox => {
    checkbox.checked = false
  })
}

function onCrudDisplaySettingsReset (event) {
  const button = event.target.closest('button[data-ec-crud-toggle="display-settings-reset"]')
  const displaySettingsContainer = button.parentNode.closest('div[data-ec-crud-toggle="display-settings"]')
  const listContainer = getElement('#' + displaySettingsContainer.getAttribute('data-ec-crud-list-id'))

  closeDisplaySettings(displaySettingsContainer)

  sendRequest({
    url: button.getAttribute('data-ec-crud-reset-url'),
    update: listContainer
  }).catch((error) => console.error(error))
}

function onCrudDisplaySettingsSubmit (event) {
  event.preventDefault()
  const form = event.target

  const displaySettingsContainer = form.parentNode.closest('div[data-ec-crud-toggle="display-settings"]')
  const listContainer = getElement('#' + displaySettingsContainer.getAttribute('data-ec-crud-list-id'))

  closeDisplaySettings(displaySettingsContainer)

  sendForm(form, {
    responseDataType: 'json',
    onSuccess: function (json, response) {
      const displaySettingsContainerId = displaySettingsContainer.getAttribute('id') // Backup before deletion (by updateDom)
      updateDom(listContainer, 'update', json.render_list)
      if (!json.form_is_valid) {
        openDisplaySettings(getElement('#' + displaySettingsContainerId))
      }
    }
  }).catch((error) => console.error(error))
}

function openDisplaySettings (displaySettingsContainer) {
  const isModal = displaySettingsContainer.getAttribute('data-ec-crud-modal') === '1'
  if (isModal) {
    openModal({
      element: displaySettingsContainer
    })
  } else {
    // "hidden" attribute rather than "style": compatible with a strict Content Security Policy (inline styles refused)
    displaySettingsContainer.hidden = false
  }
}

function closeDisplaySettings (displaySettingsContainer) {
  const isModal = displaySettingsContainer.getAttribute('data-ec-crud-modal') === '1'

  if (isModal) {
    closeModal(displaySettingsContainer)
  } else {
    displaySettingsContainer.hidden = true
  }
}
