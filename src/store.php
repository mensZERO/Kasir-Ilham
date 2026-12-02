<?php
declare(strict_types=1);

require_once __DIR__ . '/helpers.php';
require_once __DIR__ . '/supabase.php';
require_once __DIR__ . '/mysql.php';

function buildInitialSeed(): array
{
    $now = new DateTimeImmutable('now');
    $nowIso = $now->format(DateTimeInterface::ATOM);
    $todayKey = $now->format('Ymd');
    $yesterdayKey = $now->modify('-1 day')->format('Ymd');

    $minutesAgo = function (int $mins) use ($now): string {
        $d = $now->modify("-{$mins} minutes");
        if ($d->format('Y-m-d') !== $now->format('Y-m-d')) {
            return $now->setTime(0, 15, 0)->format(DateTimeInterface::ATOM);
        }
        return $d->format(DateTimeInterface::ATOM);
    };

    $daysAgoAt = function (int $daysAgo, int $hour, int $minute) use ($now): string {
        return $now->modify("-{$daysAgo} days")->setTime($hour, $minute, 0)->format(DateTimeInterface::ATOM);
    };

    $dateKeyDaysAgo = fn(int $daysAgo): string => $now->modify("-{$daysAgo} days")->format('Ymd');

    $products = [
        ['id' => 'prd-01', 'sku' => 'BRS-001', 'name' => 'Beras Ramos Setra 5 kg', 'category' => 'Sembako', 'unit' => 'sak', 'buyPrice' => 64000, 'sellPrice' => 72000, 'stock' => 18, 'minStock' => 5, 'updatedAt' => $nowIso],
        ['id' => 'prd-02', 'sku' => 'MYK-001', 'name' => 'Minyak Goreng Tropical 2 L', 'category' => 'Sembako', 'unit' => 'pouch', 'buyPrice' => 33000, 'sellPrice' => 37500, 'stock' => 24, 'minStock' => 6, 'updatedAt' => $nowIso],
        ['id' => 'prd-03', 'sku' => 'GLP-001', 'name' => 'Gula Pasir Gulaku 1 kg', 'category' => 'Sembako', 'unit' => 'kg', 'buyPrice' => 15000, 'sellPrice' => 17500, 'stock' => 30, 'minStock' => 8, 'updatedAt' => $nowIso],
        ['id' => 'prd-04', 'sku' => 'TLR-001', 'name' => 'Telur Ayam Negeri 1 kg', 'category' => 'Sembako', 'unit' => 'kg', 'buyPrice' => 25500, 'sellPrice' => 29000, 'stock' => 12, 'minStock' => 5, 'updatedAt' => $nowIso],
        ['id' => 'prd-05', 'sku' => 'MIE-001', 'name' => 'Indomie Goreng Original', 'category' => 'Sembako', 'unit' => 'pcs', 'buyPrice' => 2700, 'sellPrice' => 3500, 'stock' => 85, 'minStock' => 20, 'updatedAt' => $nowIso],
        ['id' => 'prd-06', 'sku' => 'MIE-002', 'name' => 'Indomie Soto Mie', 'category' => 'Sembako', 'unit' => 'pcs', 'buyPrice' => 2600, 'sellPrice' => 3300, 'stock' => 48, 'minStock' => 15, 'updatedAt' => $nowIso],
        ['id' => 'prd-07', 'sku' => 'TPG-001', 'name' => 'Tepung Terigu Segitiga Biru 1 kg', 'category' => 'Sembako', 'unit' => 'kg', 'buyPrice' => 11000, 'sellPrice' => 13000, 'stock' => 16, 'minStock' => 5, 'updatedAt' => $nowIso],
        ['id' => 'prd-08', 'sku' => 'AIR-001', 'name' => 'Aqua Air Mineral 600 ml', 'category' => 'Minuman', 'unit' => 'botol', 'buyPrice' => 2500, 'sellPrice' => 4000, 'stock' => 45, 'minStock' => 12, 'updatedAt' => $nowIso],
        ['id' => 'prd-09', 'sku' => 'TEH-001', 'name' => 'Teh Pucuk Harum 350 ml', 'category' => 'Minuman', 'unit' => 'botol', 'buyPrice' => 2800, 'sellPrice' => 4000, 'stock' => 32, 'minStock' => 10, 'updatedAt' => $nowIso],
        ['id' => 'prd-10', 'sku' => 'KPI-001', 'name' => 'Kopi Kapal Api Special Mix (Renceng)', 'category' => 'Minuman', 'unit' => 'renceng', 'buyPrice' => 12500, 'sellPrice' => 15000, 'stock' => 14, 'minStock' => 4, 'updatedAt' => $nowIso],
        ['id' => 'prd-11', 'sku' => 'SUS-001', 'name' => 'Susu Kental Manis Frisian Flag 370 g', 'category' => 'Minuman', 'unit' => 'kaleng', 'buyPrice' => 10500, 'sellPrice' => 12500, 'stock' => 4, 'minStock' => 6, 'updatedAt' => $nowIso],
        ['id' => 'prd-12', 'sku' => 'SNK-001', 'name' => 'Chitato Sapi Panggang 68 g', 'category' => 'Makanan Ringan', 'unit' => 'pcs', 'buyPrice' => 8500, 'sellPrice' => 11000, 'stock' => 19, 'minStock' => 5, 'updatedAt' => $nowIso],
        ['id' => 'prd-13', 'sku' => 'SNK-002', 'name' => 'Biskuit Roma Kelapa 300 g', 'category' => 'Makanan Ringan', 'unit' => 'pcs', 'buyPrice' => 8000, 'sellPrice' => 10000, 'stock' => 15, 'minStock' => 5, 'updatedAt' => $nowIso],
        ['id' => 'prd-14', 'sku' => 'BMB-001', 'name' => 'Kecap Manis Bango 520 ml', 'category' => 'Bumbu Dapur', 'unit' => 'pouch', 'buyPrice' => 19500, 'sellPrice' => 23000, 'stock' => 14, 'minStock' => 4, 'updatedAt' => $nowIso],
        ['id' => 'prd-15', 'sku' => 'BMB-002', 'name' => 'Garam Halus Cap Kapal 250 g', 'category' => 'Bumbu Dapur', 'unit' => 'pcs', 'buyPrice' => 2000, 'sellPrice' => 3000, 'stock' => 28, 'minStock' => 8, 'updatedAt' => $nowIso],
        ['id' => 'prd-16', 'sku' => 'BMB-003', 'name' => 'Saus Sambal ABC 335 ml', 'category' => 'Bumbu Dapur', 'unit' => 'botol', 'buyPrice' => 13000, 'sellPrice' => 16000, 'stock' => 3, 'minStock' => 5, 'updatedAt' => $nowIso],
        ['id' => 'prd-17', 'sku' => 'KBR-001', 'name' => 'Sabun Cuci Piring Sunlight 650 ml', 'category' => 'Kebersihan', 'unit' => 'pouch', 'buyPrice' => 11500, 'sellPrice' => 14000, 'stock' => 20, 'minStock' => 5, 'updatedAt' => $nowIso],
        ['id' => 'prd-18', 'sku' => 'KBR-002', 'name' => 'Detergen Rinso Anti Noda 770 g', 'category' => 'Kebersihan', 'unit' => 'pcs', 'buyPrice' => 17500, 'sellPrice' => 21000, 'stock' => 0, 'minStock' => 5, 'updatedAt' => $nowIso],
    ];

    $transactions = [
        [
            'id' => 'tx-seed-1',
            'invoiceNumber' => "INV-{$todayKey}-0001",
            'createdAt' => $minutesAgo(260),
            'cashierName' => 'Ibu Sari',
            'paymentMethod' => 'Tunai',
            'subtotal' => 127000,
            'discount' => 0,
            'total' => 127000,
            'totalProfit' => 15000,
            'cashPaid' => 150000,
            'changeAmount' => 23000,
            'status' => 'selesai',
            'items' => [
                ['productId' => 'prd-01', 'sku' => 'BRS-001', 'name' => 'Beras Ramos Setra 5 kg', 'unit' => 'sak', 'qty' => 1, 'sellPrice' => 72000, 'buyPrice' => 64000, 'subtotal' => 72000],
                ['productId' => 'prd-02', 'sku' => 'MYK-001', 'name' => 'Minyak Goreng Tropical 2 L', 'unit' => 'pouch', 'qty' => 1, 'sellPrice' => 37500, 'buyPrice' => 33000, 'subtotal' => 37500],
                ['productId' => 'prd-03', 'sku' => 'GLP-001', 'name' => 'Gula Pasir Gulaku 1 kg', 'unit' => 'kg', 'qty' => 1, 'sellPrice' => 17500, 'buyPrice' => 15000, 'subtotal' => 17500],
            ],
        ],
        [
            'id' => 'tx-seed-2',
            'invoiceNumber' => "INV-{$todayKey}-0002",
            'createdAt' => $minutesAgo(175),
            'cashierName' => 'Ibu Sari',
            'paymentMethod' => 'QRIS',
            'subtotal' => 46500,
            'discount' => 0,
            'total' => 46500,
            'totalProfit' => 7500,
            'cashPaid' => 46500,
            'changeAmount' => 0,
            'status' => 'selesai',
            'items' => [
                ['productId' => 'prd-05', 'sku' => 'MIE-001', 'name' => 'Indomie Goreng Original', 'unit' => 'pcs', 'qty' => 5, 'sellPrice' => 3500, 'buyPrice' => 2700, 'subtotal' => 17500],
                ['productId' => 'prd-04', 'sku' => 'TLR-001', 'name' => 'Telur Ayam Negeri 1 kg', 'unit' => 'kg', 'qty' => 1, 'sellPrice' => 29000, 'buyPrice' => 25500, 'subtotal' => 29000],
            ],
        ],
        [
            'id' => 'tx-seed-3',
            'invoiceNumber' => "INV-{$todayKey}-0003",
            'createdAt' => $minutesAgo(95),
            'cashierName' => 'Ibu Sari',
            'paymentMethod' => 'Tunai',
            'subtotal' => 38000,
            'discount' => 2000,
            'total' => 36000,
            'totalProfit' => 5000,
            'cashPaid' => 50000,
            'changeAmount' => 14000,
            'status' => 'selesai',
            'items' => [
                ['productId' => 'prd-08', 'sku' => 'AIR-001', 'name' => 'Aqua Air Mineral 600 ml', 'unit' => 'botol', 'qty' => 3, 'sellPrice' => 4000, 'buyPrice' => 2500, 'subtotal' => 12000],
                ['productId' => 'prd-17', 'sku' => 'KBR-001', 'name' => 'Sabun Cuci Piring Sunlight 650 ml', 'unit' => 'pouch', 'qty' => 1, 'sellPrice' => 14000, 'buyPrice' => 11500, 'subtotal' => 14000],
                ['productId' => 'prd-09', 'sku' => 'TEH-001', 'name' => 'Teh Pucuk Harum 350 ml', 'unit' => 'botol', 'qty' => 3, 'sellPrice' => 4000, 'buyPrice' => 2800, 'subtotal' => 12000],
            ],
        ],
        [
            'id' => 'tx-seed-4',
            'invoiceNumber' => "INV-{$todayKey}-0004",
            'createdAt' => $minutesAgo(35),
            'cashierName' => 'Ibu Sari',
            'paymentMethod' => 'Transfer',
            'subtotal' => 70500,
            'discount' => 0,
            'total' => 70500,
            'totalProfit' => 11000,
            'cashPaid' => 70500,
            'changeAmount' => 0,
            'status' => 'selesai',
            'items' => [
                ['productId' => 'prd-10', 'sku' => 'KPI-001', 'name' => 'Kopi Kapal Api Special Mix (Renceng)', 'unit' => 'renceng', 'qty' => 2, 'sellPrice' => 15000, 'buyPrice' => 12500, 'subtotal' => 30000],
                ['productId' => 'prd-14', 'sku' => 'BMB-001', 'name' => 'Kecap Manis Bango 520 ml', 'unit' => 'pouch', 'qty' => 1, 'sellPrice' => 23000, 'buyPrice' => 19500, 'subtotal' => 23000],
                ['productId' => 'prd-03', 'sku' => 'GLP-001', 'name' => 'Gula Pasir Gulaku 1 kg', 'unit' => 'kg', 'qty' => 1, 'sellPrice' => 17500, 'buyPrice' => 15000, 'subtotal' => 17500],
            ],
        ],
        [
            'id' => 'tx-seed-prev-1',
            'invoiceNumber' => "INV-{$yesterdayKey}-0001",
            'createdAt' => $daysAgoAt(1, 10, 20),
            'cashierName' => 'Ibu Sari',
            'paymentMethod' => 'Tunai',
            'subtotal' => 194000,
            'discount' => 0,
            'total' => 194000,
            'totalProfit' => 22500,
            'cashPaid' => 200000,
            'changeAmount' => 6000,
            'status' => 'selesai',
            'items' => [
                ['productId' => 'prd-01', 'sku' => 'BRS-001', 'name' => 'Beras Ramos Setra 5 kg', 'unit' => 'sak', 'qty' => 2, 'sellPrice' => 72000, 'buyPrice' => 64000, 'subtotal' => 144000],
                ['productId' => 'prd-02', 'sku' => 'MYK-001', 'name' => 'Minyak Goreng Tropical 2 L', 'unit' => 'pouch', 'qty' => 1, 'sellPrice' => 37500, 'buyPrice' => 33000, 'subtotal' => 37500],
                ['productId' => 'prd-11', 'sku' => 'SUS-001', 'name' => 'Susu Kental Manis Frisian Flag 370 g', 'unit' => 'kaleng', 'qty' => 1, 'sellPrice' => 12500, 'buyPrice' => 10500, 'subtotal' => 12500],
            ],
        ],
        [
            'id' => 'tx-seed-prev-2',
            'invoiceNumber' => "INV-{$dateKeyDaysAgo(2)}-0001",
            'createdAt' => $daysAgoAt(2, 15, 10),
            'cashierName' => 'Ibu Sari',
            'paymentMethod' => 'QRIS',
            'subtotal' => 245000,
            'discount' => 0,
            'total' => 245000,
            'totalProfit' => 30500,
            'cashPaid' => 245000,
            'changeAmount' => 0,
            'status' => 'selesai',
            'items' => [
                ['productId' => 'prd-01', 'sku' => 'BRS-001', 'name' => 'Beras Ramos Setra 5 kg', 'unit' => 'sak', 'qty' => 2, 'sellPrice' => 72000, 'buyPrice' => 64000, 'subtotal' => 144000],
                ['productId' => 'prd-04', 'sku' => 'TLR-001', 'name' => 'Telur Ayam Negeri 1 kg', 'unit' => 'kg', 'qty' => 2, 'sellPrice' => 29000, 'buyPrice' => 25500, 'subtotal' => 58000],
                ['productId' => 'prd-14', 'sku' => 'BMB-001', 'name' => 'Kecap Manis Bango 520 ml', 'unit' => 'pouch', 'qty' => 1, 'sellPrice' => 23000, 'buyPrice' => 19500, 'subtotal' => 23000],
                ['productId' => 'prd-13', 'sku' => 'SNK-002', 'name' => 'Biskuit Roma Kelapa 300 g', 'unit' => 'pcs', 'qty' => 2, 'sellPrice' => 10000, 'buyPrice' => 8000, 'subtotal' => 20000],
            ],
        ],
        [
            'id' => 'tx-seed-prev-3',
            'invoiceNumber' => "INV-{$dateKeyDaysAgo(3)}-0001",
            'createdAt' => $daysAgoAt(3, 11, 45),
            'cashierName' => 'Ibu Sari',
            'paymentMethod' => 'Tunai',
            'subtotal' => 164500,
            'discount' => 0,
            'total' => 164500,
            'totalProfit' => 23100,
            'cashPaid' => 170000,
            'changeAmount' => 5500,
            'status' => 'selesai',
            'items' => [
                ['productId' => 'prd-02', 'sku' => 'MYK-001', 'name' => 'Minyak Goreng Tropical 2 L', 'unit' => 'pouch', 'qty' => 2, 'sellPrice' => 37500, 'buyPrice' => 33000, 'subtotal' => 75000],
                ['productId' => 'prd-03', 'sku' => 'GLP-001', 'name' => 'Gula Pasir Gulaku 1 kg', 'unit' => 'kg', 'qty' => 3, 'sellPrice' => 17500, 'buyPrice' => 15000, 'subtotal' => 52500],
                ['productId' => 'prd-10', 'sku' => 'KPI-001', 'name' => 'Kopi Kapal Api Special Mix (Renceng)', 'unit' => 'renceng', 'qty' => 2, 'sellPrice' => 15000, 'buyPrice' => 12500, 'subtotal' => 30000],
                ['productId' => 'prd-05', 'sku' => 'MIE-001', 'name' => 'Indomie Goreng Original', 'unit' => 'pcs', 'qty' => 2, 'sellPrice' => 3500, 'buyPrice' => 2700, 'subtotal' => 7000],
            ],
        ],
    ];

    return [
        'settings' => [
            'storeName' => 'Kasir Ilham',
            'address' => 'Jl. Merdeka No. 18, Kel. Sukamaju',
            'phone' => '0812-3456-7890',
            'cashierName' => 'Ibu Sari',
            'receiptFooter' => 'Terima kasih! Barang yang sudah dibeli tidak dapat ditukar.',
            'purchaseDiscount' => defaultPurchaseDiscountConfig(),
        ],
        'products' => $products,
        'transactions' => $transactions,
        'users' => [],
        'activityLogs' => [],
    ];
}

