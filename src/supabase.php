<?php
declare(strict_types=1);

require_once __DIR__ . '/helpers.php';

function isSupabaseConfigured(): bool
{
    return defined('SUPABASE_URL')
        && defined('SUPABASE_SERVICE_ROLE_KEY')
        && SUPABASE_URL !== ''
        && SUPABASE_SERVICE_ROLE_KEY !== '';
}

function sbHttpRequest(string $method, string $path, ?array $body = null, array $extraHeaders = []): array
{
    if (!isSupabaseConfigured()) {
        throw new RuntimeException('SUPABASE_URL dan SUPABASE_SERVICE_ROLE_KEY belum dikonfigurasi.');
    }

    $url = SUPABASE_URL . '/rest/v1' . $path;
    $headers = array_merge([
        'apikey: ' . SUPABASE_SERVICE_ROLE_KEY,
        'Authorization: Bearer ' . SUPABASE_SERVICE_ROLE_KEY,
        'Content-Type: application/json',
        'Accept: application/json',
    ], $extraHeaders);

    $payload = $body !== null ? json_encode($body, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) : null;

    if (function_exists('curl_init')) {
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_CUSTOMREQUEST => $method,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HTTPHEADER => $headers,
            CURLOPT_TIMEOUT => 20,
        ]);
        if ($payload !== null) {
            curl_setopt($ch, CURLOPT_POSTFIELDS, $payload);
        }
        $raw = curl_exec($ch);
        $status = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $curlErr = curl_error($ch);
        curl_close($ch);

        if ($raw === false) {
            throw new RuntimeException('Koneksi ke Supabase gagal: ' . $curlErr);
        }
    } else {
        $context = stream_context_create([
            'http' => [
                'method' => $method,
                'header' => implode("\r\n", $headers),
                'content' => $payload ?? '',
                'ignore_errors' => true,
                'timeout' => 20,
            ],
        ]);
        $raw = @file_get_contents($url, false, $context);
        $status = 500;
        if (isset($http_response_header[0]) && preg_match('/\s(\d{3})\s/', $http_response_header[0], $m)) {
            $status = (int)$m[1];
        }
        if ($raw === false) {
            throw new RuntimeException('Koneksi ke Supabase gagal.');
        }
    }

    $decoded = $raw !== '' ? json_decode((string)$raw, true) : null;
    if ($status >= 400) {
        $errMsg = is_array($decoded) && !empty($decoded['message'])
            ? (string)$decoded['message']
            : "Supabase error HTTP {$status}";
        throw new RuntimeException($errMsg);
    }

    return is_array($decoded) ? $decoded : [];
}

function sbRpc(string $fnName, array $params = []): mixed
{
    return sbHttpRequest('POST', '/rpc/' . rawurlencode($fnName), $params);
}

function sbMapStoreSettingsRow(array $row): array
{
    $mapped = [
        'storeName' => (string)$row['store_name'],
        'address' => (string)$row['address'],
        'phone' => (string)$row['phone'],
        'cashierName' => (string)$row['cashier_name'],
        'receiptFooter' => (string)$row['receipt_footer'],
    ];
    if (isset($row['purchase_discount']) && is_array($row['purchase_discount'])) {
        $mapped['purchaseDiscount'] = normalizePurchaseDiscountConfig($row['purchase_discount']);
    }
    return $mapped;
}

function sbMapProductRow(array $row): array
{
    return [
        'id' => (string)$row['id'],
        'sku' => (string)$row['sku'],
        'name' => (string)$row['name'],
        'category' => (string)$row['category'],
        'unit' => (string)$row['unit'],
        'buyPrice' => (int)$row['buy_price'],
        'sellPrice' => (int)$row['sell_price'],
        'stock' => (int)$row['stock'],
        'minStock' => (int)$row['min_stock'],
        'updatedAt' => (string)$row['updated_at'],
    ];
}

