/*
 * This file is part of the EcommitCrudBundle package.
 *
 * (c) E-commit <contact@e-commit.fr>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

import runCallback from '@e-commit/crud-bundle/js/callback.js'

export function openModal (options) {
  const element = document.querySelector(options.element)
  runCallback(options.onOpen, element)

  document.addEventListener('testEngineClose', function () {
    runCallback(options.onClose, element)
  }, { once: true })
}

export function closeModal (element) {
  document.querySelectorAll(element + ' .content').forEach((content) => content.remove())
  document.dispatchEvent(new CustomEvent('testEngineClose'))
}
