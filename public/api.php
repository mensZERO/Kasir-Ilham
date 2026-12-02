<?php
declare(strict_types=1);

require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../src/auth.php';
require_once __DIR__ . '/../src/store.php';

// Strict CORS middleware untuk frontend Vercel -> backend PHP Railway
$origin = isset($_SERVER['HTTP_ORIGIN']) ? (string)$_SERVER['HTTP_ORIGIN'] : null;
$requestHost = (string)($_SERVER['HTTP_X_FORWARDED_HOST'] ?? $_SERVER['HTTP_HOST'] ?? '');
$allowedOrigins = parseAllowedOrigins(defined('ALLOWED_ORIGINS') ? ALLOWED_ORIGINS : '');

header('Vary: Origin');
$originAllowed = $origin !== null && isCorsOriginAllowed($origin, $allowedOrigins, $requestHost);
if ($originAllowed) {
    header('Access-Control-Allow-Origin: ' . rtrim(trim($origin), '/'));
    header('Access-Control-Allow-Methods: GET,POST,PUT,PATCH,DELETE,OPTIONS');
    header('Access-Control-Allow-Headers: Content-Type,Authorization,X-CSRF-Token');
}

$method = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
if ($method === 'OPTIONS') {
    if ($origin !== null && !$originAllowed) {
        jsonResponse(['message' => 'Origin tidak diizinkan oleh CORS.'], 403);
    }
    http_response_code(204);
    exit;
}

// Normalisasi rute: dukung query ?route=... maupun REST path /api/...
$route = trim((string)($_GET['route'] ?? ''), '/');
$pathId = trim((string)($_GET['id'] ?? ''));