function sbMapTransactionRow(array $row): array
{
    $items = [];
    foreach (($row['transaction_items'] ?? []) as $item) {
        $mappedItem = [
            'productId' => (string)$item['product_id'],
            'sku' => (string)$item['sku'],
            'name' => (string)$item['name'],
            'unit' => (string)$item['unit'],
            'qty' => (int)$item['qty'],
            'sellPrice' => (int)$item['sell_price'],
            'buyPrice' => (int)$item['buy_price'],
            'subtotal' => (int)$item['subtotal'],
        ];
        if ((int)($item['discount'] ?? 0) > 0) {
            $mappedItem['discount'] = (int)$item['discount'];
        }
        $items[] = $mappedItem;
    }

    $tx = [
        'id' => (string)$row['id'],
        'invoiceNumber' => (string)$row['invoice_number'],
        'createdAt' => (string)$row['created_at'],
        'cashierName' => (string)$row['cashier_name'],
        'paymentMethod' => (string)$row['payment_method'],
        'subtotal' => (int)$row['subtotal'],
        'discount' => (int)$row['discount'],
        'total' => (int)$row['total'],
        'totalProfit' => (int)$row['total_profit'],
        'cashPaid' => (int)$row['cash_paid'],
        'changeAmount' => (int)$row['change_amount'],
        'status' => (string)($row['status'] ?? 'selesai'),
        'items' => $items,
    ];
    if (!empty($row['cashier_id'])) {
        $tx['cashierId'] = (string)$row['cashier_id'];
    }
    if ((int)($row['item_discount_total'] ?? 0) > 0) {
        $tx['itemDiscountTotal'] = (int)$row['item_discount_total'];
    }
    if (!empty($row['voided_at'])) {
        $tx['voidedAt'] = (string)$row['voided_at'];
    }
    if (!empty($row['voided_by'])) {
        $tx['voidedBy'] = (string)$row['voided_by'];
    }
    if (!empty($row['void_reason'])) {
        $tx['voidReason'] = (string)$row['void_reason'];
    }
    return $tx;
}

function sbMapActivityLogRow(array $row): array
{
    $entry = [
        'id' => (string)$row['id'],
        'createdAt' => (string)$row['created_at'],
        'actorId' => (string)$row['actor_id'],
        'actorUsername' => (string)$row['actor_username'],
        'actorName' => (string)$row['actor_name'],
        'actorRole' => (string)$row['actor_role'],
        'action' => (string)$row['action'],
        'targetType' => (string)$row['target_type'],
        'targetName' => (string)$row['target_name'],
        'detail' => (string)$row['detail'],
    ];
    if (!empty($row['target_id'])) {
        $entry['targetId'] = (string)$row['target_id'];
    }
    return $entry;
}

function sbAppendActivityLog(array $actor, string $action, string $targetType, ?string $targetId, string $targetName, string $detail): void
{
    try {
        sbHttpRequest('POST', '/activity_logs', [
            'id' => 'log-' . time() . '-' . bin2hex(random_bytes(2)),
            'created_at' => (new DateTimeImmutable('now'))->format(DateTimeInterface::ATOM),
            'actor_id' => $actor['id'],
            'actor_username' => $actor['username'],
            'actor_name' => $actor['fullName'],
            'actor_role' => $actor['role'],
            'action' => $action,
            'target_type' => $targetType,
            'target_id' => $targetId,
            'target_name' => $targetName,
            'detail' => $detail,
        ]);
    } catch (Throwable) {
        // Jangan gagalkan operasi utama jika logging gagal
    }
}

function sbGetAuthStatus(): array
{
    $envPass = trim(ADMIN_PASSCODE);
    $rows = sbHttpRequest('GET', '/users?select=id&role=eq.admin&active=eq.true&limit=1');
    return [
        'needsSetup' => $envPass === '' && count($rows) === 0,
        'envPasscodeActive' => $envPass !== '',
    ];
}

function sbIsUserSessionValid(array $user): bool
{
    if (($user['role'] ?? '') !== 'admin' || empty($user['id'])) {
        return false;
    }
    if ($user['id'] === 'env-admin') {
        return trim(ADMIN_PASSCODE) !== '';
    }
    $rows = sbHttpRequest('GET', '/users?select=id,role,active&id=eq.' . rawurlencode((string)$user['id']) . '&limit=1');
    if (count($rows) === 0) {
        return false;
    }
    return !empty($rows[0]['active']) && ($rows[0]['role'] ?? '') === 'admin';
}

