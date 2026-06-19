<?php
define('DB_HOST', '127.0.1.28');
define('DB_NAME', 'online_office');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_CHARSET', 'utf8mb4');

define('APP_URL', (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? 'https' : 'http') . '://' . ($_SERVER['HTTP_HOST'] ?? 'localhost'));
define('APP_NAME', 'Online Office');
define('FILE_TOKEN_SECRET', 'oo-file-secret-2024-xK9mP2qR');
