<?php
declare(strict_types=1);

function getTokenSigningSecret(): string
{
    $secret = defined('SESSION_SECRET') ? trim((string)SESSION_SECRET) : '';
    if (strlen($secret) >= 16) {
        return $secret;
    }
    // Fallback deterministik berbasis path/key jika SESSION_SECRET belum diisi di lokal
    $fallbackSeed = (defined('SUPABASE_SERVICE_ROLE_KEY') ? SUPABASE_SERVICE_ROLE_KEY : '')
        . '|' . APP_ROOT
        . '|kasir-ilham-php-session';
    return hash('sha256', $fallbackSeed);
}

function base64UrlEncode(string $data): string
{
    return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
}

function base64UrlDecode(string $data): string|false
{
    $remainder = strlen($data) % 4;
    if ($remainder > 0) {
        $data .= str_repeat('=', 4 - $remainder);
    }
    return base64_decode(strtr($data, '-_', '+/'), true);
}

function signAuthToken(array $user, int $ttlSeconds = 43200): string
{
    $payload = [
        'sub' => (string)($user['id'] ?? ''),
        'username' => (string)($user['username'] ?? ''),
        'fullName' => (string)($user['fullName'] ?? ''),
        'role' => (string)($user['role'] ?? 'admin'),
        'exp' => time() + $ttlSeconds,
    ];
    $encoded = base64UrlEncode((string)json_encode($payload, JSON_UNESCAPED_UNICODE));
    $sig = base64UrlEncode(hash_hmac('sha256', $encoded, getTokenSigningSecret(), true));
    return $encoded . '.' . $sig;
}

function verifyAuthToken(string $token): ?array
{
    $parts = explode('.', trim($token));
    if (count($parts) !== 2) {
        return null;
    }
    [$encoded, $sig] = $parts;
    if ($encoded === '' || $sig === '') {
        return null;
    }

    $expectedSig = base64UrlEncode(hash_hmac('sha256', $encoded, getTokenSigningSecret(), true));
    if (!hash_equals($expectedSig, $sig)) {
        return null;
    }

    $rawJson = base64UrlDecode($encoded);
    if ($rawJson === false) {
        return null;
    }

    $payload = json_decode($rawJson, true);
    if (!is_array($payload)) {
        return null;
    }

    if (
        empty($payload['sub']) ||
        empty($payload['username']) ||
        empty($payload['role']) ||
        !isset($payload['exp']) ||
        !is_numeric($payload['exp'])
    ) {
        return null;
    }

    if ((int)$payload['exp'] < time()) {
        return null;
    }

    if ($payload['role'] !== 'admin' && $payload['role'] !== 'pegawai') {
        return null;
    }

    return [
        'id' => (string)$payload['sub'],
        'username' => (string)$payload['username'],
        'fullName' => (string)($payload['fullName'] ?? ''),
        'role' => (string)$payload['role'],
    ];
}

function parseAllowedOrigins(string $raw): array
{
    if (trim($raw) === '') {
        return [];
    }
    $items = array_map(fn(string $item) => rtrim(trim($item), '/'), explode(',', $raw));
    return array_values(array_filter($items, fn(string $item) => $item !== '' && $item !== '*'));
}

function isCorsOriginAllowed(?string $origin, array $allowedOrigins, ?string $requestHost = null): bool
{
    if ($origin === null) {
        return false;
    }
    $normalized = rtrim(trim($origin), '/');
    if ($normalized === '') {
        return false;
    }
    if (in_array($normalized, $allowedOrigins, true)) {
        return true;
    }
    $parsed = parse_url($normalized);
    if (!is_array($parsed) || empty($parsed['host'])) {
        return false;
    }
    $originHost = $parsed['host'] . (isset($parsed['port']) ? ':' . $parsed['port'] : '');
    if ($requestHost !== null && $requestHost !== '' && $originHost === $requestHost) {
        return true;
    }
    $appEnv = envValue('APP_ENV', 'development');
    if ($appEnv !== 'production' && in_array($parsed['host'], ['localhost', '127.0.0.1'], true)) {
        return true;
    }
    return false;
}
