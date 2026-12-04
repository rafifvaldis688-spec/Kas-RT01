<?php
// Kredensial lokal disimpan di config.local.php, yang tidak diunggah ke GitHub.
// Pada hosting, set environment variable KAS_RT_ADMIN_PASSWORD.
$localConfig = __DIR__ . '/config.local.php';
if (is_file($localConfig)) {
    require $localConfig;
}

if (!defined('ADMIN_PASSWORD')) {
    $environmentPassword = getenv('KAS_RT_ADMIN_PASSWORD');
    define('ADMIN_PASSWORD', $environmentPassword === false ? '' : $environmentPassword);
}
if (!defined('DB_HOST')) define('DB_HOST', getenv('KAS_RT_DB_HOST') ?: 'localhost');
if (!defined('DB_NAME')) define('DB_NAME', getenv('KAS_RT_DB_NAME') ?: 'laporan_kas_rt');
if (!defined('DB_USER')) define('DB_USER', getenv('KAS_RT_DB_USER') ?: 'root');
if (!defined('DB_PASS')) {
    $databasePassword = getenv('KAS_RT_DB_PASS');
    define('DB_PASS', $databasePassword === false ? '' : $databasePassword);
}