function sbBootstrapFirstAdmin(string $username, string $fullName, string $password): array
{
    if (trim(ADMIN_PASSCODE) !== '') {
        throw new RuntimeException('Aktivasi awal dinonaktifkan karena ADMIN_PASSCODE sudah dikonfigurasi di server.');
    }
    $existing = sbHttpRequest('GET', '/users?select=id&role=eq.admin&active=eq.true&limit=1');
    if (count($existing) > 0) {
        throw new RuntimeException('Akun admin sudah diaktivasi sebelumnya.');
    }

    $uErr = validateUsername($username);
    if ($uErr !== null) throw new RuntimeException($uErr);
    $pErr = validatePassword($password);
    if ($pErr !== null) throw new RuntimeException($pErr);
    if (mb_strlen(trim($fullName)) < 2) {
        throw new RuntimeException('Nama lengkap admin wajib diisi.');
    }

    $adminUsername = mb_strtolower(trim($username));
    $nowIso = (new DateTimeImmutable('now'))->format(DateTimeInterface::ATOM);
    $adminId = 'usr-' . time() . '-adm';

    $created = sbHttpRequest('POST', '/users', [
        'id' => $adminId,
        'username' => $adminUsername,
        'full_name' => trim($fullName),
        'role' => 'admin',
        'password_hash' => password_hash($password, PASSWORD_DEFAULT),
        'active' => true,
        'created_at' => $nowIso,
    ], ['Prefer: return=representation']);

    $row = $created[0] ?? ['id' => $adminId, 'username' => $adminUsername, 'full_name' => trim($fullName), 'role' => 'admin'];
    $authUser = [
        'id' => (string)$row['id'],
        'username' => (string)$row['username'],
        'fullName' => (string)$row['full_name'],
        'role' => 'admin',
    ];
    sbAppendActivityLog($authUser, 'auth_setup', 'auth', $authUser['id'], $authUser['username'], 'Aktivasi akun Admin pertama');
    return $authUser;
}

function sbAuthenticateUser(string $username, string $password): array
{
    $normUser = mb_strtolower(trim($username));
    if ($normUser === '' || $password === '') {
        throw new RuntimeException('Username dan password wajib diisi.');
    }

    $envPass = trim(ADMIN_PASSCODE);
    if ($envPass !== '' && $normUser === 'admin' && hash_equals($envPass, $password)) {
        $envUser = [
            'id' => 'env-admin',
            'username' => 'admin',
            'fullName' => 'Administrator',
            'role' => 'admin',
        ];
        sbAppendActivityLog($envUser, 'auth_login', 'auth', $envUser['id'], $envUser['username'], 'Masuk sebagai Admin (Env Passcode)');
        return $envUser;
    }

    $rows = sbHttpRequest('GET', '/users?select=*&username=eq.' . rawurlencode($normUser) . '&limit=1');
    if (count($rows) === 0) {
        throw new RuntimeException('Username atau password admin tidak sesuai.');
    }
    $user = $rows[0];
    if (empty($user['active']) || ($user['role'] ?? '') !== 'admin' || !password_verify($password, (string)($user['password_hash'] ?? ''))) {
        throw new RuntimeException('Username atau password admin tidak sesuai.');
    }

    $authUser = [
        'id' => (string)$user['id'],
        'username' => (string)$user['username'],
        'fullName' => (string)$user['full_name'],
        'role' => 'admin',
    ];
    sbAppendActivityLog($authUser, 'auth_login', 'auth', $authUser['id'], $authUser['username'], 'Masuk sebagai Admin (Pengelola)');
    return $authUser;
}

function sbGetStoreSettings(): array
{
    $rows = sbHttpRequest('GET', '/store_settings?select=*&id=eq.1&limit=1');
    if (count($rows) === 0) {
        return [
            'storeName' => 'Kasir Ilham',
            'address' => 'Jl. Merdeka No. 18, Kel. Sukamaju',
            'phone' => '0812-3456-7890',
            'cashierName' => 'Ibu Sari',
            'receiptFooter' => 'Terima kasih! Barang yang sudah dibeli tidak dapat ditukar.',
            'purchaseDiscount' => defaultPurchaseDiscountConfig(),
        ];
    }
    $mapped = sbMapStoreSettingsRow($rows[0]);
    if (!isset($mapped['purchaseDiscount'])) {
        $mapped['purchaseDiscount'] = defaultPurchaseDiscountConfig();
    }
    return $mapped;
}

