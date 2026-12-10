<?php
/**
 * HUMANITARIAN360 - main configuration.
 *
 * Default values match a fresh WAMP install (MySQL user "root" with an empty password).
 * Change them here, or create config/config.local.php returning an array with the same
 * structure to override only what you need (that file is never overwritten).
 */
$config = [
    'db' => [
        'host'    => getenv('H360_DB_HOST') ?: '127.0.0.1',
        'port'    => (int) (getenv('H360_DB_PORT') ?: 3306),
        'name'    => getenv('H360_DB_NAME') ?: 'humanitarian360',
        'user'    => getenv('H360_DB_USER') ?: 'root',
        'pass'    => getenv('H360_DB_PASS') !== false ? getenv('H360_DB_PASS') : '',
        'charset' => 'utf8mb4',
    ],
    'app' => [
        'name'             => 'HUMANITARIAN360',
        'env'              => 'local',        // "local" or "production"
        'base_path'        => 'auto',         // "auto" detects /humanitarian360; or set e.g. '/humanitarian360'
        'timezone'         => 'Asia/Colombo',
        'session_name'     => 'H360SESSID',
        'session_lifetime' => 7200,           // idle timeout in seconds
        'max_login_fails'  => 5,              // failed attempts before temporary lock
        'lock_minutes'     => 15,
        'upload_max_bytes' => 2 * 1024 * 1024,
    ],
];

$local = __DIR__ . '/config.local.php';
if (is_file($local)) {
    $config = array_replace_recursive($config, (array) require $local);
}

return $config;
