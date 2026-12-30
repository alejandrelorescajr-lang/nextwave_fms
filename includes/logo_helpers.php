<?php
declare(strict_types=1);

if (!function_exists('fms_pdo')) {
    function fms_pdo(?PDO $pdo = null): PDO {
        if ($pdo instanceof PDO) {
            return $pdo;
        }
        if (function_exists('db')) {
            return db();
        }
        throw new RuntimeException('No PDO connection available (db() not found).');
    }
}

if (!function_exists('fms_resolve_pdo')) {
    function fms_resolve_pdo(?PDO $pdo = null): ?PDO {
        if ($pdo instanceof PDO) {
            return $pdo;
        }
        if (function_exists('db')) {
            return db();
        }
        foreach (['pdo', 'conn', 'db', 'dbh'] as $name) {
            if (isset($GLOBALS[$name]) && $GLOBALS[$name] instanceof PDO) {
                return $GLOBALS[$name];
            }
        }
        return null;
    }
}

if (!function_exists('fms_get_setting')) {
    function fms_get_setting(?PDO $pdo, string $key, string $default = ''): string {
        try {
            $conn = fms_pdo($pdo);
            $stmt = $conn->prepare('SELECT setting_value FROM app_settings WHERE setting_key = ? LIMIT 1');
            $stmt->execute([$key]);
            $val = $stmt->fetchColumn();
            return ($val !== false && $val !== null) ? (string)$val : $default;
        } catch (Throwable $e) {
            return $default;
        }
    }
}

if (!function_exists('fms_set_setting')) {
    function fms_set_setting(?PDO $pdo, string $key, string $value, string $updatedBy = 'admin'): bool {
        $conn = fms_pdo($pdo);
        $stmt = $conn->prepare('
            INSERT INTO app_settings (setting_key, setting_value, updated_by)
            VALUES (?, ?, ?)
            ON DUPLICATE KEY UPDATE
                setting_value = VALUES(setting_value),
                updated_by = VALUES(updated_by),
                updated_at = CURRENT_TIMESTAMP
        ');
        return $stmt->execute([$key, $value, $updatedBy]);
    }
}

if (!function_exists('fms_get_logo_url')) {
    function fms_get_logo_url(?PDO $pdo, string $basePath = ''): string {
        $logo = trim(fms_get_setting($pdo, 'company_logo', ''));
        if ($logo === '') {
            return '';
        }
        $rel = ltrim($logo, '/');
        if (!file_exists(__DIR__ . '/../' . $rel)) {
            return '';
        }
        if ($basePath === '' && defined('APP_BASE_URL')) {
            $basePath = (string)APP_BASE_URL;
        }
        $prefix = rtrim($basePath, '/');
        return ($prefix !== '' ? $prefix : '') . '/' . $rel;
    }
}

