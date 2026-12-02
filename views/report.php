<?php
declare(strict_types=1);
/** @var array $report */
/** @var string $selectedDate */

$todayKey = getLocalDateKey();
$yesterdayKey = (new DateTimeImmutable('now'))->modify('-1 day')->format('Y-m-d');
$profitMarginPercent = $report['totalRevenue'] > 0
    ? (int)round(($report['totalProfit'] / $report['totalRevenue']) * 100)
    : 0;
$maxHourly = 1;
foreach ($report['hourlySales'] as $h) {
    $maxHourly = max($maxHourly, (int)$h['revenue']);
}
$maxWeekly = 1;
foreach ($report['weeklyTrend'] as $w) {
    $maxWeekly = max($maxWeekly, (int)$w['revenue']);
}
?>
<div class="space-y-4 sm:space-y-5">
  <!-- Kontrol Tanggal & Ekspor -->
  <div class="flex flex-col gap-2.5 rounded-xl border border-slate-300/80 bg-[#f3f6f5] p-3.5 sm:flex-row sm:items-center sm:justify-between sm:p-4">
    <div class="flex flex-wrap items-center gap-2">
      <div class="flex items-center gap-1 rounded-lg bg-[#dfe8e6] p-1">
        <a href="index.php?tab=laporan&date=<?= e($todayKey) ?>" class="rounded-md px-3 py-1.5 text-xs font-semibold <?= $selectedDate === $todayKey ? 'bg-[#fafcfc] text-slate-900 shadow-xs' : 'text-slate-600 hover:text-slate-900' ?>">
          Hari Ini
        </a>
        <a href="index.php?tab=laporan&date=<?= e($yesterdayKey) ?>" class="rounded-md px-3 py-1.5 text-xs font-semibold <?= $selectedDate === $yesterdayKey ? 'bg-[#fafcfc] text-slate-900 shadow-xs' : 'text-slate-600 hover:text-slate-900' ?>">
          Kemarin
        </a>
      </div>
      <form method="get" action="index.php" class="flex items-center gap-2">
        <input type="hidden" name="tab" value="laporan" />
        <input type="date" name="date" value="<?= e($selectedDate) ?>" onchange="this.form.submit()" class="rounded-lg border border-slate-300 bg-[#fafcfc] px-3 py-1.5 font-mono text-xs text-slate-900 focus:border-emerald-600 focus:outline-none" />
      </form>
    </div>

    <div class="flex items-center gap-2">
      <?php if ((int)$report['transactionCount'] > 0): ?>
        <a href="api.php?route=reports%2Fexport-csv&date=<?= e($report['date']) ?>" class="inline-flex items-center gap-1.5 rounded-lg bg-emerald-600 px-3.5 py-2 text-xs font-semibold text-white hover:bg-emerald-700">
          Ekspor CSV (Excel)
        </a>
      <?php else: ?>
        <span class="rounded-lg border border-slate-300 bg-[#fafcfc] px-3.5 py-2 text-xs font-semibold text-slate-400">
          Ekspor CSV (Belum ada transaksi)
        </span>
      <?php endif; ?>
    </div>
  </div>

  <!-- 4 KPI Utama -->
  <div class="grid grid-cols-2 gap-2.5 sm:gap-4 lg:grid-cols-4">
    <div class="rounded-xl border border-slate-300/80 bg-[#f3f6f5] p-3.5 sm:p-4">
      <div class="text-xs font-medium text-slate-600">Total Omzet Penjualan</div>
      <div class="mt-1 truncate font-mono text-lg font-bold text-slate-900 tabular-nums sm:text-2xl"><?= e(formatRupiah($report['totalRevenue'])) ?></div>
      <div class="mt-0.5 text-[11px] text-slate-500">Uang masuk kotor</div>
    </div>

    <div class="rounded-xl border border-emerald-300/80 bg-[#e6f0ec] p-3.5 sm:p-4">
      <div class="text-xs font-medium text-emerald-900">Perkiraan Laba Kotor</div>
      <div class="mt-1 truncate font-mono text-lg font-bold text-emerald-800 tabular-nums sm:text-2xl"><?= e(formatRupiah($report['totalProfit'])) ?></div>
      <div class="mt-0.5 text-[11px] text-emerald-800/80">Margin rata-rata <?= $profitMarginPercent ?>%</div>
    </div>

    <div class="rounded-xl border border-slate-300/80 bg-[#f3f6f5] p-3.5 sm:p-4">
      <div class="text-xs font-medium text-slate-600">Jumlah Transaksi</div>
      <div class="mt-1 font-mono text-lg font-bold text-slate-900 tabular-nums sm:text-2xl"><?= (int)$report['transactionCount'] ?></div>
      <div class="mt-0.5 truncate text-[11px] text-slate-500">Rata-rata <?= e(formatRupiah($report['averageBasket'])) ?> / struk</div>
    </div>

    <div class="rounded-xl border border-slate-300/80 bg-[#f3f6f5] p-3.5 sm:p-4">
      <div class="text-xs font-medium text-slate-600">Total Barang Terjual</div>
      <div class="mt-1 font-mono text-lg font-bold text-slate-900 tabular-nums sm:text-2xl"><?= (int)$report['totalItemsSold'] ?></div>
      <div class="mt-0.5 text-[11px] text-slate-500"><?= (int)$report['voidedCount'] ?> transaksi void</div>
    </div>
  </div>

  <!-- Grafik 7 Hari & Metode Pembayaran -->
  <div class="grid grid-cols-1 gap-4 lg:grid-cols-3">
    <div class="rounded-xl border border-slate-300/80 bg-[#f3f6f5] p-4 lg:col-span-2">
      <h3 class="mb-3 text-sm font-bold text-slate-900">Tren Penjualan 7 Hari Terakhir</h3>
      <div class="grid grid-cols-7 items-end gap-2 pt-4" style="height: 180px;">
        <?php foreach ($report['weeklyTrend'] as $pt):
            $pct = $maxWeekly > 0 ? max(4, (int)round(((int)$pt['revenue'] / $maxWeekly) * 100)) : 4;
            $isSelected = $pt['date'] === $report['date'];
        ?>
          <div class="flex h-full flex-col items-center justify-end gap-1">
            <div class="font-mono text-[10px] text-slate-600 tabular-nums"><?= e(formatCompactRupiah((int)$pt['revenue'])) ?></div>
            <div class="w-full max-w-[36px] rounded-t-md <?= $isSelected ? 'bg-emerald-600' : 'bg-emerald-400/75' ?>" style="height: <?= $pct ?>%;"></div>
            <div class="text-[10px] font-medium <?= $isSelected ? 'font-bold text-emerald-800' : 'text-slate-600' ?>"><?= e($pt['label']) ?></div>
          </div>
        <?php endforeach; ?>
      </div>
    </div>

    <div class="rounded-xl border border-slate-300/80 bg-[#f3f6f5] p-4">
      <h3 class="mb-3 text-sm font-bold text-slate-900">Metode Pembayaran</h3>
      <div class="space-y-2.5">
        <?php foreach (PAYMENT_METHODS as $pm):
            $info = $report['paymentBreakdown'][$pm] ?? ['count' => 0, 'total' => 0];
            $share = $report['totalRevenue'] > 0 ? (int)round(((int)$info['total'] / (int)$report['totalRevenue']) * 100) : 0;
        ?>
          <div class="rounded-lg border border-slate-200 bg-[#fafcfc] p-3">
            <div class="flex items-center justify-between text-xs">
              <span class="font-semibold text-slate-800"><?= e($pm) ?> (<?= (int)$info['count'] ?>x)</span>
              <span class="font-mono font-bold text-slate-900 tabular-nums"><?= e(formatRupiah((int)$info['total'])) ?></span>
            </div>
            <div class="mt-2 h-1.5 w-full overflow-hidden rounded-full bg-slate-200">
              <div class="h-full bg-emerald-600" style="width: <?= $share ?>%;"></div>
            </div>
          </div>
        <?php endforeach; ?>
      </div>
    </div>
  </div>

  <!-- Penjualan per Jam & Produk Terlaris -->
  <div class="grid grid-cols-1 gap-4 lg:grid-cols-2">
    <div class="rounded-xl border border-slate-300/80 bg-[#f3f6f5] p-4">
      <h3 class="mb-3 text-sm font-bold text-slate-900">Aktivitas Penjualan per Jam</h3>
      <div class="space-y-1.5">
        <?php foreach ($report['hourlySales'] as $h):
            $w = $maxHourly > 0 ? (int)round(((int)$h['revenue'] / $maxHourly) * 100) : 0;
            if ((int)$h['count'] === 0) continue;
        ?>
          <div class="flex items-center gap-2 text-xs">
            <span class="w-12 font-mono text-slate-600 tabular-nums"><?= e($h['hour']) ?></span>
            <div class="h-3 flex-1 overflow-hidden rounded bg-slate-200">
              <div class="h-full bg-emerald-600" style="width: <?= max(4, $w) ?>%;"></div>
            </div>
            <span class="w-24 text-right font-mono font-semibold text-slate-800 tabular-nums"><?= e(formatRupiah((int)$h['revenue'])) ?></span>
          </div>
        <?php endforeach; ?>
        <?php if ((int)$report['transactionCount'] === 0): ?>
          <div class="py-6 text-center text-xs text-slate-500">Belum ada penjualan pada tanggal ini.</div>
        <?php endif; ?>
      </div>
    </div>

    <div class="rounded-xl border border-slate-300/80 bg-[#f3f6f5] p-4">
      <h3 class="mb-3 text-sm font-bold text-slate-900">Produk Terlaris Hari Ini</h3>
      <?php if (empty($report['topProducts'])): ?>
        <div class="py-6 text-center text-xs text-slate-500">Belum ada produk terjual pada tanggal ini.</div>
      <?php else: ?>
        <div class="space-y-2">
          <?php foreach ($report['topProducts'] as $idx => $tp): ?>
            <div class="flex items-center justify-between rounded-lg border border-slate-200 bg-[#fafcfc] px-3 py-2 text-xs">
              <div class="min-w-0">
                <span class="mr-1.5 font-mono font-bold text-emerald-700">#<?= $idx + 1 ?></span>
                <span class="font-semibold text-slate-900"><?= e($tp['name']) ?></span>
                <span class="ml-1 text-slate-500">(<?= (int)$tp['qtySold'] ?> <?= e($tp['unit']) ?>)</span>
              </div>
              <span class="font-mono font-bold text-slate-900 tabular-nums"><?= e(formatRupiah((int)$tp['revenue'])) ?></span>
            </div>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
    </div>
  </div>

  <!-- Daftar Struk Transaksi Tanggal Ini -->
  <div class="overflow-hidden rounded-xl border border-slate-300/80 bg-[#f3f6f5]">
    <div class="border-b border-slate-200 px-4 py-3">
      <h3 class="text-sm font-bold text-slate-900">Riwayat Struk (<?= e($report['date']) ?>)</h3>
    </div>
    <?php if (empty($report['transactions'])): ?>
      <div class="p-8 text-center text-xs text-slate-500">Tidak ada transaksi pada tanggal ini.</div>
    <?php else: ?>
      <div class="overflow-x-auto">
        <table class="w-full border-collapse text-left text-xs">
          <thead class="border-b border-slate-300 bg-[#e6eeec] text-[11px] font-semibold uppercase text-slate-600">
            <tr>
              <th class="px-4 py-2.5">No. Struk</th>
              <th class="px-4 py-2.5">Waktu</th>
              <th class="px-4 py-2.5">Kasir</th>
              <th class="px-4 py-2.5">Metode</th>
              <th class="px-4 py-2.5 text-right">Total</th>
              <th class="px-4 py-2.5 text-right">Laba</th>
              <th class="px-4 py-2.5 text-right">Struk</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-slate-200/80 bg-[#fafcfc]">
            <?php foreach ($report['transactions'] as $idx => $tx): ?>
              <tr class="hover:bg-slate-50">
                <td class="px-4 py-2.5 font-mono font-semibold text-slate-900"><?= e($tx['invoiceNumber']) ?></td>
                <td class="px-4 py-2.5 text-slate-600"><?= e(formatIndonesianDateTime($tx['createdAt'])) ?></td>
                <td class="px-4 py-2.5 text-slate-700"><?= e($tx['cashierName']) ?></td>
                <td class="px-4 py-2.5 text-slate-700"><?= e($tx['paymentMethod']) ?></td>
                <td class="px-4 py-2.5 text-right font-mono font-bold text-slate-900 tabular-nums"><?= e(formatRupiah((int)$tx['total'])) ?></td>
                <td class="px-4 py-2.5 text-right font-mono font-semibold text-emerald-700 tabular-nums"><?= e(formatRupiah((int)$tx['totalProfit'])) ?></td>
                <td class="px-4 py-2.5 text-right">
                  <button type="button" onclick="openReceiptModal(REPORT_TXS[<?= (int)$idx ?>])" class="rounded border border-slate-300 bg-white px-2.5 py-1 text-[11px] font-semibold text-slate-700 hover:bg-slate-100">
                    Lihat Struk
                  </button>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    <?php endif; ?>
  </div>
</div>

<script>
  const REPORT_TXS = <?= json_encode($report['transactions'], JSON_UNESCAPED_UNICODE) ?>;
</script>
