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
    '@ecommit/crud-bundle/js/crud.js' => [
        'path' => '@ecommit/crud-bundle/js/crud.js',
    ],
    '@ecommit/crud-bundle/js/modal/modal-manager.js' => [
        'path' => '@ecommit/crud-bundle/js/modal/modal-manager.js',
    ],
    '@ecommit/crud-bundle/js/modal/engine/empty.js' => [
        'path' => '@ecommit/crud-bundle/js/modal/engine/empty.js',
    ],
];
