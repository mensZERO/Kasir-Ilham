<?php
declare(strict_types=1);

require_once __DIR__ . '/helpers.php';

function isMysqlConfigured(): bool
{
    if (defined('DB_DRIVER') && strtolower(DB_DRIVER) === 'mysql') {
        return true;
    }
    if (defined('DB_DRIVER') && in_array(strtolower(DB_DRIVER), ['json', 'local', 'supabase'], true)) {
        return false;
    }
    if (defined('MYSQL_DATABASE') && MYSQL_DATABASE !== '') {
        return true;
    }

    // Auto-deteksi MySQL XAMPP/Laragon lokal jika database kasir_kelontong sudah di-import ke phpMyAdmin
    static $autoDetected = null;
    if ($autoDetected !== null) {
        return $autoDetected;
    }
    if (!extension_loaded('pdo_mysql')) {
        $autoDetected = false;
        return false;
    }

    try {
        $host = defined('MYSQL_HOST') && MYSQL_HOST !== '' ? MYSQL_HOST : '127.0.0.1';
        $port = defined('MYSQL_PORT') && MYSQL_PORT !== '' ? MYSQL_PORT : '3306';
        $user = defined('MYSQL_USER') && MYSQL_USER !== '' ? MYSQL_USER : 'root';
        $pass = defined('MYSQL_PASSWORD') ? MYSQL_PASSWORD : '';
        $probe = new PDO(
            "mysql:host={$host};port={$port};dbname=kasir_kelontong;charset=utf8mb4",
            $user,
            $pass,
            [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_TIMEOUT => 1,
            ]
        );
        $autoDetected = $probe->query("SHOW TABLES LIKE 'users'")->fetch() !== false;
    } catch (Throwable) {
        $autoDetected = false;
    }

    return $autoDetected;
}

function getMysqlPdo(): PDO
{
    static $pdo = null;
    if ($pdo instanceof PDO) {
        return $pdo;
    }
    if (!extension_loaded('pdo_mysql')) {
        throw new RuntimeException('Ekstensi PHP pdo_mysql belum aktif.');
    }

    $host = defined('MYSQL_HOST') && MYSQL_HOST !== '' ? MYSQL_HOST : '127.0.0.1';
    $port = defined('MYSQL_PORT') && MYSQL_PORT !== '' ? MYSQL_PORT : '3306';
    $dbName = defined('MYSQL_DATABASE') && MYSQL_DATABASE !== '' ? MYSQL_DATABASE : 'kasir_kelontong';
    $user = defined('MYSQL_USER') && MYSQL_USER !== '' ? MYSQL_USER : 'root';
    $pass = defined('MYSQL_PASSWORD') ? MYSQL_PASSWORD : '';

    $dsn = "mysql:host={$host};port={$port};dbname={$dbName};charset=utf8mb4";
    $pdo = new PDO($dsn, $user, $pass, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);
    return $pdo;
}

function mysqlToIso(string $mysqlDatetime): string
{
    try {
        $dt = new DateTimeImmutable($mysqlDatetime, new DateTimeZone(date_default_timezone_get()));
        return $dt->format(DateTimeInterface::ATOM);
    } catch (Throwable) {
        return $mysqlDatetime;
    }
}

function mysqlMapProductRow(array $row): array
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
        'updatedAt' => mysqlToIso((string)$row['updated_at']),
    ];
}

function mysqlMapTransactionRow(array $row, array $itemRows): array
{
    $items = [];
    foreach ($itemRows as $item) {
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
        'createdAt' => mysqlToIso((string)$row['created_at']),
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
        $tx['voidedAt'] = mysqlToIso((string)$row['voided_at']);
    }
    if (!empty($row['voided_by'])) {
        $tx['voidedBy'] = (string)$row['voided_by'];
    }
    if (!empty($row['void_reason'])) {
        $tx['voidReason'] = (string)$row['void_reason'];
    }
    return $tx;
}

