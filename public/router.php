<?php
declare(strict_types=1);

$uriPath = (string)(parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/');

// Arahkan semua endpoint /api dan /api/* ke api.php
if ($uriPath === '/api' || str_starts_with($uriPath, '/api/')) {
    require __DIR__ . '/api.php';
    return true;
}

// Layani file statis jika ada di folder public/
$candidate = __DIR__ . $uriPath;
if ($uriPath !== '/' && is_file($candidate)) {
    return false;
}

// Default: halaman aplikasi PHP
require __DIR__ . '/index.php';
return true;
