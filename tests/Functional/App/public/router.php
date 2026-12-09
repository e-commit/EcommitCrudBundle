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

// @legacy PHP < 8.4: the built-in web server (used by Panther) does not send the missing files with an extension
// (e.g. the JavaScript files served by AssetMapper in debug mode) to index.php
$uri = $_SERVER['REQUEST_URI'] ?? null;
$path = is_string($uri) ? parse_url($uri, \PHP_URL_PATH) : null;
if (is_string($path) && is_file(__DIR__.$path)) {
    return false; // Existing file: served by the built-in web server
}

require __DIR__.'/index.php';