function mysqlAppendActivityLog(PDO $pdo, array $actor, string $action, string $targetType, ?string $targetId, string $targetName, string $detail): void
{
    try {
        $stmt = $pdo->prepare(
            'INSERT INTO activity_logs (id, created_at, actor_id, actor_username, actor_name, actor_role, action, target_type, target_id, target_name, detail)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
        );
        $stmt->execute([
            'log-' . time() . '-' . bin2hex(random_bytes(2)),
            date('Y-m-d H:i:s'),
            $actor['id'],
            $actor['username'],
            $actor['fullName'],
            $actor['role'],
            $action,
            $targetType,
            $targetId,
            $targetName,
            $detail,
        ]);
    } catch (Throwable) {
        // Jangan gagalkan operasi utama bila logging gagal
    }
}

function mysqlGetAuthStatus(): array
{
    $pdo = getMysqlPdo();
    $envPass = trim(ADMIN_PASSCODE);
    $stmt = $pdo->query("SELECT id FROM users WHERE role = 'admin' AND active = 1 LIMIT 1");
    $hasAdmin = $stmt->fetch() !== false;
    return [
        'needsSetup' => $envPass === '' && !$hasAdmin,
        'envPasscodeActive' => $envPass !== '',
    ];
}

function mysqlIsUserSessionValid(array $user): bool
{
    if (($user['role'] ?? '') !== 'admin' || empty($user['id'])) {
        return false;
    }
    if ($user['id'] === 'env-admin') {
        return trim(ADMIN_PASSCODE) !== '';
    }
    $pdo = getMysqlPdo();
    $stmt = $pdo->prepare('SELECT role, active FROM users WHERE id = ? LIMIT 1');
    $stmt->execute([$user['id']]);
    $row = $stmt->fetch();
    return $row !== false && !empty($row['active']) && ($row['role'] ?? '') === 'admin';
}

function mysqlBootstrapFirstAdmin(string $username, string $fullName, string $password): array
{
    if (trim(ADMIN_PASSCODE) !== '') {
        throw new RuntimeException('Aktivasi awal dinonaktifkan karena ADMIN_PASSCODE sudah dikonfigurasi di server.');
    }
    $uErr = validateUsername($username);
    if ($uErr !== null) throw new RuntimeException($uErr);
    $pErr = validatePassword($password);
    if ($pErr !== null) throw new RuntimeException($pErr);
    if (mb_strlen(trim($fullName)) < 2) {
        throw new RuntimeException('Nama lengkap admin wajib diisi.');
    }

    $pdo = getMysqlPdo();
    $exists = $pdo->query("SELECT id FROM users WHERE role = 'admin' AND active = 1 LIMIT 1")->fetch();
    if ($exists !== false) {
        throw new RuntimeException('Akun admin sudah diaktivasi sebelumnya.');
    }

    $adminUsername = mb_strtolower(trim($username));
    $adminId = 'usr-' . time() . '-adm';
    $stmt = $pdo->prepare(
        'INSERT INTO users (id, username, full_name, role, password_hash, active, created_at) VALUES (?, ?, ?, ?, ?, 1, ?)'
    );
    $stmt->execute([
        $adminId,
        $adminUsername,
        trim($fullName),
        'admin',
        password_hash($password, PASSWORD_DEFAULT),
        date('Y-m-d H:i:s'),
    ]);

    $authUser = [
        'id' => $adminId,
        'username' => $adminUsername,
        'fullName' => trim($fullName),
        'role' => 'admin',
    ];
    mysqlAppendActivityLog($pdo, $authUser, 'auth_setup', 'auth', $authUser['id'], $authUser['username'], 'Aktivasi akun Admin pertama');
    return $authUser;
}

