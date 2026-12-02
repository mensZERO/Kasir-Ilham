<?php
declare(strict_types=1);

const PRODUCT_CATEGORIES = [
    'Sembako',
    'Minuman',
    'Makanan Ringan',
    'Bumbu Dapur',
    'Kebersihan',
    'Lainnya',
];

const PAYMENT_METHODS = ['Tunai', 'QRIS', 'Transfer'];

const DEFAULT_LOW_STOCK_THRESHOLD = 5;

function e(mixed $value): string
{
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function jsonResponse(mixed $data, int $status = 200): never
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

function getCsrfToken(): string
{
    if (empty($_SESSION['csrf_token']) || !is_string($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function verifyCsrfToken(?string $token): bool
{
    $sessionToken = $_SESSION['csrf_token'] ?? '';
    if (!is_string($sessionToken) || $sessionToken === '' || !is_string($token) || $token === '') {
        return false;
    }
    return hash_equals($sessionToken, $token);
}

function formatRupiah(int|float $amount): string
{
    $safe = is_finite((float)$amount) ? (int)round((float)$amount) : 0;
    $prefix = $safe < 0 ? '-Rp ' : 'Rp ';
    return $prefix . number_format(abs($safe), 0, ',', '.');
}

function formatCompactRupiah(int|float $amount): string
{
    $safe = is_finite((float)$amount) ? (int)round((float)$amount) : 0;
    if (abs($safe) >= 1000000) {
        $jt = rtrim(rtrim(number_format($safe / 1000000, 1, ',', ''), '0'), ',');
        return 'Rp ' . $jt . 'jt';
    }
    if (abs($safe) >= 1000) {
        return 'Rp ' . (int)round($safe / 1000) . 'rb';
    }
    return 'Rp ' . $safe;
}

function getLocalDateKey(?string $isoOrDate = null): string
{
    try {
        $dt = $isoOrDate ? new DateTimeImmutable($isoOrDate) : new DateTimeImmutable('now');
        $dt = $dt->setTimezone(new DateTimeZone(date_default_timezone_get()));
        return $dt->format('Y-m-d');
    } catch (Throwable) {
        return '';
    }
}

function normalizeValidDateKey(?string $dateKey): string
{
    if (is_string($dateKey) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $dateKey)) {
        $dt = DateTimeImmutable::createFromFormat('!Y-m-d', $dateKey, new DateTimeZone(date_default_timezone_get()));
        if ($dt !== false && $dt->format('Y-m-d') === $dateKey) {
            return $dateKey;
        }
    }
    return getLocalDateKey();
}

function formatIndonesianDateTime(?string $isoString): string
{
    if (!$isoString) {
        return '-';
    }
    try {
        $dt = new DateTimeImmutable($isoString);
        $dt = $dt->setTimezone(new DateTimeZone(date_default_timezone_get()));
        $months = [
            1 => 'Jan', 2 => 'Feb', 3 => 'Mar', 4 => 'Apr',
            5 => 'Mei', 6 => 'Jun', 7 => 'Jul', 8 => 'Agu',
            9 => 'Sep', 10 => 'Okt', 11 => 'Nov', 12 => 'Des',
        ];
        $m = $months[(int)$dt->format('n')] ?? $dt->format('M');
        return $dt->format('d') . ' ' . $m . ' ' . $dt->format('Y, H:i');
    } catch (Throwable) {
        return (string)$isoString;
    }
}

function validateUsername(string $username): ?string
{
    $trimmed = trim($username);
    $len = mb_strlen($trimmed);
    if ($len < 3 || $len > 32) {
        return 'Username harus antara 3 sampai 32 karakter.';
    }
    if (!preg_match('/^[a-zA-Z0-9._-]+$/', $trimmed)) {
        return 'Username hanya boleh berisi huruf, angka, titik, garis bawah, atau tanda hubung.';
    }
    return null;
}

function validatePassword(string $password): ?string
{
    if (mb_strlen($password) < 6) {
        return 'Password minimal 6 karakter.';
    }
    return null;
}

function validateProductInput(array $input): ?string
{
    $sku = trim((string)($input['sku'] ?? ''));
    $name = trim((string)($input['name'] ?? ''));
    $unit = trim((string)($input['unit'] ?? ''));
    $buyPrice = $input['buyPrice'] ?? null;
    $sellPrice = $input['sellPrice'] ?? null;
    $stock = $input['stock'] ?? null;
    $minStock = $input['minStock'] ?? null;

    if (mb_strlen($sku) < 2) {
        return 'Kode SKU / Barcode wajib diisi (minimal 2 karakter).';
    }
    if (mb_strlen($name) < 2) {
        return 'Nama barang wajib diisi (minimal 2 karakter).';
    }
    if (mb_strlen($unit) < 1) {
        return 'Satuan barang wajib diisi (misal: pcs, kg, liter).';
    }
    if (!is_numeric($buyPrice) || (float)$buyPrice < 0) {
        return 'Harga beli tidak boleh negatif.';
    }
    if (!is_numeric($sellPrice) || (float)$sellPrice <= 0) {
        return 'Harga jual harus lebih dari Rp 0.';
    }
    if (!is_numeric($stock) || (float)$stock < 0) {
        return 'Stok awal tidak boleh negatif.';
    }
    if (!is_numeric($minStock) || (float)$minStock < 0) {
        return 'Batas stok minimum tidak boleh negatif.';
    }
    return null;
}

function getStockStatus(int $stock, int $minStock): string
{
    if ($stock <= 0) {
        return 'habis';
    }
    if ($stock <= $minStock) {
        return 'menipis';
    }
    return 'aman';
}

function isBelowStockThreshold(array $product, int $threshold = DEFAULT_LOW_STOCK_THRESHOLD): bool
{
    $safeThreshold = max(1, $threshold);
    $stock = (int)($product['stock'] ?? 0);
    $minStock = (int)($product['minStock'] ?? 0);
    return $stock < $safeThreshold || $stock <= $minStock;
}

function getLowStockAlertProducts(array $products, int $threshold = DEFAULT_LOW_STOCK_THRESHOLD): array
{
    $alerts = array_values(array_filter($products, fn(array $p) => isBelowStockThreshold($p, $threshold)));
    usort($alerts, function (array $a, array $b): int {
        $cmp = ((int)$a['stock']) <=> ((int)$b['stock']);
        return $cmp !== 0 ? $cmp : strcmp((string)$a['name'], (string)$b['name']);
    });
    return $alerts;
}

function defaultPurchaseDiscountConfig(): array
{
    return [
        'enabled' => true,
        'tiers' => [
            ['id' => 'tier-100k', 'minPurchase' => 100000, 'discountPct' => 2],
        ],
    ];
}

function normalizePurchaseDiscountConfig(mixed $raw): array
{
    if (!is_array($raw)) {
        return defaultPurchaseDiscountConfig();
    }
    $enabled = isset($raw['enabled']) ? (bool)$raw['enabled'] : true;
    $rawTiers = is_array($raw['tiers'] ?? null) ? $raw['tiers'] : defaultPurchaseDiscountConfig()['tiers'];
    $tiers = [];
    $seenMin = [];

    foreach ($rawTiers as $item) {
        if (!is_array($item)) {
            continue;
        }
        $minPurchase = (int)round((float)($item['minPurchase'] ?? 0));
        $discountPct = (float)($item['discountPct'] ?? 0);
        if ($minPurchase <= 0 || $discountPct <= 0 || $discountPct > 100) {
            continue;
        }
        if (isset($seenMin[$minPurchase])) {
            continue;
        }
        $seenMin[$minPurchase] = true;
        $id = trim((string)($item['id'] ?? ''));
        $tiers[] = [
            'id' => $id !== '' ? $id : 'tier-' . $minPurchase,
            'minPurchase' => $minPurchase,
            'discountPct' => round($discountPct * 100) / 100,
        ];
    }

    usort($tiers, fn(array $a, array $b) => $a['minPurchase'] <=> $b['minPurchase']);

    return [
        'enabled' => $enabled,
        'tiers' => $tiers,
    ];
}

function computeItemDiscountAmount(int $sellPrice, int $qty, string $discountType = 'rp', float $discountValue = 0): int
{
    $safeQty = max(0, $qty);
    $gross = max(0, $sellPrice) * $safeQty;
    if ($gross <= 0 || !is_finite($discountValue) || $discountValue <= 0) {
        return 0;
    }
    if ($discountType === 'pct') {
        $pct = max(0, min(100, $discountValue));
        return min($gross, (int)round(($gross * $pct) / 100));
    }
    return max(0, min($gross, (int)round($discountValue)));
}

function computeCartDiscountAmount(int $subtotalAfterItems, string $discountType = 'rp', float $rawValue = 0): int
{
    $base = max(0, $subtotalAfterItems);
    if ($base <= 0 || !is_finite($rawValue) || $rawValue <= 0) {
        return 0;
    }
    if ($discountType === 'pct') {
        $pct = max(0, min(100, $rawValue));
        return min($base, (int)round(($base * $pct) / 100));
    }
    return max(0, min($base, (int)round($rawValue)));
}

function getMatchingPurchaseDiscount(int $subtotalAfterItems, mixed $config): array
{
    $normalized = normalizePurchaseDiscountConfig($config);
    $safeSubtotal = max(0, $subtotalAfterItems);

    if (!$normalized['enabled'] || count($normalized['tiers']) === 0) {
        return [
            'matchedTier' => null,
            'discountPct' => 0,
            'discountAmount' => 0,
            'nextTier' => null,
            'remainingToNext' => 0,
        ];
    }

    $matchedTier = null;
    $nextTier = null;

    foreach ($normalized['tiers'] as $tier) {
        if ($safeSubtotal >= $tier['minPurchase']) {
            if (
                $matchedTier === null ||
                $tier['discountPct'] >= $matchedTier['discountPct'] ||
                $tier['minPurchase'] > $matchedTier['minPurchase']
            ) {
                $matchedTier = $tier;
            }
        } elseif ($nextTier === null) {
            $nextTier = $tier;
        }
    }

    $discountPct = $matchedTier ? (float)$matchedTier['discountPct'] : 0.0;
    $discountAmount = $matchedTier ? computeCartDiscountAmount($safeSubtotal, 'pct', $discountPct) : 0;
    $remainingToNext = $nextTier ? max(0, $nextTier['minPurchase'] - $safeSubtotal) : 0;

    return [
        'matchedTier' => $matchedTier,
        'discountPct' => $discountPct,
        'discountAmount' => $discountAmount,
        'nextTier' => $nextTier,
        'remainingToNext' => $remainingToNext,
    ];
}

function calculateChange(int $total, int $cashPaid, string $paymentMethod = 'Tunai'): array
{
    if ($paymentMethod !== 'Tunai') {
        return ['change' => 0, 'isSufficient' => $total > 0];
    }
    if ($total <= 0) {
        return ['change' => 0, 'isSufficient' => false];
    }
    $diff = $cashPaid - $total;
    return [
        'change' => max(0, $diff),
        'isSufficient' => $cashPaid >= $total,
    ];
}

function computeInventorySummary(array $products, int $threshold = DEFAULT_LOW_STOCK_THRESHOLD): array
{
    $lowStockCount = 0;
    $outOfStockCount = 0;
    $inventoryAssetValue = 0;

    foreach ($products as $p) {
        $stock = (int)($p['stock'] ?? 0);
        $buyPrice = (int)($p['buyPrice'] ?? 0);
        if ($stock <= 0) {
            $outOfStockCount++;
        } elseif (isBelowStockThreshold($p, $threshold)) {
            $lowStockCount++;
        }
        $inventoryAssetValue += max(0, $stock) * max(0, $buyPrice);
    }

    return [
        'totalSku' => count($products),
        'lowStockCount' => $lowStockCount,
        'outOfStockCount' => $outOfStockCount,
        'inventoryAssetValue' => $inventoryAssetValue,
    ];
}

function computeDailyReport(array $allTransactions, string $targetDate, array $products = []): array
{
    $dayAll = array_values(array_filter(
        $allTransactions,
        fn(array $tx) => getLocalDateKey($tx['createdAt'] ?? '') === $targetDate
    ));

    $voidedCount = count(array_filter($dayAll, fn(array $tx) => ($tx['status'] ?? 'selesai') === 'void'));
    $dayTransactions = array_values(array_filter(
        $dayAll,
        fn(array $tx) => ($tx['status'] ?? 'selesai') !== 'void'
    ));
    usort($dayTransactions, fn(array $a, array $b) => strcmp((string)$b['createdAt'], (string)$a['createdAt']));

    $totalRevenue = 0;
    $totalProfit = 0;
    $totalItemsSold = 0;

    $paymentBreakdown = [
        'Tunai' => ['count' => 0, 'total' => 0],
        'QRIS' => ['count' => 0, 'total' => 0],
        'Transfer' => ['count' => 0, 'total' => 0],
    ];

    $hourBuckets = [];
    for ($h = 6; $h <= 22; $h++) {
        $hourBuckets[$h] = ['revenue' => 0, 'count' => 0];
    }

    $productAgg = [];
    $productCategoryMap = [];
    foreach ($products as $p) {
        $productCategoryMap[$p['id']] = $p['category'];
        $productCategoryMap[$p['sku']] = $p['category'];
    }
    $categoryAgg = [];

    foreach ($dayTransactions as $tx) {
        $totalRevenue += (int)$tx['total'];
        $totalProfit += (int)$tx['totalProfit'];

        $method = isset($paymentBreakdown[$tx['paymentMethod'] ?? '']) ? $tx['paymentMethod'] : 'Tunai';
        $paymentBreakdown[$method]['count']++;
        $paymentBreakdown[$method]['total'] += (int)$tx['total'];

        try {
            $dt = (new DateTimeImmutable($tx['createdAt']))->setTimezone(new DateTimeZone(date_default_timezone_get()));
            $hour = (int)$dt->format('G');
        } catch (Throwable) {
            $hour = 12;
        }
        if (!isset($hourBuckets[$hour])) {
            $hourBuckets[$hour] = ['revenue' => 0, 'count' => 0];
        }
        $hourBuckets[$hour]['revenue'] += (int)$tx['total'];
        $hourBuckets[$hour]['count']++;

        foreach ($tx['items'] as $item) {
            $qty = (int)$item['qty'];
            $sub = (int)$item['subtotal'];
            $totalItemsSold += $qty;
            $pid = (string)$item['productId'];

            if (!isset($productAgg[$pid])) {
                $productAgg[$pid] = [
                    'productId' => $pid,
                    'name' => $item['name'],
                    'unit' => $item['unit'],
                    'qtySold' => 0,
                    'revenue' => 0,
                ];
            }
            $productAgg[$pid]['qtySold'] += $qty;
            $productAgg[$pid]['revenue'] += $sub;

            $category = $productCategoryMap[$pid] ?? $productCategoryMap[$item['sku']] ?? 'Lainnya';
            $itemDiscount = (int)($item['discount'] ?? 0);
            $itemProfit = ((int)$item['sellPrice'] - (int)$item['buyPrice']) * $qty - $itemDiscount;
            if (!isset($categoryAgg[$category])) {
                $categoryAgg[$category] = [
                    'category' => $category,
                    'revenue' => 0,
                    'profit' => 0,
                    'qtySold' => 0,
                ];
            }
            $categoryAgg[$category]['revenue'] += $sub;
            $categoryAgg[$category]['profit'] += $itemProfit;
            $categoryAgg[$category]['qtySold'] += $qty;
        }
    }

    // Tren 7 hari terakhir berakhir pada $targetDate
    $dailyMap = [];
    foreach ($allTransactions as $tx) {
        if (($tx['status'] ?? 'selesai') === 'void') {
            continue;
        }
        $key = getLocalDateKey($tx['createdAt'] ?? '');
        if ($key === '') {
            continue;
        }
        if (!isset($dailyMap[$key])) {
            $dailyMap[$key] = ['revenue' => 0, 'profit' => 0, 'count' => 0];
        }
        $dailyMap[$key]['revenue'] += (int)$tx['total'];
        $dailyMap[$key]['profit'] += (int)$tx['totalProfit'];
        $dailyMap[$key]['count']++;
    }

    $safeTargetDate = normalizeValidDateKey($targetDate);
    $anchor = new DateTimeImmutable($safeTargetDate . ' 12:00:00');
    $months = [
        1 => 'Jan', 2 => 'Feb', 3 => 'Mar', 4 => 'Apr',
        5 => 'Mei', 6 => 'Jun', 7 => 'Jul', 8 => 'Agu',
        9 => 'Sep', 10 => 'Okt', 11 => 'Nov', 12 => 'Des',
    ];
    $weeklyTrend = [];
    for ($offset = 6; $offset >= 0; $offset--) {
        $d = $anchor->modify("-{$offset} days");
        $key = $d->format('Y-m-d');
        $stats = $dailyMap[$key] ?? ['revenue' => 0, 'profit' => 0, 'count' => 0];
        $label = (int)$d->format('j') . ' ' . ($months[(int)$d->format('n')] ?? $d->format('M'));
        $weeklyTrend[] = [
            'date' => $key,
            'label' => $label,
            'revenue' => $stats['revenue'],
            'profit' => $stats['profit'],
            'count' => $stats['count'],
        ];
    }

    $categorySales = array_values($categoryAgg);
    usort($categorySales, fn(array $a, array $b) => ($b['revenue'] <=> $a['revenue']) ?: ($b['qtySold'] <=> $a['qtySold']));

    ksort($hourBuckets);
    $hourlySales = [];
    foreach ($hourBuckets as $hour => $data) {
        $hourlySales[] = [
            'hour' => str_pad((string)$hour, 2, '0', STR_PAD_LEFT) . ':00',
            'revenue' => $data['revenue'],
            'count' => $data['count'],
        ];
    }

    $topProducts = array_values($productAgg);
    usort($topProducts, fn(array $a, array $b) => ($b['qtySold'] <=> $a['qtySold']) ?: ($b['revenue'] <=> $a['revenue']));
    $topProducts = array_slice($topProducts, 0, 6);

    $transactionCount = count($dayTransactions);
    $averageBasket = $transactionCount > 0 ? (int)round($totalRevenue / $transactionCount) : 0;

    return [
        'date' => $targetDate,
        'totalRevenue' => $totalRevenue,
        'totalProfit' => $totalProfit,
        'transactionCount' => $transactionCount,
        'voidedCount' => $voidedCount,
        'totalItemsSold' => $totalItemsSold,
        'averageBasket' => $averageBasket,
        'paymentBreakdown' => $paymentBreakdown,
        'hourlySales' => $hourlySales,
        'weeklyTrend' => $weeklyTrend,
        'categorySales' => $categorySales,
        'topProducts' => $topProducts,
        'transactions' => $dayTransactions,
    ];
}

function escapeCsvCell(string|int|float $value): string
{
    if (is_int($value) || is_float($value)) {
        return is_finite((float)$value) ? (string)$value : '0';
    }
    $str = (string)$value;
    $safe = preg_match('/^[=+\-@\t\r]/', $str) ? "'" . $str : $str;
    $escaped = str_replace('"', '""', $safe);
    return '"' . $escaped . '"';
}

function buildDailyCsv(array $report, string $delimiter = ','): string
{
    $header = implode($delimiter, array_map('escapeCsvCell', [
        'No Struk',
        'Waktu',
        'Kasir',
        'Metode Bayar',
        'Jumlah Item',
        'Rincian Barang',
        'Subtotal',
        'Diskon',
        'Total',
        'Laba Kotor',
        'Uang Dibayar',
        'Kembalian',
    ]));

    $totalItems = 0;
    $totalSubtotal = 0;
    $totalDiscount = 0;
    $totalPaid = 0;
    $totalChange = 0;
    $rows = [];

    foreach ($report['transactions'] as $tx) {
        $itemCount = 0;
        $parts = [];
        foreach ($tx['items'] as $i) {
            $itemCount += (int)$i['qty'];
            $parts[] = $i['name'] . ' x' . $i['qty'];
        }
        $totalItems += $itemCount;
        $totalSubtotal += (int)$tx['subtotal'];
        $totalDiscount += (int)$tx['discount'];
        $totalPaid += (int)$tx['cashPaid'];
        $totalChange += (int)$tx['changeAmount'];

        $rows[] = implode($delimiter, array_map('escapeCsvCell', [
            $tx['invoiceNumber'],
            formatIndonesianDateTime($tx['createdAt']),
            $tx['cashierName'],
            $tx['paymentMethod'],
            $itemCount,
            implode('; ', $parts),
            (int)$tx['subtotal'],
            (int)$tx['discount'],
            (int)$tx['total'],
            (int)$tx['totalProfit'],
            (int)$tx['cashPaid'],
            (int)$tx['changeAmount'],
        ]));
    }

    $summaryRow = implode($delimiter, array_map('escapeCsvCell', [
        'TOTAL',
        $report['date'],
        $report['transactionCount'] . ' Transaksi',
        '',
        $totalItems,
        '',
        $totalSubtotal,
        $totalDiscount,
        (int)$report['totalRevenue'],
        (int)$report['totalProfit'],
        $totalPaid,
        $totalChange,
    ]));

    $lines = array_merge([$header], $rows, [$summaryRow]);
    return "\xEF\xBB\xBF" . implode("\r\n", $lines);
}

function getActivityMeta(string $action): array
{
    $map = [
        'product_create' => ['label' => 'Tambah Barang', 'category' => 'inventaris', 'tone' => 'emerald'],
        'product_update' => ['label' => 'Edit Barang', 'category' => 'inventaris', 'tone' => 'sky'],
        'product_restock' => ['label' => 'Restok Masuk', 'category' => 'inventaris', 'tone' => 'emerald'],
        'product_delete' => ['label' => 'Hapus Barang', 'category' => 'inventaris', 'tone' => 'red'],
        'transaction_checkout' => ['label' => 'Melayani Pembeli', 'category' => 'transaksi', 'tone' => 'emerald'],
        'transaction_void' => ['label' => 'Batalkan Transaksi (Void)', 'category' => 'transaksi', 'tone' => 'red'],
        'user_create' => ['label' => 'Buat Akun Baru', 'category' => 'akun', 'tone' => 'sky'],
        'user_status' => ['label' => 'Ubah Status Akun', 'category' => 'akun', 'tone' => 'amber'],
        'user_password_reset' => ['label' => 'Reset Password Akun', 'category' => 'akun', 'tone' => 'amber'],
        'settings_update' => ['label' => 'Ubah Pengaturan Toko', 'category' => 'akun', 'tone' => 'slate'],
        'auth_login' => ['label' => 'Masuk (Login)', 'category' => 'akses', 'tone' => 'slate'],
        'auth_setup' => ['label' => 'Aktivasi Sistem Awal', 'category' => 'akses', 'tone' => 'sky'],
    ];
    return $map[$action] ?? ['label' => $action, 'category' => 'akses', 'tone' => 'slate'];
}

function describeProductChange(array $before, array $after): string
{
    $changes = [];
    if ($before['sku'] !== $after['sku']) {
        $changes[] = "SKU {$before['sku']} -> {$after['sku']}";
    }
    if ($before['name'] !== $after['name']) {
        $changes[] = "Nama \"{$before['name']}\" -> \"{$after['name']}\"";
    }
    if ($before['category'] !== $after['category']) {
        $changes[] = "Kategori {$before['category']} -> {$after['category']}";
    }
    if ($before['unit'] !== $after['unit']) {
        $changes[] = "Satuan {$before['unit']} -> {$after['unit']}";
    }
    if ((int)$before['buyPrice'] !== (int)$after['buyPrice']) {
        $changes[] = 'Harga beli ' . formatRupiah((int)$before['buyPrice']) . ' -> ' . formatRupiah((int)$after['buyPrice']);
    }
    if ((int)$before['sellPrice'] !== (int)$after['sellPrice']) {
        $changes[] = 'Harga jual ' . formatRupiah((int)$before['sellPrice']) . ' -> ' . formatRupiah((int)$after['sellPrice']);
    }
    if ((int)$before['stock'] !== (int)$after['stock']) {
        $changes[] = "Stok {$before['stock']} -> {$after['stock']} {$after['unit']}";
    }
    if ((int)$before['minStock'] !== (int)$after['minStock']) {
        $changes[] = "Batas min. {$before['minStock']} -> {$after['minStock']}";
    }
    return count($changes) > 0 ? implode(' · ', $changes) : "Perbarui data barang ({$after['sku']})";
}
