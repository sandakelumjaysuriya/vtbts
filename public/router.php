<?php
// Router script for PHP built-in server.
// Serves static assets directly; everything else -> index.php.

$uri = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$file = __DIR__ . $uri;

if ($uri !== '/' && is_file($file)) {
    return false; // let built-in server serve the asset
}

require __DIR__ . '/index.php';
