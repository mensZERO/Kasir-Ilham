<?php
declare(strict_types=1);
/** @var array $logs */

$transactionsServed = 0;
$inventoryChanges = 0;
$actors = [];
foreach ($logs as $log) {
    $u = mb_strtolower((string)($log['actorUsername'] ?? ''));
    if ($u !== '' && !isset($actors[$u])) {
        $actors[$u] = [
            'username' => $log['actorUsername'],
            'name' => $log['actorName'],
            'role' => $log['actorRole'],
        ];
    }
    if (($log['action'] ?? '') === 'transaction_checkout') {
        $transactionsServed++;
    }
    if (in_array($log['action'] ?? '', ['product_create', 'product_update', 'product_restock', 'product_delete'], true)) {
        $inventoryChanges++;
    }
}
?>
<div class="space-y-4">
  <div class="flex flex-wrap items-center justify-between gap-2.5 rounded-xl border border-emerald-300/80 bg-emerald-100/70 px-4 py-3 text-xs text-emerald-950">
    <span><strong>Audit Khusus Admin:</strong> Tambah/edit/hapus barang, transaksi kasir, void, dan login tercatat otomatis.</span>
    <a href="index.php?tab=aktivitas" class="rounded-lg border border-emerald-300 bg-[#fafcfc] px-3 py-1.5 text-xs font-semibold text-emerald-800 hover:bg-emerald-50">
      Muat Ulang
    </a>
  </div>

  <div class="grid grid-cols-2 gap-2.5 sm:grid-cols-4 sm:gap-3">
    <div class="rounded-xl border border-slate-300/80 bg-[#f3f6f5] p-3.5">
      <div class="text-xs font-medium text-slate-600">Total Aktivitas</div>
      <div class="mt-1 font-mono text-xl font-bold text-slate-900 tabular-nums"><?= count($logs) ?></div>
    </div>
    <div class="rounded-xl border border-slate-300/80 bg-[#f3f6f5] p-3.5">
      <div class="text-xs font-medium text-slate-600">Transaksi Dilayani</div>
      <div class="mt-1 font-mono text-xl font-bold text-emerald-700 tabular-nums"><?= $transactionsServed ?></div>
    </div>
    <div class="rounded-xl border border-slate-300/80 bg-[#f3f6f5] p-3.5">
      <div class="text-xs font-medium text-slate-600">Perubahan Barang</div>
      <div class="mt-1 font-mono text-xl font-bold text-sky-700 tabular-nums"><?= $inventoryChanges ?></div>
    </div>
    <div class="rounded-xl border border-slate-300/80 bg-[#f3f6f5] p-3.5">
      <div class="text-xs font-medium text-slate-600">Akun Terlibat</div>
      <div class="mt-1 font-mono text-xl font-bold text-slate-900 tabular-nums"><?= count($actors) ?></div>
    </div>
  </div>

  <!-- Filter -->
  <div class="flex flex-col gap-2.5 rounded-xl border border-slate-300/80 bg-[#f3f6f5] p-3.5 lg:flex-row lg:items-center lg:justify-between">
    <div class="flex flex-wrap gap-1.5">
      <?php foreach (['semua' => 'Semua', 'transaksi' => 'Kasir & Void', 'inventaris' => 'Barang & Stok', 'akun' => 'Akun & Toko', 'akses' => 'Login'] as $catId => $catLabel): ?>
        <button type="button" data-cat="<?= e($catId) ?>" onclick="setLogCategory('<?= e($catId) ?>')" class="log-cat-btn rounded-lg px-3 py-1.5 text-xs font-semibold <?= $catId === 'semua' ? 'bg-emerald-600 text-white' : 'border border-slate-300 bg-[#e6eeec] text-slate-700' ?>">
          <?= e($catLabel) ?>
        </button>
      <?php endforeach; ?>
    </div>
    <input id="log-search-input" type="text" oninput="renderActivityLogs()" placeholder="Cari akun, barang, atau no. struk..." class="rounded-lg border border-slate-300 bg-[#fafcfc] px-3 py-2 text-xs text-slate-900 focus:border-emerald-600 focus:outline-none sm:w-64" />
  </div>

  <!-- Tabel Log -->
  <div class="overflow-hidden rounded-xl border border-slate-300/80 bg-[#f3f6f5]">
    <div class="overflow-x-auto">
      <table class="w-full border-collapse text-left text-xs">
        <thead class="border-b border-slate-300 bg-[#e6eeec] text-[11px] font-semibold uppercase text-slate-600">
          <tr>
            <th class="px-4 py-3">Waktu</th>
            <th class="px-4 py-3">Pelaku</th>
            <th class="px-4 py-3">Aktivitas</th>
            <th class="px-4 py-3">Target</th>
            <th class="px-4 py-3">Rincian</th>
          </tr>
        </thead>
        <tbody id="log-table-body" class="divide-y divide-slate-200/80 bg-[#fafcfc]"></tbody>
      </table>
    </div>
  </div>