function mysqlAuthenticateUser(string $username, string $password): array
{
    $normUser = mb_strtolower(trim($username));
    if ($normUser === '' || $password === '') {
        throw new RuntimeException('Username dan password wajib diisi.');
    }

    $pdo = getMysqlPdo();
    $envPass = trim(ADMIN_PASSCODE);
    if ($envPass !== '' && $normUser === 'admin' && hash_equals($envPass, $password)) {
        $envUser = [
            'id' => 'env-admin',
            'username' => 'admin',
            'fullName' => 'Administrator',
            'role' => 'admin',
        ];
        mysqlAppendActivityLog($pdo, $envUser, 'auth_login', 'auth', $envUser['id'], $envUser['username'], 'Masuk sebagai Admin (Env Passcode)');
        return $envUser;
    }

    $stmt = $pdo->prepare('SELECT * FROM users WHERE LOWER(username) = ? LIMIT 1');
    $stmt->execute([$normUser]);
    $user = $stmt->fetch();
    if (
        $user === false ||
        empty($user['active']) ||
        ($user['role'] ?? '') !== 'admin' ||
        !password_verify($password, (string)($user['password_hash'] ?? ''))
    ) {
        throw new RuntimeException('Username atau password admin tidak sesuai.');
    }

    $authUser = [
        'id' => (string)$user['id'],
        'username' => (string)$user['username'],
        'fullName' => (string)$user['full_name'],
        'role' => 'admin',
    ];
    mysqlAppendActivityLog($pdo, $authUser, 'auth_login', 'auth', $authUser['id'], $authUser['username'], 'Masuk sebagai Admin (Pengelola)');
    return $authUser;
}

function mysqlGetStoreSettings(): array
{
    $pdo = getMysqlPdo();
    $row = $pdo->query('SELECT * FROM store_settings WHERE id = 1 LIMIT 1')->fetch();
    if ($row === false) {
        return [
            'storeName' => 'Kasir Ilham',
            'address' => 'Jl. Merdeka No. 18, Kel. Sukamaju',
            'phone' => '0812-3456-7890',
            'cashierName' => 'Ibu Sari',
            'receiptFooter' => 'Terima kasih! Barang yang sudah dibeli tidak dapat ditukar.',
            'purchaseDiscount' => defaultPurchaseDiscountConfig(),
        ];
    }
    $decodedPromo = is_string($row['purchase_discount'] ?? null)
        ? json_decode($row['purchase_discount'], true)
        : null;
    return [
        'storeName' => (string)$row['store_name'],
        'address' => (string)$row['address'],
        'phone' => (string)$row['phone'],
        'cashierName' => (string)$row['cashier_name'],
        'receiptFooter' => (string)$row['receipt_footer'],
        'purchaseDiscount' => normalizePurchaseDiscountConfig($decodedPromo),
    ];
}

function mysqlUpdateStoreSettings(array $patch, array $actor): array
{
    $pdo = getMysqlPdo();
    $current = mysqlGetStoreSettings();
    $purchaseDiscount = normalizePurchaseDiscountConfig($patch['purchaseDiscount'] ?? $current['purchaseDiscount']);
    $updated = [
        'storeName' => trim((string)($patch['storeName'] ?? $current['storeName'])) ?: $current['storeName'],
        'address' => trim((string)($patch['address'] ?? $current['address'])) ?: $current['address'],
        'phone' => trim((string)($patch['phone'] ?? $current['phone'])) ?: $current['phone'],
        'cashierName' => trim((string)($patch['cashierName'] ?? $current['cashierName'])) ?: $current['cashierName'],
        'receiptFooter' => trim((string)($patch['receiptFooter'] ?? $current['receiptFooter'])) ?: $current['receiptFooter'],
        'purchaseDiscount' => $purchaseDiscount,
    ];

    $stmt = $pdo->prepare(
        'INSERT INTO store_settings (id, store_name, address, phone, cashier_name, receipt_footer, purchase_discount, updated_at)
         VALUES (1, ?, ?, ?, ?, ?, ?, ?)
         ON DUPLICATE KEY UPDATE
           store_name = VALUES(store_name),
           address = VALUES(address),
           phone = VALUES(phone),
           cashier_name = VALUES(cashier_name),
           receipt_footer = VALUES(receipt_footer),
           purchase_discount = VALUES(purchase_discount),
           updated_at = VALUES(updated_at)'
    );
    $stmt->execute([
        $updated['storeName'],
        $updated['address'],
        $updated['phone'],
        $updated['cashierName'],
        $updated['receiptFooter'],
        json_encode($purchaseDiscount, JSON_UNESCAPED_UNICODE),
        date('Y-m-d H:i:s'),
    ]);

    $promoSummary = !empty($purchaseDiscount['enabled'])
        ? (implode(', ', array_map(fn($t) => '>= ' . formatRupiah($t['minPurchase']) . ' (' . $t['discountPct'] . '%)', $purchaseDiscount['tiers'])) ?: 'Aktif')
        : 'Nonaktif';
    mysqlAppendActivityLog($pdo, $actor, 'settings_update', 'settings', '1', $updated['storeName'], "Alamat: {$updated['address']} · Diskon Per-Beli: {$promoSummary}");
    return $updated;
}

