<?php
declare(strict_types=1);

define('ROOT', dirname(__DIR__));
define('APP', ROOT . '/app');
define('STORAGE', ROOT . '/storage');
define('UPLOADS', ROOT . '/uploads');

error_reporting(E_ALL & ~E_DEPRECATED & ~E_USER_DEPRECATED);
ini_set('display_errors', getenv('APP_DEBUG') ? '1' : '0');
ini_set('log_errors', '1');
ini_set('error_log', STORAGE . '/php-error.log');
date_default_timezone_set('Asia/Dhaka');

if (!is_dir(STORAGE)) {
    @mkdir(STORAGE, 0755, true);
}
if (!is_dir(UPLOADS)) {
    @mkdir(UPLOADS, 0755, true);
}

$https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
    || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');

session_name('pf_sess');
session_set_cookie_params([
    'lifetime' => 0,
    'path'     => '/',
    'secure'   => $https,
    'httponly' => true,
    'samesite' => 'Lax',
]);
session_start();

require APP . '/lib/Parsedown.php';
require APP . '/helpers.php';
require APP . '/db.php';
require APP . '/upgrades.php';
require APP . '/auth.php';
require APP . '/github.php';