function sbUpdateStoreSettings(array $patch, array $actor): array
{
    $current = sbGetStoreSettings();
    $purchaseDiscount = normalizePurchaseDiscountConfig($patch['purchaseDiscount'] ?? $current['purchaseDiscount']);
    $next = [
        'storeName' => trim((string)($patch['storeName'] ?? $current['storeName'])) ?: $current['storeName'],
        'address' => trim((string)($patch['address'] ?? $current['address'])) ?: $current['address'],
        'phone' => trim((string)($patch['phone'] ?? $current['phone'])) ?: $current['phone'],
        'cashierName' => trim((string)($patch['cashierName'] ?? $current['cashierName'])) ?: $current['cashierName'],
        'receiptFooter' => trim((string)($patch['receiptFooter'] ?? $current['receiptFooter'])) ?: $current['receiptFooter'],
        'purchaseDiscount' => $purchaseDiscount,
    ];

    $rows = sbHttpRequest('POST', '/store_settings?on_conflict=id', [
        'id' => 1,
        'store_name' => $next['storeName'],
        'address' => $next['address'],
        'phone' => $next['phone'],
        'cashier_name' => $next['cashierName'],
        'receipt_footer' => $next['receiptFooter'],
        'purchase_discount' => $purchaseDiscount,
        'updated_at' => (new DateTimeImmutable('now'))->format(DateTimeInterface::ATOM),
    ], ['Prefer: resolution=merge-duplicates,return=representation']);

    $result = isset($rows[0]) ? sbMapStoreSettingsRow($rows[0]) : $next;
    $promoSummary = !empty($purchaseDiscount['enabled'])
        ? (implode(', ', array_map(fn($t) => '>= ' . formatRupiah($t['minPurchase']) . ' (' . $t['discountPct'] . '%)', $purchaseDiscount['tiers'])) ?: 'Aktif')
        : 'Nonaktif';
    sbAppendActivityLog($actor, 'settings_update', 'settings', '1', $next['storeName'], "Alamat: {$next['address']} · Diskon Per-Beli: {$promoSummary}");
    return $result;
}

function sbListProducts(): array
{
    $rows = sbHttpRequest('GET', '/products?select=*&order=updated_at.desc');
    return array_map('sbMapProductRow', $rows);
}

function sbCreateProduct(array $input, array $actor): array
{
    $err = validateProductInput($input);
    if ($err !== null) throw new RuntimeException($err);

    $skuUpper = mb_strtoupper(trim((string)$input['sku']));
    $dup = sbHttpRequest('GET', '/products?select=id&sku=eq.' . rawurlencode($skuUpper) . '&limit=1');
    if (count($dup) > 0) {
        throw new RuntimeException("Kode SKU \"{$skuUpper}\" sudah digunakan produk lain.");
    }

    $category = in_array($input['category'] ?? '', PRODUCT_CATEGORIES, true) ? $input['category'] : 'Lainnya';
    $rows = sbHttpRequest('POST', '/products', [
        'id' => 'prd-' . time() . '-' . bin2hex(random_bytes(2)),
        'sku' => $skuUpper,
        'name' => trim((string)$input['name']),
        'category' => $category,
        'unit' => trim((string)$input['unit']),
        'buy_price' => (int)round((float)$input['buyPrice']),
        'sell_price' => (int)round((float)$input['sellPrice']),
        'stock' => (int)round((float)$input['stock']),
        'min_stock' => (int)round((float)$input['minStock']),
        'updated_at' => (new DateTimeImmutable('now'))->format(DateTimeInterface::ATOM),
    ], ['Prefer: return=representation']);

    $created = sbMapProductRow($rows[0]);
    sbAppendActivityLog(
        $actor,
        'product_create',
        'product',
        $created['id'],
        $created['name'],
        "SKU {$created['sku']} · Harga jual " . formatRupiah($created['sellPrice']) . " · Stok awal {$created['stock']} {$created['unit']}"
    );
    return $created;
}

function sbUpdateProduct(string $id, array $input, array $actor): array
{
    $err = validateProductInput($input);
    if ($err !== null) throw new RuntimeException($err);

    $existingRows = sbHttpRequest('GET', '/products?select=*&id=eq.' . rawurlencode($id) . '&limit=1');
    if (count($existingRows) === 0) {
        throw new RuntimeException('Produk tidak ditemukan.');
    }
    $before = sbMapProductRow($existingRows[0]);

    $skuUpper = mb_strtoupper(trim((string)$input['sku']));
    $dup = sbHttpRequest('GET', '/products?select=id&sku=eq.' . rawurlencode($skuUpper) . '&id=neq.' . rawurlencode($id) . '&limit=1');
    if (count($dup) > 0) {
        throw new RuntimeException("Kode SKU \"{$skuUpper}\" sudah digunakan produk lain.");
    }

    $category = in_array($input['category'] ?? '', PRODUCT_CATEGORIES, true) ? $input['category'] : $before['category'];
    $rows = sbHttpRequest('PATCH', '/products?id=eq.' . rawurlencode($id), [
        'sku' => $skuUpper,
        'name' => trim((string)$input['name']),
        'category' => $category,
        'unit' => trim((string)$input['unit']),
        'buy_price' => (int)round((float)$input['buyPrice']),
        'sell_price' => (int)round((float)$input['sellPrice']),
        'stock' => (int)round((float)$input['stock']),
        'min_stock' => (int)round((float)$input['minStock']),
        'updated_at' => (new DateTimeImmutable('now'))->format(DateTimeInterface::ATOM),
    ], ['Prefer: return=representation']);

    $updated = sbMapProductRow($rows[0]);
    sbAppendActivityLog($actor, 'product_update', 'product', $updated['id'], $updated['name'], describeProductChange($before, $updated));
    return $updated;
}

