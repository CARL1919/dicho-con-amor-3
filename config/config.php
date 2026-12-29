<?php
define('DB_HOST',    'localhost');
define('DB_PORT',    '3306');
define('DB_NAME',    'dicho_con_amor_ia');     // En un hosting: el nombre de tu base
define('DB_USER',    PHP_OS_FAMILY === 'Windows' ? 'root' : 'dca_ia');   // En un hosting: tu usuario, entre comillas
define('DB_PASS',    PHP_OS_FAMILY === 'Windows' ? '' : 'dca_local_2026');   // En un hosting: tu contraseña, entre comillas
define('DB_CHARSET', 'utf8mb4');
// Detecta automáticamente la carpeta del proyecto, incluso si está anidada.
$_dca_root = realpath(dirname(__DIR__));
$_dca_docroot = isset($_SERVER['DOCUMENT_ROOT']) ? realpath($_SERVER['DOCUMENT_ROOT']) : false;
$_dca_relative = ($_dca_root && $_dca_docroot && str_starts_with($_dca_root, $_dca_docroot))
    ? str_replace('\\', '/', substr($_dca_root, strlen($_dca_docroot)))
    : '';
$_dca_relative = '/' . trim($_dca_relative, '/') . (trim($_dca_relative, '/') !== '' ? '/' : '');
$_dca_scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https://' : 'http://';
$_dca_host = $_SERVER['HTTP_HOST'] ?? 'localhost';
define('BASE_URL', $_dca_scheme . $_dca_host . $_dca_relative);
define('BASE_PATH',  dirname(__DIR__) . '/');
define('DEBUG',      false);
date_default_timezone_set('America/Lima');