if ($route === '') {
    $uriPath = (string)(parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/');
    if (str_starts_with($uriPath, '/api/')) {
        $route = trim(substr($uriPath, 5), '/');
    } elseif ($uriPath === '/api') {
        $route = '';
    }
}

// Petakan dynamic path REST seperti products/{id}, products/{id}/restock, transactions/{id}/void
if (preg_match('#^products/([^/]+)/restock$#', $route, $m)) {
    $route = 'products/restock';
    $pathId = urldecode($m[1]);
} elseif (preg_match('#^products/([^/]+)$#', $route, $m) && !in_array($m[1], ['update', 'restock', 'delete'], true)) {
    $pathId = urldecode($m[1]);
    if ($method === 'PUT') {
        $route = 'products/update';
    } elseif ($method === 'DELETE') {
        $route = 'products/delete';
    }
} elseif (preg_match('#^transactions/([^/]+)/void$#', $route, $m)) {
    $route = 'transactions/void';
    $pathId = urldecode($m[1]);
}

function readJsonBody(): array
{
    $raw = file_get_contents('php://input');
    if (!is_string($raw) || trim($raw) === '') {
        return $_POST;
    }
    $decoded = json_decode($raw, true);
    return is_array($decoded) ? $decoded : [];
}

function getBearerTokenFromHeaders(): ?string
{
    $authHeader = $_SERVER['HTTP_AUTHORIZATION'] ?? $_SERVER['REDIRECT_HTTP_AUTHORIZATION'] ?? '';
    if (!is_string($authHeader) || !str_starts_with($authHeader, 'Bearer ')) {
        return null;
    }
    $token = trim(substr($authHeader, 7));
    return $token !== '' ? $token : null;
}

function requireAdminAuth(): array
{
    // 1. Prioritaskan Bearer token (untuk frontend Vercel -> backend Railway)
    $bearer = getBearerTokenFromHeaders();
    if ($bearer !== null) {
        $parsed = verifyAuthToken($bearer);
        if (!$parsed || !isUserSessionValid($parsed)) {
            jsonResponse(['message' => 'Sesi login tidak valid atau telah berakhir.'], 401);
        }
        return $parsed;
    }

    // 2. Fallback ke PHP Session + CSRF (untuk UI PHP lokal)
    ensurePhpSessionStarted();
    $user = $_SESSION['user'] ?? null;
    if (!is_array($user) || !isUserSessionValid($user)) {
        unset($_SESSION['user']);
        jsonResponse(['message' => 'Silakan login terlebih dahulu.'], 401);
    }
    return $user;
}

function requireSessionCsrfIfNoBearer(): void
{
    if (getBearerTokenFromHeaders() !== null) {
        return;
    }
    ensurePhpSessionStarted();
    $headerToken = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? null;
    $bodyToken = $_POST['csrf_token'] ?? null;
    $token = is_string($headerToken) ? $headerToken : (is_string($bodyToken) ? $bodyToken : null);
    if (!verifyCsrfToken($token)) {
        jsonResponse(['message' => 'Token keamanan (CSRF) tidak valid. Muat ulang halaman dan coba lagi.'], 403);
    }
}

try {
    if ($route === 'health' && $method === 'GET') {
        jsonResponse([
            'ok' => true,
            'runtime' => 'php',
            'storage' => resolveStorageDriver(),
        ]);
    }

    if ($route === 'auth/status' && $method === 'GET') {
        jsonResponse(getAuthStatus());
    }

    if ($route === 'auth/setup' && $method === 'POST') {
        if (isset($_COOKIE['kasir_ilham_sid'])) {
            ensurePhpSessionStarted();
            if (!empty($_SESSION['csrf_token'])) {
                requireSessionCsrfIfNoBearer();
            }
        }
        $body = readJsonBody();
        $user = bootstrapFirstAdmin(
            (string)($body['username'] ?? ''),
            (string)($body['fullName'] ?? ''),
            (string)($body['password'] ?? '')
        );
        $token = signAuthToken($user);
        if ($origin === null || $originAllowed) {
            ensurePhpSessionStarted();
            session_regenerate_id(true);
            $_SESSION['user'] = $user;
        }
        jsonResponse(['token' => $token, 'user' => $user], 201);
    }

    if ($route === 'auth/login' && $method === 'POST') {
        if (isset($_COOKIE['kasir_ilham_sid'])) {
            ensurePhpSessionStarted();
            if (!empty($_SESSION['csrf_token'])) {
                requireSessionCsrfIfNoBearer();
            }
        }
        $body = readJsonBody();
        $user = authenticateUser(
            (string)($body['username'] ?? ''),
            (string)($body['password'] ?? '')
        );
        $token = signAuthToken($user);
        if ($origin === null || $originAllowed) {
            ensurePhpSessionStarted();
            session_regenerate_id(true);
            $_SESSION['user'] = $user;
        }
        jsonResponse(['token' => $token, 'user' => $user]);
    }

    if ($route === 'auth/logout' && $method === 'POST') {
        requireSessionCsrfIfNoBearer();
        ensurePhpSessionStarted();
        unset($_SESSION['user']);
        jsonResponse(['ok' => true]);
    }

    // Semua rute berikut memerlukan autentikasi admin
    $currentUser = requireAdminAuth();

    if ($route === 'auth/me' && $method === 'GET') {
        jsonResponse(['user' => $currentUser]);
    }

    if ($route === 'store-settings' && $method === 'GET') {
        jsonResponse(getStoreSettings());
    }

    if ($route === 'store-settings' && $method === 'PUT') {
        requireSessionCsrfIfNoBearer();
        $body = readJsonBody();
        jsonResponse(updateStoreSettings($body, $currentUser));
    }

    if ($route === 'products' && $method === 'GET') {
        jsonResponse(listProducts());
    }

    if ($route === 'products' && $method === 'POST') {
        requireSessionCsrfIfNoBearer();
        $body = readJsonBody();
        jsonResponse(createProduct($body, $currentUser), 201);
    }

    if ($route === 'products/update' && $method === 'PUT') {
        requireSessionCsrfIfNoBearer();
        $body = readJsonBody();
        jsonResponse(updateProduct($pathId, $body, $currentUser));
    }

    if ($route === 'products/restock' && $method === 'PATCH') {
        requireSessionCsrfIfNoBearer();
        $body = readJsonBody();
        jsonResponse(restockProduct($pathId, (int)round((float)($body['qty'] ?? 0)), $currentUser));
    }

    if ($route === 'products/delete' && $method === 'DELETE') {
        requireSessionCsrfIfNoBearer();
        deleteProduct($pathId, $currentUser);
        jsonResponse(['ok' => true]);
    }

    if ($route === 'transactions/my-today' && $method === 'GET') {
        jsonResponse(listMyTodayTransactions($currentUser));
    }

    if ($route === 'transactions' && $method === 'POST') {
        requireSessionCsrfIfNoBearer();
        $body = readJsonBody();
        jsonResponse(checkoutTransaction($body, $currentUser), 201);
    }

    if ($route === 'transactions/void' && $method === 'POST') {
        requireSessionCsrfIfNoBearer();
        $body = readJsonBody();
        jsonResponse(voidTransaction($pathId, $currentUser, (string)($body['reason'] ?? '')));
    }

    if ($route === 'reports/daily' && $method === 'GET') {
        $date = isset($_GET['date']) ? (string)$_GET['date'] : null;
        jsonResponse(getDailyReport($date));
    }

    if ($route === 'reports/export-csv' && $method === 'GET') {
        $date = isset($_GET['date']) ? (string)$_GET['date'] : null;
        $report = getDailyReport($date);
        $csv = buildDailyCsv($report);
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="laporan-penjualan-' . $report['date'] . '.csv"');
        echo $csv;
        exit;
    }

    if ($route === 'audit-logs' && $method === 'GET') {
        $limit = isset($_GET['limit']) ? (int)$_GET['limit'] : 300;
        jsonResponse(listActivityLogs($limit));
    }

    jsonResponse(['message' => 'Endpoint tidak ditemukan.'], 404);
} catch (Throwable $e) {
    $msg = $e->getMessage();
    $status = 400;
    if (str_contains($msg, 'tidak sesuai')) {
        $status = 401;
    } elseif (str_contains($msg, 'sudah diaktivasi') || str_contains($msg, 'dinonaktifkan')) {
        $status = 409;
    } elseif (str_contains($msg, 'tidak ditemukan')) {
        $status = 404;
    }
    jsonResponse(['message' => $msg], $status);
}
