<?php
// Kredensial lokal disimpan di config.local.php, yang tidak diunggah ke GitHub.
// Pada hosting, set environment variable KAS_RT_ADMIN_PASSWORD.
$localConfig = __DIR__ . '/config.local.php';
if (is_file($localConfig)) {
    require $localConfig;
} elseif (!defined('ADMIN_PASSWORD')) {
    $environmentPassword = getenv('KAS_RT_ADMIN_PASSWORD');
    define('ADMIN_PASSWORD', $environmentPassword === false ? '' : $environmentPassword);
}
