<?php

/**
 * Router script for the bundled portable PHP built-in web server.
 *
 * Serves existing static files under `public/` directly and forwards all
 * other requests to Laravel's front controller (`public/index.php`).
 */

$publicPath = __DIR__ . DIRECTORY_SEPARATOR . 'public';
$uri = urldecode(parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/');

if ($uri !== '/' && file_exists($publicPath . $uri) && !is_dir($publicPath . $uri)) {
    return false;
}

$_SERVER['SCRIPT_FILENAME'] = $publicPath . DIRECTORY_SEPARATOR . 'index.php';
require_once $publicPath . DIRECTORY_SEPARATOR . 'index.php';

