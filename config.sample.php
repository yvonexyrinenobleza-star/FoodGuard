<?php
declare(strict_types=1);

define('DB_HOST', getenv('FG_DB_HOST') ?: '127.0.0.1');
define('DB_PORT', getenv('FG_DB_PORT') ?: '3306');
define('DB_NAME', getenv('FG_DB_NAME') ?: 'foodguard_db');
define('DB_USER', getenv('FG_DB_USER') ?: 'root');
define('DB_PASS', getenv('FG_DB_PASS') ?: '');
define('APP_NAME', 'FoodGuard');
define('UPLOAD_DIR', dirname(__DIR__) . '/uploads/');
define('MAX_UPLOAD_BYTES', 5 * 1024 * 1024);