function sbRestockProduct(string $id, int $addQty, array $actor): array
{
    if ($addQty <= 0) {
        throw new RuntimeException('Jumlah tambah stok minimal 1.');
    }
    $existingRows = sbHttpRequest('GET', '/products?select=*&id=eq.' . rawurlencode($id) . '&limit=1');
    if (count($existingRows) === 0) {
        throw new RuntimeException('Produk tidak ditemukan.');
    }
    $prev = sbMapProductRow($existingRows[0]);
    $newStock = $prev['stock'] + $addQty;

    $rows = sbHttpRequest('PATCH', '/products?id=eq.' . rawurlencode($id), [
        'stock' => $newStock,
        'updated_at' => (new DateTimeImmutable('now'))->format(DateTimeInterface::ATOM),
    ], ['Prefer: return=representation']);

    $updated = sbMapProductRow($rows[0]);
    sbAppendActivityLog(
        $actor,
        'product_restock',
        'product',
        $updated['id'],
        $updated['name'],
        "Tambah +{$addQty} {$updated['unit']} (stok {$prev['stock']} -> {$updated['stock']})"
    );
    return $updated;
}

function sbDeleteProduct(string $id, array $actor): void
{
    $existingRows = sbHttpRequest('GET', '/products?select=*&id=eq.' . rawurlencode($id) . '&limit=1');
    if (count($existingRows) === 0) {
        throw new RuntimeException('Produk tidak ditemukan.');
    }
    $target = sbMapProductRow($existingRows[0]);
    sbHttpRequest('DELETE', '/products?id=eq.' . rawurlencode($id));
    sbAppendActivityLog(
        $actor,
        'product_delete',
        'product',
        $target['id'],
        $target['name'],
        "SKU {$target['sku']} · Sisa stok terakhir {$target['stock']} {$target['unit']}"
    );
}

function sbCheckoutTransaction(array $input, array $actor): array
{
    $items = $input['items'] ?? null;
    if (!is_array($items) || count($items) === 0) {
        throw new RuntimeException('Keranjang belanja masih kosong.');
    }

    $cartDiscountMode = ($input['discountType'] ?? 'rp') === 'pct' ? 'pct' : 'rp';
    $rawCartDiscountVal = isset($input['discountValue']) ? (float)$input['discountValue'] : (float)($input['discount'] ?? 0);

    if (!empty($input['useAutoDiscount'])) {
        $products = sbListProducts();
        $priceMap = [];
        foreach ($products as $p) {
            $priceMap[$p['id']] = (int)$p['sellPrice'];
        }
        $estSubtotal = 0;
        foreach ($items as $line) {
            $pid = (string)($line['productId'] ?? '');
            $qty = max(0, (int)floor((float)($line['qty'] ?? 0)));
            $sell = $priceMap[$pid] ?? 0;
            $itemDisc = computeItemDiscountAmount(
                $sell,
                $qty,
                ($line['discountType'] ?? 'rp') === 'pct' ? 'pct' : 'rp',
                (float)($line['discountValue'] ?? 0)
            );
            $estSubtotal += max(0, $sell * $qty - $itemDisc);
        }
        $settings = sbGetStoreSettings();
        $autoMatch = getMatchingPurchaseDiscount($estSubtotal, $settings['purchaseDiscount'] ?? null);
        $cartDiscountMode = 'pct';
        $rawCartDiscountVal = (float)$autoMatch['discountPct'];
    }

    $pm = (string)($input['paymentMethod'] ?? 'Tunai');
    $paymentMethod = in_array($pm, PAYMENT_METHODS, true) ? $pm : 'Tunai';
    $datePrefix = (new DateTimeImmutable('now'))->format('Ymd');
    $txId = 'tx-' . time() . '-' . bin2hex(random_bytes(2));

    $tx = sbRpc('pos_checkout_transaction', [
        'p_tx_id' => $txId,
        'p_date_prefix' => $datePrefix,
        'p_cashier_id' => $actor['id'],
        'p_cashier_name' => $actor['fullName'],
        'p_payment_method' => $paymentMethod,
        'p_discount_type' => $cartDiscountMode,
        'p_discount_value' => max(0, $rawCartDiscountVal),
        'p_cash_paid' => (int)round((float)($input['cashPaid'] ?? 0)),
        'p_items' => $items,
    ]);

    if (!is_array($tx) || empty($tx['invoiceNumber'])) {
        throw new RuntimeException('Respons checkout Supabase tidak valid.');
    }

    $totalQty = 0;
    foreach (($tx['items'] ?? []) as $it) {
        $totalQty += (int)($it['qty'] ?? 0);
    }
    sbAppendActivityLog(
        $actor,
        'transaction_checkout',
        'transaction',
        (string)$tx['id'],
        (string)$tx['invoiceNumber'],
        "Melayani {$totalQty} item · {$tx['paymentMethod']} · Total " . formatRupiah((int)$tx['total'])
    );
    return $tx;
}

