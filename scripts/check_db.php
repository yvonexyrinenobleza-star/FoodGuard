<?php
declare(strict_types=1);

require dirname(__DIR__) . '/includes/bootstrap.php';

try {
    $pdo = db();
    echo 'Database connection: PASS' . PHP_EOL;
    echo 'Users: ' . (int) $pdo->query('SELECT COUNT(*) FROM users')->fetchColumn() . PHP_EOL;
    echo 'Security flags: ' . (int) $pdo->query('SELECT COUNT(*) FROM security_flags')->fetchColumn() . PHP_EOL;
} catch (Throwable $e) {
    error_log('FoodGuard database check failed.');
    fwrite(STDERR, 'Database connection: FAIL' . PHP_EOL);
    exit(1);
}