function readDb(): array
{
    if (!is_dir(DATA_DIR)) {
        mkdir(DATA_DIR, 0775, true);
    }
    if (!file_exists(DATA_FILE)) {
        $seed = buildInitialSeed();
        file_put_contents(DATA_FILE, json_encode($seed, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE), LOCK_EX);
        return $seed;
    }

    $raw = file_get_contents(DATA_FILE);
    $parsed = is_string($raw) ? json_decode($raw, true) : null;
    if (!is_array($parsed)) {
        $seed = buildInitialSeed();
        file_put_contents(DATA_FILE, json_encode($seed, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE), LOCK_EX);
        return $seed;
    }

    $seedSettings = buildInitialSeed()['settings'];
    $settings = is_array($parsed['settings'] ?? null) ? array_merge($seedSettings, $parsed['settings']) : $seedSettings;
    $settings['purchaseDiscount'] = normalizePurchaseDiscountConfig($settings['purchaseDiscount'] ?? null);

    return [
        'settings' => $settings,
        'products' => is_array($parsed['products'] ?? null) ? $parsed['products'] : [],
        'transactions' => is_array($parsed['transactions'] ?? null) ? $parsed['transactions'] : [],
        'users' => is_array($parsed['users'] ?? null) ? $parsed['users'] : [],
        'activityLogs' => is_array($parsed['activityLogs'] ?? null) ? $parsed['activityLogs'] : [],
    ];
}