function mysqlListProducts(): array
{
    $pdo = getMysqlPdo();
    $rows = $pdo->query('SELECT * FROM products ORDER BY updated_at DESC, name ASC')->fetchAll();
    return array_map('mysqlMapProductRow', $rows);
}

function mysqlCreateProduct(array $input, array $actor): array
{
    $err = validateProductInput($input);
    if ($err !== null) throw new RuntimeException($err);

    $pdo = getMysqlPdo();
    $skuUpper = mb_strtoupper(trim((string)$input['sku']));
    $dup = $pdo->prepare('SELECT id FROM products WHERE UPPER(sku) = ? LIMIT 1');
    $dup->execute([$skuUpper]);
    if ($dup->fetch() !== false) {
        throw new RuntimeException("Kode SKU \"{$skuUpper}\" sudah digunakan produk lain.");
    }

    $id = 'prd-' . time() . '-' . bin2hex(random_bytes(2));
    $category = in_array($input['category'] ?? '', PRODUCT_CATEGORIES, true) ? $input['category'] : 'Lainnya';
    $nowSql = date('Y-m-d H:i:s');
    $stmt = $pdo->prepare(
        'INSERT INTO products (id, sku, name, category, unit, buy_price, sell_price, stock, min_stock, updated_at)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
    );
    $stmt->execute([
        $id,
        $skuUpper,
        trim((string)$input['name']),
        $category,
        trim((string)$input['unit']),
        (int)round((float)$input['buyPrice']),
        (int)round((float)$input['sellPrice']),
        (int)round((float)$input['stock']),
        (int)round((float)$input['minStock']),
        $nowSql,
    ]);

    $rowStmt = $pdo->prepare('SELECT * FROM products WHERE id = ? LIMIT 1');
    $rowStmt->execute([$id]);
    $created = mysqlMapProductRow($rowStmt->fetch());
    mysqlAppendActivityLog(
        $pdo,
        $actor,
        'product_create',
        'product',
        $created['id'],
        $created['name'],
        "SKU {$created['sku']} · Harga jual " . formatRupiah($created['sellPrice']) . " · Stok awal {$created['stock']} {$created['unit']}"
    );
    return $created;
}

function mysqlUpdateProduct(string $id, array $input, array $actor): array
{
    $err = validateProductInput($input);
    if ($err !== null) throw new RuntimeException($err);

    $pdo = getMysqlPdo();
    $oldStmt = $pdo->prepare('SELECT * FROM products WHERE id = ? LIMIT 1');
    $oldStmt->execute([$id]);
    $oldRow = $oldStmt->fetch();
    if ($oldRow === false) {
        throw new RuntimeException('Produk tidak ditemukan.');
    }
    $before = mysqlMapProductRow($oldRow);

    $skuUpper = mb_strtoupper(trim((string)$input['sku']));
    $dup = $pdo->prepare('SELECT id FROM products WHERE UPPER(sku) = ? AND id <> ? LIMIT 1');
    $dup->execute([$skuUpper, $id]);
    if ($dup->fetch() !== false) {
        throw new RuntimeException("Kode SKU \"{$skuUpper}\" sudah digunakan produk lain.");
    }

    $category = in_array($input['category'] ?? '', PRODUCT_CATEGORIES, true) ? $input['category'] : $before['category'];
    $stmt = $pdo->prepare(
        'UPDATE products SET sku = ?, name = ?, category = ?, unit = ?, buy_price = ?, sell_price = ?, stock = ?, min_stock = ?, updated_at = ? WHERE id = ?'
    );
    $stmt->execute([
        $skuUpper,
        trim((string)$input['name']),
        $category,
        trim((string)$input['unit']),
        (int)round((float)$input['buyPrice']),
        (int)round((float)$input['sellPrice']),
        (int)round((float)$input['stock']),
        (int)round((float)$input['minStock']),
        date('Y-m-d H:i:s'),
        $id,
    ]);

    $oldStmt->execute([$id]);
    $updated = mysqlMapProductRow($oldStmt->fetch());
    mysqlAppendActivityLog($pdo, $actor, 'product_update', 'product', $updated['id'], $updated['name'], describeProductChange($before, $updated));
    return $updated;
}

