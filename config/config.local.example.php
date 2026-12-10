<?php
/**
 * Copy this file to config.local.php and edit. Only the keys you list override config.php.
 * config.local.php is never overwritten by updates.
 */
return [
    'db' => [
        'host' => '127.0.0.1',
        'port' => 3306,            // WAMP MySQL default; change if you use another port (e.g. 3307)
        'name' => 'humanitarian360',
        'user' => 'root',
        'pass' => '',              // default WAMP root password is empty
    ],
    'app' => [
        'env' => 'local',          // set to 'production' on a live server (hides demo accounts + local reset links)
        // 'base_path' => '/humanitarian360',   // only needed if auto-detection fails
        // 'timezone'  => 'Asia/Colombo',
    ],
];
