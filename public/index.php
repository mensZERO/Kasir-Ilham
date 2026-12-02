<?php
declare(strict_types=1);

require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../src/store.php';

ensurePhpSessionStarted();
$csrfToken = getCsrfToken();
$bootError = null;
$authStatus = ['needsSetup' => false, 'envPasscodeActive' => false];
$currentUser = $_SESSION['user'] ?? null;
$settings = [
    'storeName' => 'Kasir Ilham',
    'address' => '',
    'phone' => '',
    'cashierName' => '',
    'receiptFooter' => '',
    'purchaseDiscount' => defaultPurchaseDiscountConfig(),
];
$products = [];
$lowStockAlerts = [];
$myTransactions = [];
$report = null;
$logs = [];

$validTabs = ['kasir', 'inventaris', 'laporan', 'aktivitas'];
$requestedTab = isset($_GET['tab']) ? (string)$_GET['tab'] : 'kasir';
$activeTab = in_array($requestedTab, $validTabs, true) ? $requestedTab : 'kasir';
$selectedDate = isset($_GET['date']) && preg_match('/^\d{4}-\d{2}-\d{2}$/', (string)$_GET['date'])
    ? (string)$_GET['date']
    : getLocalDateKey();

try {
    $authStatus = getAuthStatus();
    if (is_array($currentUser) && !isUserSessionValid($currentUser)) {
        unset($_SESSION['user']);
        $currentUser = null;
    }
    $settings = getStoreSettings();
    if ($currentUser) {
        $products = listProducts();
        $lowStockAlerts = getLowStockAlertProducts($products, DEFAULT_LOW_STOCK_THRESHOLD);
        if ($activeTab === 'kasir') {
            $myTransactions = listMyTodayTransactions($currentUser);
        } elseif ($activeTab === 'laporan') {
            $report = getDailyReport($selectedDate);
        } elseif ($activeTab === 'aktivitas') {
            $logs = listActivityLogs(300);
        }
    }
} catch (Throwable $e) {
    $bootError = $e->getMessage();
}