function mysqlRestockProduct(string $id, int $addQty, array $actor): array
{
    if ($addQty <= 0) {
        throw new RuntimeException('Jumlah tambah stok minimal 1.');
    }
    $pdo = getMysqlPdo();
    $stmt = $pdo->prepare('SELECT * FROM products WHERE id = ? LIMIT 1');
    $stmt->execute([$id]);
    $row = $stmt->fetch();
    if ($row === false) {
        throw new RuntimeException('Produk tidak ditemukan.');
    }
    $prevStock = (int)$row['stock'];
    $newStock = $prevStock + $addQty;

    $upd = $pdo->prepare('UPDATE products SET stock = ?, updated_at = ? WHERE id = ?');
    $upd->execute([$newStock, date('Y-m-d H:i:s'), $id]);

    $stmt->execute([$id]);
    $updated = mysqlMapProductRow($stmt->fetch());
    mysqlAppendActivityLog(
        $pdo,
        $actor,
        'product_restock',
        'product',
        $updated['id'],
        $updated['name'],
        "Tambah +{$addQty} {$updated['unit']} (stok {$prevStock} -> {$updated['stock']})"
    );
    return $updated;
}

function mysqlDeleteProduct(string $id, array $actor): void
{
    $pdo = getMysqlPdo();
    $stmt = $pdo->prepare('SELECT * FROM products WHERE id = ? LIMIT 1');
    $stmt->execute([$id]);
    $row = $stmt->fetch();
    if ($row === false) {
        throw new RuntimeException('Produk tidak ditemukan.');
    }
    $target = mysqlMapProductRow($row);
    $del = $pdo->prepare('DELETE FROM products WHERE id = ?');
    $del->execute([$id]);
    mysqlAppendActivityLog(
        $pdo,
        $actor,
        'product_delete',
        'product',
        $target['id'],
        $target['name'],
        "SKU {$target['sku']} · Sisa stok terakhir {$target['stock']} {$target['unit']}"
    );
}

