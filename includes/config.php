<?php
declare(strict_types=1);
// Update these values to match your hosting account / XAMPP MySQL settings.
define('DB_HOST', '127.0.0.1');
define('DB_NAME', 'nextwave_fms');
define('DB_USER', 'root');
define('DB_PASS', '');
define('APP_NAME', 'NEXTWAVE Financial Management System');
define('APP_BASE_URL', '/nextwave_fms'); // Example: '/nextwave-fms' when installed in a subfolder

function db(): PDO {
    static $pdo = null;
    if ($pdo instanceof PDO) return $pdo;
    $dsn = 'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4';
    $pdo = new PDO($dsn, DB_USER, DB_PASS, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);
    return $pdo;
}
