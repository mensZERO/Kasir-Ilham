<?php
declare(strict_types=1);

define('APP_ROOT', __DIR__);
define('DATA_DIR', APP_ROOT . DIRECTORY_SEPARATOR . 'data');
define('DATA_FILE', DATA_DIR . DIRECTORY_SEPARATOR . 'store.json');

// Muat file .env sederhana jika ada (untuk lokal tanpa Docker/Railway)
$envFile = APP_ROOT . DIRECTORY_SEPARATOR . '.env';
if (is_file($envFile) && is_readable($envFile)) {
    $lines = file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    if (is_array($lines)) {
        foreach ($lines as $line) {
            $trimmed = trim($line);
            if ($trimmed === '' || str_starts_with($trimmed, '#') || !str_contains($trimmed, '=')) {
                continue;
            }
            [$k, $v] = explode('=', $trimmed, 2);
            $key = trim($k);
            $val = trim($v, " \t\n\r\0\x0B\"'");
            if ($key !== '' && getenv($key) === false) {
                putenv("{$key}={$val}");
                $_ENV[$key] = $val;
            }
        }
    }
}

function envValue(string $key, string $default = ''): string
{
    $val = getenv($key);
    if ($val === false) {
        $val = $_ENV[$key] ?? $_SERVER[$key] ?? $default;
    }
    return trim((string)$val);
}

// Zona waktu aplikasi (WIB: Asia/Jakarta, WITA: Asia/Makassar, WIT: Asia/Jayapura)
$timezone = envValue('APP_TIMEZONE', 'Asia/Jakarta') ?: 'Asia/Jakarta';
date_default_timezone_set($timezone);

// Driver database opsional: 'supabase' | 'mysql' | 'json' (kosong = deteksi otomatis)
define('DB_DRIVER', envValue('DB_DRIVER'));

// Konfigurasi MySQL / MariaDB (XAMPP / Laragon / phpMyAdmin untuk mode offline)
define('MYSQL_HOST', envValue('MYSQL_HOST', '127.0.0.1') ?: '127.0.0.1');
define('MYSQL_PORT', envValue('MYSQL_PORT', '3306') ?: '3306');
define('MYSQL_DATABASE', envValue('MYSQL_DATABASE'));
define('MYSQL_USER', envValue('MYSQL_USER', 'root') ?: 'root');
define('MYSQL_PASSWORD', envValue('MYSQL_PASSWORD'));

// Konfigurasi opsional untuk deployment online (Supabase + Railway + Vercel)
define('ADMIN_PASSCODE', envValue('ADMIN_PASSCODE'));
define('SUPABASE_URL', rtrim(envValue('SUPABASE_URL'), '/'));
define('SUPABASE_SERVICE_ROLE_KEY', envValue('SUPABASE_SERVICE_ROLE_KEY'));
define('SESSION_SECRET', envValue('SESSION_SECRET'));
define('ALLOWED_ORIGINS', envValue('ALLOWED_ORIGINS'));

// Mulai sesi PHP hanya untuk UI lokal berbasis HTML (tidak wajib untuk API Bearer token)
function ensurePhpSessionStarted(): void
{
    if (session_status() === PHP_SESSION_NONE && !headers_sent()) {
        $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
            || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
        session_set_cookie_params([
            'lifetime' => 60 * 60 * 12,
            'path' => '/',
            'httponly' => true,
            'samesite' => 'Lax',
            'secure' => $isHttps,
        ]);
        session_name('kasir_ilham_sid');
        session_start();
    }
}
