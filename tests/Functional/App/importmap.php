<?php

declare(strict_types=1);

/*
 * This file is part of the EcommitCrudBundle package.
 *
 * (c) E-commit <contact@e-commit.fr>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

return [
    'app' => [
        'path' => './assets/js/app.js',
        'entrypoint' => true,
    ],
    '@e-commit/crud-bundle/js/crud.js' => [
        'path' => '@e-commit/crud-bundle/js/crud.js',
    ],
    '@e-commit/crud-bundle/js/modal/modal-manager.js' => [
        'path' => '@e-commit/crud-bundle/js/modal/modal-manager.js',
    ],
    '@e-commit/crud-bundle/js/modal/engine/empty.js' => [
        'path' => '@e-commit/crud-bundle/js/modal/engine/empty.js',
    ],
];
