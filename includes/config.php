<?php
/**
 * MAZOOQ Tea - Core Configuration & Database Connection
 */
if (ob_get_level() === 0) {
    ob_start();
}
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

define('DB_HOST', '127.0.0.1');
define('DB_NAME', 'mazooq_tea');
define('DB_USER', 'root');
define('DB_PASS', '');

// Auto-detect base URL (e.g. /mazooq)
$scriptName = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '');
$baseUrl = '/mazooq';
if (preg_match('#^(.*?/mazooq)(/|$)#', $scriptName, $m)) {
    $baseUrl = $m[1];
}
define('BASE_URL', $baseUrl);

function db(): PDO {
    static $pdo = null;
    if ($pdo === null) {
        $dsn = 'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4';
        $pdo = new PDO($dsn, DB_USER, DB_PASS, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]);
    }
    return $pdo;
}

function get_setting(string $key, $default = ''): string {
    static $cache = null;
    if ($cache === null) {
        $cache = [];
        try {
            $rows = db()->query("SELECT setting_key, setting_value FROM settings")->fetchAll();
            foreach ($rows as $r) {
                $cache[$r['setting_key']] = (string)($r['setting_value'] ?? '');
            }
        } catch (Throwable $e) {
            return (string)$default;
        }
    }
    return $cache[$key] ?? (string)$default;
}

function refresh_settings_cache(): void {
    // Settings are loaded per-request; redirect after POST clears static cache.
}