function sbListMyTodayTransactions(array $user): array
{
    $todayKey = getLocalDateKey();
    $startIso = (new DateTimeImmutable($todayKey . ' 00:00:00'))->modify('-1 day')->format(DateTimeInterface::ATOM);
    $rows = sbHttpRequest(
        'GET',
        '/transactions?select=*,transaction_items(*)&created_at=gte.' . rawurlencode($startIso) . '&order=created_at.desc&limit=100'
    );
    $all = array_map('sbMapTransactionRow', $rows);
    $userNameNorm = mb_strtolower(trim((string)($user['fullName'] ?? '')));

    $filtered = array_values(array_filter($all, function (array $tx) use ($todayKey, $user, $userNameNorm): bool {
        if (getLocalDateKey($tx['createdAt'] ?? '') !== $todayKey) {
            return false;
        }
        if (!empty($tx['cashierId'])) {
            return $tx['cashierId'] === $user['id'];
        }
        return mb_strtolower(trim((string)($tx['cashierName'] ?? ''))) === $userNameNorm;
    }));
    return array_slice($filtered, 0, 10);
}

function sbVoidTransaction(string $transactionId, array $actor, string $reason = ''): array
{
    $voided = sbRpc('pos_void_transaction', [
        'p_tx_id' => $transactionId,
        'p_acting_user_id' => $actor['id'],
        'p_acting_user_name' => $actor['fullName'],
        'p_acting_role' => $actor['role'],
        'p_today_key' => getLocalDateKey(),
        'p_timezone' => date_default_timezone_get(),
        'p_reason' => trim($reason),
    ]);

    if (!is_array($voided) || empty($voided['invoiceNumber'])) {
        throw new RuntimeException('Respons void Supabase tidak valid.');
    }

    sbAppendActivityLog(
        $actor,
        'transaction_void',
        'transaction',
        (string)$voided['id'],
        (string)$voided['invoiceNumber'],
        'Alasan: ' . ((string)($voided['voidReason'] ?? 'Dibatalkan kasir')) . ' · Nilai ' . formatRupiah((int)$voided['total'])
    );
    return $voided;
}

function sbGetDailyReport(?string $dateKey): array
{
    $target = ($dateKey && preg_match('/^\d{4}-\d{2}-\d{2}$/', $dateKey)) ? $dateKey : getLocalDateKey();
    $anchor = new DateTimeImmutable($target . ' 00:00:00');
    $startIso = $anchor->modify('-7 days')->format(DateTimeInterface::ATOM);
    $endIso = $anchor->modify('+2 days')->format(DateTimeInterface::ATOM);

    $txRows = sbHttpRequest(
        'GET',
        '/transactions?select=*,transaction_items(*)&created_at=gte.' . rawurlencode($startIso) . '&created_at=lte.' . rawurlencode($endIso) . '&order=created_at.desc'
    );
    $transactions = array_map('sbMapTransactionRow', $txRows);
    $products = sbListProducts();
    return computeDailyReport($transactions, $target, $products);
}

function sbListActivityLogs(int $limit = 300): array
{
    $safeLimit = max(1, min(1000, $limit));
    $rows = sbHttpRequest('GET', '/activity_logs?select=*&order=created_at.desc&limit=' . $safeLimit);
    $filtered = array_values(array_filter($rows, fn(array $r) => ($r['id'] ?? '') !== 'cfg-purchase-discount-v1'));
    return array_map('sbMapActivityLogRow', $filtered);
}