function mysqlCheckoutTransaction(array $input, array $actor): array
{
    $items = $input['items'] ?? null;
    if (!is_array($items) || count($items) === 0) {
        throw new RuntimeException('Keranjang belanja masih kosong.');
    }

    $pdo = getMysqlPdo();
    $settings = mysqlGetStoreSettings();
    $pdo->beginTransaction();

    try {
        $requestedQtyByProduct = [];
        $lockedProducts = [];
        $lockStmt = $pdo->prepare('SELECT * FROM products WHERE id = ? FOR UPDATE');

        foreach ($items as $line) {
            $pid = (string)($line['productId'] ?? '');
            $qty = (int)floor((float)($line['qty'] ?? 0));
            if ($qty <= 0) {
                throw new RuntimeException('Jumlah item harus minimal 1.');
            }
            if (!isset($lockedProducts[$pid])) {
                $lockStmt->execute([$pid]);
                $pRow = $lockStmt->fetch();
                if ($pRow === false) {
                    throw new RuntimeException("Barang tidak ditemukan ({$pid}).");
                }
                $lockedProducts[$pid] = $pRow;
            }
            $requestedQtyByProduct[$pid] = ($requestedQtyByProduct[$pid] ?? 0) + $qty;
        }

        foreach ($requestedQtyByProduct as $pid => $totalQty) {
            $pRow = $lockedProducts[$pid];
            if ((int)$pRow['stock'] < $totalQty) {
                throw new RuntimeException("Stok \"{$pRow['name']}\" tidak mencukupi (tersisa {$pRow['stock']}).");
            }
        }

        $resolvedItems = [];
        $subtotal = 0;
        $itemDiscountTotal = 0;
        $grossProfit = 0;

        foreach ($items as $line) {
            $pid = (string)$line['productId'];
            $qty = (int)floor((float)$line['qty']);
            $pRow = $lockedProducts[$pid];
            $sellPrice = (int)$pRow['sell_price'];
            $buyPrice = (int)$pRow['buy_price'];
            $lineGross = $sellPrice * $qty;
            $itemDiscountMode = ($line['discountType'] ?? 'rp') === 'pct' ? 'pct' : 'rp';
            $itemDiscount = computeItemDiscountAmount($sellPrice, $qty, $itemDiscountMode, (float)($line['discountValue'] ?? 0));
            $lineSub = max(0, $lineGross - $itemDiscount);

            $subtotal += $lineSub;
            $itemDiscountTotal += $itemDiscount;
            $grossProfit += ($sellPrice - $buyPrice) * $qty - $itemDiscount;

            $resolvedItems[] = [
                'productId' => (string)$pRow['id'],
                'sku' => (string)$pRow['sku'],
                'name' => (string)$pRow['name'],
                'unit' => (string)$pRow['unit'],
                'qty' => $qty,
                'sellPrice' => $sellPrice,
                'buyPrice' => $buyPrice,
                'discount' => $itemDiscount,
                'subtotal' => $lineSub,
            ];
        }

        $cartDiscountMode = ($input['discountType'] ?? 'rp') === 'pct' ? 'pct' : 'rp';
        $rawCartDiscountVal = isset($input['discountValue']) ? (float)$input['discountValue'] : (float)($input['discount'] ?? 0);
        if (!empty($input['useAutoDiscount'])) {
            $autoMatch = getMatchingPurchaseDiscount($subtotal, $settings['purchaseDiscount'] ?? null);
            $cartDiscountMode = 'pct';
            $rawCartDiscountVal = (float)$autoMatch['discountPct'];
        }

        $discount = computeCartDiscountAmount($subtotal, $cartDiscountMode, $rawCartDiscountVal);
        $total = max(0, $subtotal - $discount);
        $totalProfit = $grossProfit - $discount;

        $pm = (string)($input['paymentMethod'] ?? 'Tunai');
        $paymentMethod = in_array($pm, PAYMENT_METHODS, true) ? $pm : 'Tunai';
        $cashPaidInput = (int)round((float)($input['cashPaid'] ?? 0));
        $changeInfo = calculateChange($total, $cashPaidInput, $paymentMethod);
        if (!$changeInfo['isSufficient']) {
            throw new RuntimeException('Uang tunai yang diterima kurang dari total belanja.');
        }

        $nowSql = date('Y-m-d H:i:s');
        $updStock = $pdo->prepare('UPDATE products SET stock = stock - ?, updated_at = ? WHERE id = ?');
        foreach ($requestedQtyByProduct as $pid => $totalQty) {
            $updStock->execute([$totalQty, $nowSql, $pid]);
        }

        $prefix = 'INV-' . date('Ymd') . '-';
        $seqStmt = $pdo->prepare('SELECT invoice_number FROM transactions WHERE invoice_number LIKE ? FOR UPDATE');
        $seqStmt->execute([$prefix . '%']);
        $maxSeq = 0;
        $prefixLen = strlen($prefix);
        foreach ($seqStmt->fetchAll() as $invRow) {
            $suffix = substr((string)($invRow['invoice_number'] ?? ''), $prefixLen);
            if ($suffix !== '' && ctype_digit($suffix)) {
                $maxSeq = max($maxSeq, (int)$suffix);
            }
        }
        $invoiceNumber = $prefix . str_pad((string)($maxSeq + 1), 4, '0', STR_PAD_LEFT);

        $txId = 'tx-' . time() . '-' . bin2hex(random_bytes(2));
        $cashierName = $actor['fullName'] ?: $settings['cashierName'];
        $cashPaidFinal = $paymentMethod === 'Tunai' ? $cashPaidInput : $total;

        $insTx = $pdo->prepare(
            'INSERT INTO transactions (id, invoice_number, created_at, cashier_id, cashier_name, payment_method, subtotal, item_discount_total, discount, total, total_profit, cash_paid, change_amount, status)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
        );
        $insTx->execute([
            $txId,
            $invoiceNumber,
            $nowSql,
            $actor['id'],
            $cashierName,
            $paymentMethod,
            $subtotal,
            $itemDiscountTotal,
            $discount,
            $total,
            $totalProfit,
            $cashPaidFinal,
            $changeInfo['change'],
            'selesai',
        ]);

        $insItem = $pdo->prepare(
            'INSERT INTO transaction_items (transaction_id, product_id, sku, name, unit, qty, sell_price, buy_price, discount, subtotal)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
        );
        foreach ($resolvedItems as $ri) {
            $insItem->execute([
                $txId,
                $ri['productId'],
                $ri['sku'],
                $ri['name'],
                $ri['unit'],
                $ri['qty'],
                $ri['sellPrice'],
                $ri['buyPrice'],
                $ri['discount'],
                $ri['subtotal'],
            ]);
        }

        $pdo->commit();

        $totalQty = array_sum(array_map(fn(array $i) => (int)$i['qty'], $resolvedItems));
        mysqlAppendActivityLog(
            $pdo,
            $actor,
            'transaction_checkout',
            'transaction',
            $txId,
            $invoiceNumber,
            "Melayani {$totalQty} item · {$paymentMethod} · Total " . formatRupiah($total)
        );

        $tx = [
            'id' => $txId,
            'invoiceNumber' => $invoiceNumber,
            'createdAt' => mysqlToIso($nowSql),
            'cashierId' => $actor['id'],
            'cashierName' => $cashierName,
            'paymentMethod' => $paymentMethod,
            'subtotal' => $subtotal,
            'discount' => $discount,
            'total' => $total,
            'totalProfit' => $totalProfit,
            'cashPaid' => $cashPaidFinal,
            'changeAmount' => $changeInfo['change'],
            'status' => 'selesai',
            'items' => array_map(function (array $i): array {
                if ((int)$i['discount'] === 0) {
                    unset($i['discount']);
                }
                return $i;
            }, $resolvedItems),
        ];
        if ($itemDiscountTotal > 0) {
            $tx['itemDiscountTotal'] = $itemDiscountTotal;
        }
        return $tx;
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $e;
    }
}