</div>

<script>
  const ACTIVITY_LOGS = <?= json_encode(array_map(function (array $entry): array {
      $meta = getActivityMeta((string)($entry['action'] ?? ''));
      $entry['metaLabel'] = $meta['label'];
      $entry['metaCategory'] = $meta['category'];
      $entry['metaTone'] = $meta['tone'];
      return $entry;
  }, $logs), JSON_UNESCAPED_UNICODE) ?>;

  let logCategory = 'semua';

  const TONE_CLASSES = {
    emerald: 'bg-emerald-50 text-emerald-700 border-emerald-200',
    sky: 'bg-sky-50 text-sky-700 border-sky-200',
    amber: 'bg-amber-50 text-amber-800 border-amber-200',
    red: 'bg-red-50 text-red-700 border-red-200',
    slate: 'bg-slate-100 text-slate-700 border-slate-200',
  };

  function setLogCategory(cat) {
    logCategory = cat;
    document.querySelectorAll('.log-cat-btn').forEach((b) => {
      b.className = b.dataset.cat === cat
        ? 'log-cat-btn rounded-lg bg-emerald-600 px-3 py-1.5 text-xs font-semibold text-white'
        : 'log-cat-btn rounded-lg border border-slate-300 bg-[#e6eeec] px-3 py-1.5 text-xs font-semibold text-slate-700';
    });
    renderActivityLogs();
  }

  function renderActivityLogs() {
    const q = document.getElementById('log-search-input').value.trim().toLowerCase();
    const list = ACTIVITY_LOGS.filter((log) => {
      if (logCategory !== 'semua' && log.metaCategory !== logCategory) return false;
      if (!q) return true;
      return (
        (log.actorName || '').toLowerCase().includes(q) ||
        (log.actorUsername || '').toLowerCase().includes(q) ||
        (log.targetName || '').toLowerCase().includes(q) ||
        (log.detail || '').toLowerCase().includes(q) ||
        (log.metaLabel || '').toLowerCase().includes(q)
      );
    });

    const tbody = document.getElementById('log-table-body');
    if (list.length === 0) {
      tbody.innerHTML = '<tr><td colspan="5" class="px-4 py-8 text-center text-xs text-slate-500">Belum ada catatan aktivitas yang cocok.</td></tr>';
      return;
    }

    tbody.innerHTML = list.map((log) => {
      const badgeCls = TONE_CLASSES[log.metaTone] || TONE_CLASSES.slate;
      return `
        <tr class="hover:bg-slate-50">
          <td class="px-4 py-2.5 whitespace-nowrap font-mono text-[11px] text-slate-600">${escapeHtml(formatIndoDateTime(log.createdAt))}</td>
          <td class="px-4 py-2.5">
            <div class="font-semibold text-slate-900">${escapeHtml(log.actorName)}</div>
            <div class="text-[11px] text-slate-500">@${escapeHtml(log.actorUsername)}</div>
          </td>
          <td class="px-4 py-2.5">
            <span class="inline-block rounded border px-2 py-0.5 text-[11px] font-semibold ${badgeCls}">${escapeHtml(log.metaLabel)}</span>
          </td>
          <td class="px-4 py-2.5 font-medium text-slate-800">${escapeHtml(log.targetName)}</td>
          <td class="px-4 py-2.5 text-slate-600">${escapeHtml(log.detail)}</td>
        </tr>
      `;
    }).join('');
  }

  renderActivityLogs();
</script>
