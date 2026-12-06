<?php
// Local development only: php -S localhost:8000 dev-router.php
$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
if ($path !== '/' && is_file(__DIR__ . $path) && !preg_match('#^/(app|storage)/#', $path)) {
    return false;
}
require __DIR__ . '/index.php';