function mysqlHydrateTransactions(PDO $pdo, array $txRows): array
{
    if (count($txRows) === 0) {
        return [];
    }
    $ids = array_map(fn(array $r) => (string)$r['id'], $txRows);
    $placeholders = implode(',', array_fill(0, count($ids), '?'));
    $itemStmt = $pdo->prepare("SELECT * FROM transaction_items WHERE transaction_id IN ({$placeholders}) ORDER BY id ASC");
    $itemStmt->execute($ids);
    $itemsByTx = [];
    foreach ($itemStmt->fetchAll() as $ir) {
        $itemsByTx[(string)$ir['transaction_id']][] = $ir;
    }
    return array_map(
        fn(array $r) => mysqlMapTransactionRow($r, $itemsByTx[(string)$r['id']] ?? []),
        $txRows
    );
}

function mysqlListMyTodayTransactions(array $user): array
{
    $pdo = getMysqlPdo();
    $todayKey = getLocalDateKey();
    $stmt = $pdo->prepare('SELECT * FROM transactions WHERE DATE(created_at) = ? ORDER BY created_at DESC LIMIT 50');
    $stmt->execute([$todayKey]);
    $all = mysqlHydrateTransactions($pdo, $stmt->fetchAll());

    $userNameNorm = mb_strtolower(trim((string)($user['fullName'] ?? '')));
    $filtered = array_values(array_filter($all, function (array $tx) use ($user, $userNameNorm): bool {
        if (!empty($tx['cashierId'])) {
            return $tx['cashierId'] === $user['id'];
        }
        return mb_strtolower(trim((string)($tx['cashierName'] ?? ''))) === $userNameNorm;
    }));
    return array_slice($filtered, 0, 10);
}