$pageTitles = [
    'kasir' => ['Kasir Penjualan', 'Pilih barang belanjaan, hitung kembalian, dan cetak struk langsung.'],
    'inventaris' => ['Inventaris Toko', 'Pantau sisa stok barang, tambah produk baru, dan catat restok masuk.'],
    'laporan' => ['Laporan Penjualan Harian', 'Ringkasan omzet, perkiraan laba kotor, dan riwayat struk harian.'],
    'aktivitas' => ['Log Aktivitas Akun', 'Pantau akun yang menambah/mengedit barang, melayani pembeli, void, dan aktivitas lainnya.'],
];
?>
<!doctype html>
<html lang="id">
  <head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Kasir Ilham — Sistem POS, Inventaris &amp; Laporan Harian (PHP)</title>
    <link rel="preconnect" href="https://fonts.googleapis.com" />
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
    <link
      href="https://fonts.googleapis.com/css2?family=JetBrains+Mono:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap"
      rel="stylesheet"
    />
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
      tailwind.config = {
        theme: {
          extend: {
            fontFamily: {
              sans: ['"Plus Jakarta Sans"', '-apple-system', 'BlinkMacSystemFont', 'sans-serif'],
              mono: ['"JetBrains Mono"', 'ui-monospace', 'SFMono-Regular', 'monospace'],
            },
          },
        },
      };
    </script>
    <style>
      html { font-family: "Plus Jakarta Sans", -apple-system, BlinkMacSystemFont, sans-serif; }
      .tabular-nums { font-variant-numeric: tabular-nums; }
      @media print {
        @page { size: 80mm auto; margin: 4mm; }
        body { background: #ffffff !important; color: #000000 !important; }
        .no-print { display: none !important; }
        .print-only-container {
          position: static !important;
          display: block !important;
          width: 100% !important;
          max-width: 72mm !important;
          margin: 0 auto !important;
          padding: 0 !important;
          box-shadow: none !important;
          border: none !important;
          background: #ffffff !important;
        }
      }
    </style>
  </head>
  <body class="bg-[#dce5e2] text-slate-900 antialiased selection:bg-emerald-200 selection:text-emerald-950">
    <script>
      window.APP_CSRF = <?= json_encode($csrfToken) ?>;
      window.APP_SETTINGS = <?= json_encode($settings, JSON_UNESCAPED_UNICODE) ?>;

      async function apiRequest(route, options = {}) {
        const headers = new Headers(options.headers || {});
        headers.set('X-CSRF-Token', window.APP_CSRF);
        if (options.body && !headers.has('Content-Type')) {
          headers.set('Content-Type', 'application/json');
        }
        const res = await fetch('api.php?route=' + encodeURIComponent(route) + (options.query || ''), {
          method: options.method || 'GET',
          headers,
          body: options.body,
        });
        const data = await res.json().catch(() => ({}));
        if (res.status === 401 && !options.ignoreUnauthorized) {
          window.location.href = 'index.php';
          return null;
        }
        if (!res.ok) {
          throw new Error(data.message || 'Permintaan ke server gagal.');
        }
        return data;
      }

      function formatRupiah(amount) {
        const safe = Number.isFinite(Number(amount)) ? Math.round(Number(amount)) : 0;
        const prefix = safe < 0 ? '-Rp ' : 'Rp ';
        return prefix + Math.abs(safe).toLocaleString('id-ID');
      }

      function formatIndoDateTime(iso) {
        const d = new Date(iso);
        if (Number.isNaN(d.getTime())) return iso || '-';
        return d.toLocaleString('id-ID', {
          day: '2-digit',
          month: 'short',
          year: 'numeric',
          hour: '2-digit',
          minute: '2-digit',
        });
      }

      function escapeHtml(str) {
        return String(str ?? '')
          .replace(/&/g, '&amp;')
          .replace(/</g, '&lt;')
          .replace(/>/g, '&gt;')
          .replace(/"/g, '&quot;')
          .replace(/'/g, '&#39;');
      }
    </script>

    <?php if ($bootError !== null): ?>
      <div class="flex min-h-screen items-center justify-center px-4 py-10">
        <div class="w-full max-w-lg rounded-xl border border-red-300 bg-[#f3f6f5] p-6 shadow-sm">
          <h1 class="text-base font-bold text-slate-900">Gagal Terhubung ke Database</h1>
          <p class="mt-2 rounded-lg border border-red-200 bg-red-50 px-3 py-2 text-xs text-red-700"><?= e($bootError) ?></p>
          <p class="mt-3 text-xs leading-relaxed text-slate-600">
            Pastikan layanan <strong>MySQL</strong> di XAMPP sudah menyala dan file <code>database/mysql_schema.sql</code> sudah di-import ke phpMyAdmin (atau periksa konfigurasi <code>.env</code> Anda).
          </p>
          <a href="index.php" class="mt-4 inline-block rounded-lg bg-emerald-600 px-4 py-2 text-xs font-semibold text-white hover:bg-emerald-700">Muat Ulang</a>
        </div>
      </div>
    <?php elseif (!$currentUser): ?>
      <?php require APP_ROOT . '/views/login.php'; ?>
    <?php else: ?>
      <div class="no-print flex min-h-screen flex-col lg:flex-row">
        <!-- Sidebar Desktop & Navigasi Ringkas HP/Tablet -->
        <aside class="sticky top-0 z-30 w-full border-b border-emerald-950/80 bg-[#11221e] text-slate-100 lg:flex lg:h-screen lg:w-60 lg:shrink-0 lg:flex-col lg:border-r lg:border-b-0">
          <div class="flex items-center justify-between gap-2 border-b border-white/10 px-3.5 py-2.5 lg:px-5 lg:py-4">
            <div class="flex min-w-0 items-center gap-2.5">
              <div class="flex h-7 w-7 shrink-0 items-center justify-center rounded-lg bg-emerald-500 text-slate-950 font-bold text-xs lg:h-8 lg:w-8">
                KI
              </div>
              <span class="truncate text-sm font-bold text-white"><?= e($settings['storeName']) ?></span>
            </div>
            <div class="flex shrink-0 items-center gap-1.5 lg:hidden">
              <span class="hidden text-xs font-medium text-slate-300 sm:inline"><?= e($currentUser['fullName']) ?></span>
              <button type="button" onclick="openSettingsModal()" class="rounded-lg border border-white/15 bg-white/8 px-2 py-1 text-xs font-semibold text-slate-200 hover:bg-white/15">
                Pengaturan
              </button>
              <button type="button" onclick="logoutUser()" class="rounded-lg border border-rose-400/30 bg-rose-500/15 px-2 py-1 text-xs font-semibold text-rose-200 hover:bg-rose-500/25">
                Keluar
              </button>
            </div>
          </div>

          <nav aria-label="Navigasi Utama" class="flex gap-1 overflow-x-auto px-2.5 py-2 lg:flex-col lg:p-3">
            <?php
            $navItems = [
                'kasir' => 'Kasir (POS)',
                'inventaris' => 'Inventaris',
                'laporan' => 'Laporan Harian',
                'aktivitas' => 'Log Aktivitas',
            ];
            foreach ($navItems as $id => $label):
                $active = $activeTab === $id;
            ?>
              <a
                href="index.php?tab=<?= e($id) ?>"
                class="flex shrink-0 items-center justify-between gap-1.5 rounded-lg px-2.5 py-1.5 text-xs font-medium whitespace-nowrap transition-colors lg:px-3 lg:py-2.5 lg:text-sm <?= $active ? 'bg-emerald-600 font-semibold text-white' : 'text-slate-300 hover:bg-white/10 hover:text-white' ?>"
              >
                <span><?= e($label) ?></span>
                <?php if ($id === 'inventaris' && count($lowStockAlerts) > 0): ?>
                  <span class="ml-1 rounded-md px-1.5 py-0.5 font-mono text-[10px] font-bold tabular-nums <?= $active ? 'bg-red-500 text-white' : 'bg-red-500/25 text-red-200' ?>">
                    <?= count($lowStockAlerts) ?>
                  </span>
                <?php endif; ?>
              </a>
            <?php endforeach; ?>
          </nav>

          <div class="hidden border-t border-white/10 p-4 lg:mt-auto lg:block">
            <div class="min-w-0">
              <div class="text-[11px] font-medium text-emerald-300/80">Admin Pengelola</div>
              <div class="truncate text-sm font-semibold text-white"><?= e($currentUser['fullName']) ?></div>
            </div>
            <div class="mt-3 flex flex-col gap-2">
              <button
                type="button"
                onclick="openSettingsModal()"
                class="inline-flex w-full items-center justify-center rounded-lg border border-white/15 bg-white/8 px-3 py-2 text-xs font-semibold text-slate-100 transition-colors hover:bg-white/15"
              >
                Pengaturan Struk &amp; Diskon
              </button>
              <button
                type="button"
                onclick="logoutUser()"
                class="inline-flex w-full items-center justify-center rounded-lg border border-rose-400/30 bg-rose-500/10 px-3 py-2 text-xs font-semibold text-rose-200 transition-colors hover:bg-rose-500/20"
              >
                Keluar
              </button>
            </div>
          </div>
        </aside>

        <!-- Konten Utama -->
        <main class="min-w-0 flex-1 p-3 sm:p-4 lg:p-6">
          <div class="mx-auto max-w-6xl">
            <header class="mb-3 flex flex-wrap items-center justify-between gap-2 border-b border-slate-300/90 pb-2.5 sm:mb-4 sm:pb-3.5 lg:mb-5 lg:pb-4">
              <div class="min-w-0">
                <h1 class="text-base font-bold tracking-tight text-slate-900 sm:text-xl lg:text-2xl">
                  <?= e($pageTitles[$activeTab][0]) ?>
                </h1>
                <p class="mt-0.5 hidden text-xs text-slate-600 sm:block lg:text-sm">
                  <?= e($pageTitles[$activeTab][1]) ?>
                </p>
              </div>
            </header>

            <?php
            if ($activeTab === 'kasir') {
                require APP_ROOT . '/views/pos.php';
            } elseif ($activeTab === 'inventaris') {
                require APP_ROOT . '/views/inventory.php';
            } elseif ($activeTab === 'laporan') {
                require APP_ROOT . '/views/report.php';
            } elseif ($activeTab === 'aktivitas') {
                require APP_ROOT . '/views/activity.php';
            }
            ?>
          </div>
        </main>
      </div>

      <?php require APP_ROOT . '/views/modals.php'; ?>

      <script>
        async function logoutUser() {
          try {
            await apiRequest('auth/logout', { method: 'POST', ignoreUnauthorized: true });
          } finally {
            window.location.href = 'index.php';
          }
        }
      </script>
    <?php endif; ?>
  </body>
</html>