function mutateDb(callable $callback): mixed
{
    if (!is_dir(DATA_DIR)) {
        mkdir(DATA_DIR, 0775, true);
    }
    if (!file_exists(DATA_FILE)) {
        $seed = buildInitialSeed();
        file_put_contents(DATA_FILE, json_encode($seed, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE), LOCK_EX);
    }

    $fp = fopen(DATA_FILE, 'c+');
    if ($fp === false) {
        throw new RuntimeException('Gagal membuka berkas penyimpanan data.');
    }

    try {
        if (!flock($fp, LOCK_EX)) {
            throw new RuntimeException('Gagal mengunci berkas penyimpanan data.');
        }

        $size = filesize(DATA_FILE);
        $raw = $size > 0 ? fread($fp, $size) : '';
        $parsed = is_string($raw) ? json_decode($raw, true) : null;
        if (!is_array($parsed)) {
            $db = buildInitialSeed();
        } else {
            $seedSettings = buildInitialSeed()['settings'];
            $settings = is_array($parsed['settings'] ?? null) ? array_merge($seedSettings, $parsed['settings']) : $seedSettings;
            $settings['purchaseDiscount'] = normalizePurchaseDiscountConfig($settings['purchaseDiscount'] ?? null);
            $db = [
                'settings' => $settings,
                'products' => is_array($parsed['products'] ?? null) ? $parsed['products'] : [],
                'transactions' => is_array($parsed['transactions'] ?? null) ? $parsed['transactions'] : [],
                'users' => is_array($parsed['users'] ?? null) ? $parsed['users'] : [],
                'activityLogs' => is_array($parsed['activityLogs'] ?? null) ? $parsed['activityLogs'] : [],
            ];
        }

        $result = $callback($db);

        ftruncate($fp, 0);
        rewind($fp);
        fwrite($fp, json_encode($db, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
        fflush($fp);
        flock($fp, LOCK_UN);
        return $result;
    } catch (Throwable $e) {
        @flock($fp, LOCK_UN);
        throw $e;
    } finally {
        fclose($fp);
    }
}

function pushActivityLog(array &$db, array $actor, string $action, string $targetType, ?string $targetId, string $targetName, string $detail): void
{
    $entry = [
        'id' => 'log-' . time() . '-' . bin2hex(random_bytes(2)),
        'createdAt' => (new DateTimeImmutable('now'))->format(DateTimeInterface::ATOM),
        'actorId' => $actor['id'],
        'actorUsername' => $actor['username'],
        'actorName' => $actor['fullName'],
        'actorRole' => $actor['role'],
        'action' => $action,
        'targetType' => $targetType,
        'targetName' => $targetName,
        'detail' => $detail,
    ];
    if ($targetId !== null && $targetId !== '') {
        $entry['targetId'] = $targetId;
    }
    array_unshift($db['activityLogs'], $entry);
    if (count($db['activityLogs']) > 2000) {
        $db['activityLogs'] = array_slice($db['activityLogs'], 0, 2000);
    }
}

function localGetAuthStatus(): array
{
    $db = readDb();
    $envPass = trim(ADMIN_PASSCODE);
    $hasAdmin = false;
    foreach ($db['users'] as $u) {
        if (($u['role'] ?? '') === 'admin' && !empty($u['active'])) {
            $hasAdmin = true;
            break;
        }
    }
    return [
        'needsSetup' => $envPass === '' && !$hasAdmin,
        'envPasscodeActive' => $envPass !== '',
    ];
}

function localIsUserSessionValid(?array $user): bool
{
    if (!$user || empty($user['id']) || ($user['role'] ?? '') !== 'admin') {
        return false;
    }
    if ($user['id'] === 'env-admin') {
        return trim(ADMIN_PASSCODE) !== '';
    }
    $db = readDb();
    foreach ($db['users'] as $u) {
        if ($u['id'] === $user['id']) {
            return !empty($u['active']) && ($u['role'] ?? '') === 'admin';
        }
    }
    return false;
}

function localBootstrapFirstAdmin(string $username, string $fullName, string $password): array
{
    if (trim(ADMIN_PASSCODE) !== '') {
        throw new RuntimeException('Aktivasi awal dinonaktifkan karena ADMIN_PASSCODE sudah dikonfigurasi di server.');
    }
    $uErr = validateUsername($username);
    if ($uErr !== null) {
        throw new RuntimeException($uErr);
    }
    $pErr = validatePassword($password);
    if ($pErr !== null) {
        throw new RuntimeException($pErr);
    }
    if (mb_strlen(trim($fullName)) < 2) {
        throw new RuntimeException('Nama lengkap admin wajib diisi.');
    }

    return mutateDb(function (array &$db) use ($username, $fullName, $password): array {
        foreach ($db['users'] as $u) {
            if (($u['role'] ?? '') === 'admin' && !empty($u['active'])) {
                throw new RuntimeException('Akun admin sudah diaktivasi sebelumnya.');
            }
        }
        $adminUsername = mb_strtolower(trim($username));
        $nowIso = (new DateTimeImmutable('now'))->format(DateTimeInterface::ATOM);
        $adminUser = [
            'id' => 'usr-' . time() . '-adm',
            'username' => $adminUsername,
            'fullName' => trim($fullName),
            'role' => 'admin',
            'passwordHash' => password_hash($password, PASSWORD_DEFAULT),
            'active' => true,
            'createdAt' => $nowIso,
        ];
        $db['users'][] = $adminUser;

        $authUser = [
            'id' => $adminUser['id'],
            'username' => $adminUser['username'],
            'fullName' => $adminUser['fullName'],
            'role' => 'admin',
        ];
        pushActivityLog($db, $authUser, 'auth_setup', 'auth', $authUser['id'], $authUser['username'], 'Aktivasi akun Admin pertama');
        return $authUser;
    });
}

function localAuthenticateUser(string $username, string $password): array
{
    $normUser = mb_strtolower(trim($username));
    if ($normUser === '' || $password === '') {
        throw new RuntimeException('Username dan password wajib diisi.');
    }

    $envPass = trim(ADMIN_PASSCODE);
    if ($envPass !== '' && $normUser === 'admin' && hash_equals($envPass, $password)) {
        return mutateDb(function (array &$db): array {
            $envUser = [
                'id' => 'env-admin',
                'username' => 'admin',
                'fullName' => 'Administrator',
                'role' => 'admin',
            ];
            pushActivityLog($db, $envUser, 'auth_login', 'auth', $envUser['id'], $envUser['username'], 'Masuk sebagai Admin (Env Passcode)');
            return $envUser;
        });
    }

    return mutateDb(function (array &$db) use ($normUser, $password): array {
        $found = null;
        foreach ($db['users'] as $u) {
            if (mb_strtolower((string)($u['username'] ?? '')) === $normUser) {
                $found = $u;
                break;
            }
        }
        if (
            !$found ||
            empty($found['active']) ||
            ($found['role'] ?? '') !== 'admin' ||
            !password_verify($password, (string)($found['passwordHash'] ?? ''))
        ) {
            throw new RuntimeException('Username atau password admin tidak sesuai.');
        }

        $authUser = [
            'id' => $found['id'],
            'username' => $found['username'],
            'fullName' => $found['fullName'],
            'role' => 'admin',
        ];
        pushActivityLog($db, $authUser, 'auth_login', 'auth', $authUser['id'], $authUser['username'], 'Masuk sebagai Admin (Pengelola)');
        return $authUser;
    });
}

function localGetStoreSettings(): array
{
    return readDb()['settings'];
}

function localUpdateStoreSettings(array $patch, array $actor): array
{
    return mutateDb(function (array &$db) use ($patch, $actor): array {
        $current = $db['settings'];
        $purchaseDiscount = normalizePurchaseDiscountConfig($patch['purchaseDiscount'] ?? $current['purchaseDiscount']);
        $updated = [
            'storeName' => trim((string)($patch['storeName'] ?? $current['storeName'])) ?: $current['storeName'],
            'address' => trim((string)($patch['address'] ?? $current['address'])) ?: $current['address'],
            'phone' => trim((string)($patch['phone'] ?? $current['phone'])) ?: $current['phone'],
            'cashierName' => trim((string)($patch['cashierName'] ?? $current['cashierName'])) ?: $current['cashierName'],
            'receiptFooter' => trim((string)($patch['receiptFooter'] ?? $current['receiptFooter'])) ?: $current['receiptFooter'],
            'purchaseDiscount' => $purchaseDiscount,
        ];
        $db['settings'] = $updated;

        if (!empty($purchaseDiscount['enabled'])) {
            $parts = array_map(
                fn(array $t) => '>= ' . formatRupiah($t['minPurchase']) . ' (' . $t['discountPct'] . '%)',
                $purchaseDiscount['tiers']
            );
            $promoSummary = count($parts) > 0 ? implode(', ', $parts) : 'Aktif tanpa batas';
        } else {
            $promoSummary = 'Nonaktif';
        }
        pushActivityLog(
            $db,
            $actor,
            'settings_update',
            'settings',
            '1',
            $updated['storeName'],
            "Alamat: {$updated['address']} · Diskon Per-Beli: {$promoSummary}"
        );
        return $updated;
    });
}

function localListProducts(): array
{
    return readDb()['products'];
}

function localCreateProduct(array $input, array $actor): array
{
    $err = validateProductInput($input);
    if ($err !== null) {
        throw new RuntimeException($err);
    }
    return mutateDb(function (array &$db) use ($input, $actor): array {
        $skuUpper = mb_strtoupper(trim((string)$input['sku']));
        foreach ($db['products'] as $p) {
            if (mb_strtoupper((string)$p['sku']) === $skuUpper) {
                throw new RuntimeException("Kode SKU \"{$skuUpper}\" sudah digunakan produk lain.");
            }
        }
        $category = in_array($input['category'] ?? '', PRODUCT_CATEGORIES, true) ? $input['category'] : 'Lainnya';
        $newProduct = [
            'id' => 'prd-' . time() . '-' . bin2hex(random_bytes(2)),
            'sku' => $skuUpper,
            'name' => trim((string)$input['name']),
            'category' => $category,
            'unit' => trim((string)$input['unit']),
            'buyPrice' => (int)round((float)$input['buyPrice']),
            'sellPrice' => (int)round((float)$input['sellPrice']),
            'stock' => (int)round((float)$input['stock']),
            'minStock' => (int)round((float)$input['minStock']),
            'updatedAt' => (new DateTimeImmutable('now'))->format(DateTimeInterface::ATOM),
        ];
        array_unshift($db['products'], $newProduct);
        pushActivityLog(
            $db,
            $actor,
            'product_create',
            'product',
            $newProduct['id'],
            $newProduct['name'],
            "SKU {$newProduct['sku']} · Harga jual " . formatRupiah($newProduct['sellPrice']) . " · Stok awal {$newProduct['stock']} {$newProduct['unit']}"
        );
        return $newProduct;
    });
}

function localUpdateProduct(string $id, array $input, array $actor): array
{
    $err = validateProductInput($input);
    if ($err !== null) {
        throw new RuntimeException($err);
    }
    return mutateDb(function (array &$db) use ($id, $input, $actor): array {
        $skuUpper = mb_strtoupper(trim((string)$input['sku']));
        $foundIdx = null;
        foreach ($db['products'] as $idx => $p) {
            if ($p['id'] === $id) {
                $foundIdx = $idx;
            } elseif (mb_strtoupper((string)$p['sku']) === $skuUpper) {
                throw new RuntimeException("Kode SKU \"{$skuUpper}\" sudah digunakan produk lain.");
            }
        }
        if ($foundIdx === null) {
            throw new RuntimeException('Produk tidak ditemukan.');
        }
        $before = $db['products'][$foundIdx];
        $category = in_array($input['category'] ?? '', PRODUCT_CATEGORIES, true) ? $input['category'] : $before['category'];
        $updated = [
            'id' => $before['id'],
            'sku' => $skuUpper,
            'name' => trim((string)$input['name']),
            'category' => $category,
            'unit' => trim((string)$input['unit']),
            'buyPrice' => (int)round((float)$input['buyPrice']),
            'sellPrice' => (int)round((float)$input['sellPrice']),
            'stock' => (int)round((float)$input['stock']),
            'minStock' => (int)round((float)$input['minStock']),
            'updatedAt' => (new DateTimeImmutable('now'))->format(DateTimeInterface::ATOM),
        ];
        $db['products'][$foundIdx] = $updated;
        pushActivityLog(
            $db,
            $actor,
            'product_update',
            'product',
            $updated['id'],
            $updated['name'],
            describeProductChange($before, $updated)
        );
        return $updated;
    });
}

function localRestockProduct(string $id, int $addQty, array $actor): array
{
    if ($addQty <= 0) {
        throw new RuntimeException('Jumlah tambah stok minimal 1.');
    }
    return mutateDb(function (array &$db) use ($id, $addQty, $actor): array {
        foreach ($db['products'] as $idx => $p) {
            if ($p['id'] === $id) {
                $prevStock = (int)$p['stock'];
                $db['products'][$idx]['stock'] = $prevStock + $addQty;
                $db['products'][$idx]['updatedAt'] = (new DateTimeImmutable('now'))->format(DateTimeInterface::ATOM);
                $updated = $db['products'][$idx];
                pushActivityLog(
                    $db,
                    $actor,
                    'product_restock',
                    'product',
                    $updated['id'],
                    $updated['name'],
                    "Tambah +{$addQty} {$updated['unit']} (stok {$prevStock} -> {$updated['stock']})"
                );
                return $updated;
            }
        }
        throw new RuntimeException('Produk tidak ditemukan.');
    });
}

function localDeleteProduct(string $id, array $actor): void
{
    mutateDb(function (array &$db) use ($id, $actor): void {
        $target = null;
        $remaining = [];
        foreach ($db['products'] as $p) {
            if ($p['id'] === $id) {
                $target = $p;
            } else {
                $remaining[] = $p;
            }
        }
        if ($target === null) {
            throw new RuntimeException('Produk tidak ditemukan.');
        }
        $db['products'] = $remaining;
        pushActivityLog(
            $db,
            $actor,
            'product_delete',
            'product',
            $target['id'],
            $target['name'],
            "SKU {$target['sku']} · Sisa stok terakhir {$target['stock']} {$target['unit']}"
        );
    });
}

function localCheckoutTransaction(array $input, array $actor): array
{
    $items = $input['items'] ?? null;
    if (!is_array($items) || count($items) === 0) {
        throw new RuntimeException('Keranjang belanja masih kosong.');
    }

    return mutateDb(function (array &$db) use ($input, $items, $actor): array {
        $productIndexById = [];
        foreach ($db['products'] as $idx => $p) {
            $productIndexById[$p['id']] = $idx;
        }

        // Gabungkan jumlah jika productId sama muncul lebih dari sekali agar cek stok akurat
        $requestedQtyByProduct = [];
        foreach ($items as $line) {
            $pid = (string)($line['productId'] ?? '');
            $qty = (int)floor((float)($line['qty'] ?? 0));
            if ($qty <= 0) {
                throw new RuntimeException('Jumlah item harus minimal 1.');
            }
            if (!isset($productIndexById[$pid])) {
                throw new RuntimeException("Barang tidak ditemukan ({$pid}).");
            }
            $requestedQtyByProduct[$pid] = ($requestedQtyByProduct[$pid] ?? 0) + $qty;
        }

        foreach ($requestedQtyByProduct as $pid => $totalQty) {
            $p = $db['products'][$productIndexById[$pid]];
            if ((int)$p['stock'] < $totalQty) {
                throw new RuntimeException("Stok \"{$p['name']}\" tidak mencukupi (tersisa {$p['stock']}).");
            }
        }

        $resolvedItems = [];
        $subtotal = 0;
        $itemDiscountTotal = 0;
        $grossProfit = 0;

        foreach ($items as $line) {
            $pid = (string)$line['productId'];
            $qty = (int)floor((float)$line['qty']);
            $p = $db['products'][$productIndexById[$pid]];
            $sellPrice = (int)$p['sellPrice'];
            $buyPrice = (int)$p['buyPrice'];
            $lineGross = $sellPrice * $qty;
            $itemDiscountMode = ($line['discountType'] ?? 'rp') === 'pct' ? 'pct' : 'rp';
            $itemDiscount = computeItemDiscountAmount($sellPrice, $qty, $itemDiscountMode, (float)($line['discountValue'] ?? 0));
            $lineSub = max(0, $lineGross - $itemDiscount);

            $subtotal += $lineSub;
            $itemDiscountTotal += $itemDiscount;
            $grossProfit += ($sellPrice - $buyPrice) * $qty - $itemDiscount;

            $resolvedItem = [
                'productId' => $p['id'],
                'sku' => $p['sku'],
                'name' => $p['name'],
                'unit' => $p['unit'],
                'qty' => $qty,
                'sellPrice' => $sellPrice,
                'buyPrice' => $buyPrice,
                'subtotal' => $lineSub,
            ];
            if ($itemDiscount > 0) {
                $resolvedItem['discount'] = $itemDiscount;
            }
            $resolvedItems[] = $resolvedItem;
        }

        $cartDiscountMode = ($input['discountType'] ?? 'rp') === 'pct' ? 'pct' : 'rp';
        $rawCartDiscountVal = isset($input['discountValue'])
            ? (float)$input['discountValue']
            : (float)($input['discount'] ?? 0);

        if (!empty($input['useAutoDiscount'])) {
            $autoMatch = getMatchingPurchaseDiscount($subtotal, $db['settings']['purchaseDiscount'] ?? null);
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

        $now = new DateTimeImmutable('now');
        $nowIso = $now->format(DateTimeInterface::ATOM);
        foreach ($requestedQtyByProduct as $pid => $totalQty) {
            $idx = $productIndexById[$pid];
            $db['products'][$idx]['stock'] -= $totalQty;
            $db['products'][$idx]['updatedAt'] = $nowIso;
        }

        $todayKey = $now->format('Ymd');
        $prefix = "INV-{$todayKey}-";
        $prefixLen = strlen($prefix);
        $maxSeq = 0;
        foreach ($db['transactions'] as $t) {
            $inv = (string)($t['invoiceNumber'] ?? '');
            if (str_starts_with($inv, $prefix)) {
                $suffix = substr($inv, $prefixLen);
                if ($suffix !== '' && ctype_digit($suffix)) {
                    $maxSeq = max($maxSeq, (int)$suffix);
                }
            }
        }
        $invoiceNumber = $prefix . str_pad((string)($maxSeq + 1), 4, '0', STR_PAD_LEFT);

        $tx = [
            'id' => 'tx-' . time() . '-' . bin2hex(random_bytes(2)),
            'invoiceNumber' => $invoiceNumber,
            'createdAt' => $nowIso,
            'cashierId' => $actor['id'],
            'cashierName' => $actor['fullName'] ?: $db['settings']['cashierName'],
            'paymentMethod' => $paymentMethod,
            'subtotal' => $subtotal,
            'discount' => $discount,
            'total' => $total,
            'totalProfit' => $totalProfit,
            'cashPaid' => $paymentMethod === 'Tunai' ? $cashPaidInput : $total,
            'changeAmount' => $changeInfo['change'],
            'status' => 'selesai',
            'items' => $resolvedItems,
        ];
        if ($itemDiscountTotal > 0) {
            $tx['itemDiscountTotal'] = $itemDiscountTotal;
        }

        array_unshift($db['transactions'], $tx);
        $totalQty = array_sum(array_map(fn(array $i) => (int)$i['qty'], $resolvedItems));
        pushActivityLog(
            $db,
            $actor,
            'transaction_checkout',
            'transaction',
            $tx['id'],
            $tx['invoiceNumber'],
            "Melayani {$totalQty} item · {$tx['paymentMethod']} · Total " . formatRupiah($tx['total'])
        );

        return $tx;
    });
}

function localListMyTodayTransactions(array $user): array
{
    $db = readDb();
    $todayKey = getLocalDateKey();
    $userNameNorm = mb_strtolower(trim((string)($user['fullName'] ?? '')));

    $filtered = array_values(array_filter($db['transactions'], function (array $tx) use ($todayKey, $user, $userNameNorm): bool {
        if (getLocalDateKey($tx['createdAt'] ?? '') !== $todayKey) {
            return false;
        }
        if (!empty($tx['cashierId'])) {
            return $tx['cashierId'] === $user['id'];
        }
        return mb_strtolower(trim((string)($tx['cashierName'] ?? ''))) === $userNameNorm;
    }));

    usort($filtered, fn(array $a, array $b) => strcmp((string)$b['createdAt'], (string)$a['createdAt']));
    return array_slice($filtered, 0, 10);
}

function localVoidTransaction(string $transactionId, array $actor, string $reason = ''): array
{
    return mutateDb(function (array &$db) use ($transactionId, $actor, $reason): array {
        $foundIdx = null;
        foreach ($db['transactions'] as $idx => $t) {
            if ($t['id'] === $transactionId) {
                $foundIdx = $idx;
                break;
            }
        }
        if ($foundIdx === null) {
            throw new RuntimeException('Transaksi tidak ditemukan.');
        }

        $tx = $db['transactions'][$foundIdx];
        if (($tx['status'] ?? 'selesai') === 'void') {
            throw new RuntimeException('Transaksi ini sudah dibatalkan (void) sebelumnya.');
        }
        $todayKey = getLocalDateKey();
        if (getLocalDateKey($tx['createdAt'] ?? '') !== $todayKey) {
            throw new RuntimeException('Hanya transaksi hari ini yang dapat dibatalkan (void).');
        }

        $nowIso = (new DateTimeImmutable('now'))->format(DateTimeInterface::ATOM);
        foreach ($tx['items'] as $item) {
            foreach ($db['products'] as $pIdx => $p) {
                if ($p['id'] === $item['productId']) {
                    $db['products'][$pIdx]['stock'] += (int)$item['qty'];
                    $db['products'][$pIdx]['updatedAt'] = $nowIso;
                    break;
                }
            }
        }

        $cleanReason = trim($reason) !== '' ? trim($reason) : 'Dibatalkan kasir';
        $db['transactions'][$foundIdx]['status'] = 'void';
        $db['transactions'][$foundIdx]['voidedAt'] = $nowIso;
        $db['transactions'][$foundIdx]['voidedBy'] = $actor['fullName'];
        $db['transactions'][$foundIdx]['voidReason'] = $cleanReason;

        $voided = $db['transactions'][$foundIdx];
        pushActivityLog(
            $db,
            $actor,
            'transaction_void',
            'transaction',
            $voided['id'],
            $voided['invoiceNumber'],
            "Alasan: {$cleanReason} · Nilai " . formatRupiah((int)$voided['total'])
        );

        return $voided;
    });
}

function localGetDailyReport(?string $dateKey): array
{
    $db = readDb();
    $target = normalizeValidDateKey($dateKey);
    return computeDailyReport($db['transactions'], $target, $db['products']);
}

function localListActivityLogs(int $limit = 300): array
{
    $safeLimit = max(1, min(1000, $limit));
    return array_slice(readDb()['activityLogs'], 0, $safeLimit);
}

// Unified Store API: Supabase (online) -> MySQL/phpMyAdmin (offline DB) -> JSON fallback
function resolveStorageDriver(): string
{
    $explicit = defined('DB_DRIVER') ? strtolower(trim(DB_DRIVER)) : '';
    if ($explicit === 'json' || $explicit === 'local') {
        return 'local';
    }
    if ($explicit === 'mysql') {
        return 'mysql';
    }
    if ($explicit === 'supabase') {
        return 'supabase';
    }
    if (isSupabaseConfigured()) {
        return 'supabase';
    }
    if (isMysqlConfigured()) {
        return 'mysql';
    }
    return 'local';
}

function getAuthStatus(): array
{
    return match (resolveStorageDriver()) {
        'supabase' => sbGetAuthStatus(),
        'mysql' => mysqlGetAuthStatus(),
        default => localGetAuthStatus(),
    };
}

function isUserSessionValid(?array $user): bool
{
    if (!$user) {
        return false;
    }
    return match (resolveStorageDriver()) {
        'supabase' => sbIsUserSessionValid($user),
        'mysql' => mysqlIsUserSessionValid($user),
        default => localIsUserSessionValid($user),
    };
}

function bootstrapFirstAdmin(string $username, string $fullName, string $password): array
{
    return match (resolveStorageDriver()) {
        'supabase' => sbBootstrapFirstAdmin($username, $fullName, $password),
        'mysql' => mysqlBootstrapFirstAdmin($username, $fullName, $password),
        default => localBootstrapFirstAdmin($username, $fullName, $password),
    };
}

function authenticateUser(string $username, string $password): array
{
    return match (resolveStorageDriver()) {
        'supabase' => sbAuthenticateUser($username, $password),
        'mysql' => mysqlAuthenticateUser($username, $password),
        default => localAuthenticateUser($username, $password),
    };
}

function getStoreSettings(): array
{
    return match (resolveStorageDriver()) {
        'supabase' => sbGetStoreSettings(),
        'mysql' => mysqlGetStoreSettings(),
        default => localGetStoreSettings(),
    };
}

function updateStoreSettings(array $patch, array $actor): array
{
    return match (resolveStorageDriver()) {
        'supabase' => sbUpdateStoreSettings($patch, $actor),
        'mysql' => mysqlUpdateStoreSettings($patch, $actor),
        default => localUpdateStoreSettings($patch, $actor),
    };
}

function listProducts(): array
{
    return match (resolveStorageDriver()) {
        'supabase' => sbListProducts(),
        'mysql' => mysqlListProducts(),
        default => localListProducts(),
    };
}

function createProduct(array $input, array $actor): array
{
    return match (resolveStorageDriver()) {
        'supabase' => sbCreateProduct($input, $actor),
        'mysql' => mysqlCreateProduct($input, $actor),
        default => localCreateProduct($input, $actor),
    };
}

function updateProduct(string $id, array $input, array $actor): array
{
    return match (resolveStorageDriver()) {
        'supabase' => sbUpdateProduct($id, $input, $actor),
        'mysql' => mysqlUpdateProduct($id, $input, $actor),
        default => localUpdateProduct($id, $input, $actor),
    };
}

function restockProduct(string $id, int $addQty, array $actor): array
{
    return match (resolveStorageDriver()) {
        'supabase' => sbRestockProduct($id, $addQty, $actor),
        'mysql' => mysqlRestockProduct($id, $addQty, $actor),
        default => localRestockProduct($id, $addQty, $actor),
    };
}

function deleteProduct(string $id, array $actor): void
{
    match (resolveStorageDriver()) {
        'supabase' => sbDeleteProduct($id, $actor),
        'mysql' => mysqlDeleteProduct($id, $actor),
        default => localDeleteProduct($id, $actor),
    };
}

function checkoutTransaction(array $input, array $actor): array
{
    return match (resolveStorageDriver()) {
        'supabase' => sbCheckoutTransaction($input, $actor),
        'mysql' => mysqlCheckoutTransaction($input, $actor),
        default => localCheckoutTransaction($input, $actor),
    };
}

function listMyTodayTransactions(array $user): array
{
    return match (resolveStorageDriver()) {
        'supabase' => sbListMyTodayTransactions($user),
        'mysql' => mysqlListMyTodayTransactions($user),
        default => localListMyTodayTransactions($user),
    };
}

function voidTransaction(string $transactionId, array $actor, string $reason = ''): array
{
    return match (resolveStorageDriver()) {
        'supabase' => sbVoidTransaction($transactionId, $actor, $reason),
        'mysql' => mysqlVoidTransaction($transactionId, $actor, $reason),
        default => localVoidTransaction($transactionId, $actor, $reason),
    };
}

function getDailyReport(?string $dateKey): array
{
    return match (resolveStorageDriver()) {
        'supabase' => sbGetDailyReport($dateKey),
        'mysql' => mysqlGetDailyReport($dateKey),
        default => localGetDailyReport($dateKey),
    };
}

function listActivityLogs(int $limit = 300): array
{
    return match (resolveStorageDriver()) {
        'supabase' => sbListActivityLogs($limit),
        'mysql' => mysqlListActivityLogs($limit),
        default => localListActivityLogs($limit),
    };
}