function mysqlVoidTransaction(string $transactionId, array $actor, string $reason = ''): array
{
    $pdo = getMysqlPdo();
    $pdo->beginTransaction();

    try {
        $txStmt = $pdo->prepare('SELECT * FROM transactions WHERE id = ? FOR UPDATE');
        $txStmt->execute([$transactionId]);
        $txRow = $txStmt->fetch();
        if ($txRow === false) {
            throw new RuntimeException('Transaksi tidak ditemukan.');
        }
        if (($txRow['status'] ?? 'selesai') === 'void') {
            throw new RuntimeException('Transaksi ini sudah dibatalkan (void) sebelumnya.');
        }
        if (getLocalDateKey(mysqlToIso((string)$txRow['created_at'])) !== getLocalDateKey()) {
            throw new RuntimeException('Hanya transaksi hari ini yang dapat dibatalkan (void).');
        }

        $itemStmt = $pdo->prepare('SELECT * FROM transaction_items WHERE transaction_id = ? ORDER BY id ASC');
        $itemStmt->execute([$transactionId]);
        $itemRows = $itemStmt->fetchAll();

        $nowSql = date('Y-m-d H:i:s');
        $updStock = $pdo->prepare('UPDATE products SET stock = stock + ?, updated_at = ? WHERE id = ?');
        foreach ($itemRows as $it) {
            $updStock->execute([(int)$it['qty'], $nowSql, (string)$it['product_id']]);
        }

        $cleanReason = trim($reason) !== '' ? trim($reason) : 'Dibatalkan kasir';
        $updTx = $pdo->prepare('UPDATE transactions SET status = ?, voided_at = ?, voided_by = ?, void_reason = ? WHERE id = ?');
        $updTx->execute(['void', $nowSql, $actor['fullName'], $cleanReason, $transactionId]);

        $pdo->commit();

        $txStmt->execute([$transactionId]);
        $voided = mysqlMapTransactionRow($txStmt->fetch(), $itemRows);
        mysqlAppendActivityLog(
            $pdo,
            $actor,
            'transaction_void',
            'transaction',
            $voided['id'],
            $voided['invoiceNumber'],
            "Alasan: {$cleanReason} · Nilai " . formatRupiah((int)$voided['total'])
        );
        return $voided;
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $e;
    }
}

function mysqlGetDailyReport(?string $dateKey): array
{
    $target = normalizeValidDateKey($dateKey);
    $anchor = new DateTimeImmutable($target . ' 00:00:00');
    $startSql = $anchor->modify('-7 days')->format('Y-m-d 00:00:00');
    $endSql = $anchor->modify('+1 day')->format('Y-m-d 23:59:59');

    $pdo = getMysqlPdo();
    $stmt = $pdo->prepare('SELECT * FROM transactions WHERE created_at BETWEEN ? AND ? ORDER BY created_at DESC');
    $stmt->execute([$startSql, $endSql]);
    $transactions = mysqlHydrateTransactions($pdo, $stmt->fetchAll());
    $products = mysqlListProducts();
    return computeDailyReport($transactions, $target, $products);
}

function mysqlListActivityLogs(int $limit = 300): array
{
    $safeLimit = max(1, min(1000, $limit));
    $pdo = getMysqlPdo();
    $stmt = $pdo->prepare('SELECT * FROM activity_logs ORDER BY created_at DESC LIMIT ?');
    $stmt->bindValue(1, $safeLimit, PDO::PARAM_INT);
    $stmt->execute();

    $result = [];
    foreach ($stmt->fetchAll() as $row) {
        $entry = [
            'id' => (string)$row['id'],
            'createdAt' => mysqlToIso((string)$row['created_at']),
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
        $result[] = $entry;
    }
    return $result;
}
