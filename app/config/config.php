<?php
define('ROOT_PATH', dirname(__DIR__, 2));
define('STORAGE_PATH', ROOT_PATH . '/storage');

function loadEnv(string $file): void {
    if (!file_exists($file)) return;
    foreach (file($file, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
        $line = trim($line);
        if ($line === '' || str_starts_with($line, '#') || !str_contains($line, '=')) continue;
        [$name, $value] = array_map('trim', explode('=', $line, 2));
        $value = trim($value, "\"'");
        $_ENV[$name] = $value;
        putenv("$name=$value");
    }
}
loadEnv(ROOT_PATH . '/.env');

function env(string $key, $default = null) {
    $value = $_ENV[$key] ?? getenv($key);
    return ($value === false || $value === null || $value === '') ? $default : $value;
}

define('APP_NAME', env('APP_NAME', 'E-Learning'));
define('APP_ENV', env('APP_ENV', 'production'));
define('APP_DEBUG', filter_var(env('APP_DEBUG', false), FILTER_VALIDATE_BOOLEAN));
define('BASEURL', rtrim(env('BASE_URL', 'http://localhost/elearning-mvc/public'), '/'));
date_default_timezone_set(env('APP_TIMEZONE', 'Asia/Jakarta'));

define('DB_HOST', env('DB_HOST', '127.0.0.1'));
define('DB_PORT', env('DB_PORT', '3306'));
define('DB_USER', env('DB_USER', 'root'));
define('DB_PASS', env('DB_PASS', ''));
define('DB_NAME', env('DB_NAME', 'db_elearning'));

define('UPLOAD_MAX_MATERIAL',   (int) env('UPLOAD_MAX_MATERIAL_MB', 10) * 1024 * 1024);
define('UPLOAD_MAX_SUBMISSION', (int) env('UPLOAD_MAX_SUBMISSION_MB', 5) * 1024 * 1024);

ini_set('display_errors', APP_DEBUG ? '1' : '0');
error_reporting(E_ALL);