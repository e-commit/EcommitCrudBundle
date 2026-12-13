/*
 * This file is part of the EcommitCrudBundle package.
 *
 * (c) E-commit <contact@e-commit.fr>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

import runCallback from '../../callback.js'
import { getElement } from '../../options-resolver.js'

export function openModal (options) {
  runCallback(options.onOpen, getElement(options.element))
}

export function closeModal (element) {
  // Nothing is displayed, so nothing to close: the onClose callbacks are never run (see documentation)
}
