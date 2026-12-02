<?php
declare(strict_types=1);
/** @var array $settings */
?>
<!-- Modal Pratinjau Struk Thermal -->
<div id="receipt-modal" class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-950/60 p-4 backdrop-blur-[1px] print:static print:bg-transparent print:p-0" role="dialog" aria-modal="true">
  <div class="flex max-h-[92vh] w-full max-w-md flex-col overflow-hidden rounded-xl border border-slate-300 bg-[#f3f6f5] shadow-xl print:max-h-none print:max-w-none print:border-none print:shadow-none">
    <div class="no-print flex items-center justify-between border-b border-emerald-950/30 bg-[#11221e] px-5 py-3.5 text-white">
      <div>
        <h2 class="text-base font-semibold text-white">Pratinjau Struk Pembayaran</h2>
        <p class="text-xs text-slate-300">Siap cetak untuk printer thermal 58mm / 80mm</p>
      </div>
      <button type="button" onclick="closeReceiptModal()" class="rounded-lg px-2 py-1 text-sm text-slate-300 hover:bg-white/10 hover:text-white">✕</button>
    </div>

    <div class="overflow-y-auto bg-[#d6e0de] p-5 print:overflow-visible print:bg-white print:p-0">
      <div id="thermal-receipt-print" class="print-only-container mx-auto w-full max-w-[300px] border border-slate-300 bg-white p-4 font-mono text-xs leading-relaxed text-slate-900 shadow-sm"></div>
    </div>

    <div class="no-print flex items-center gap-3 border-t border-slate-300 bg-[#f3f6f5] px-5 py-3.5">
      <button type="button" onclick="closeReceiptModal()" class="flex-1 rounded-lg border border-slate-300 bg-[#fafcfc] px-4 py-2.5 text-sm font-semibold text-slate-700 hover:bg-slate-200/70">
        Tutup
      </button>
      <button type="button" onclick="window.print()" class="flex-1 rounded-lg bg-emerald-600 px-4 py-2.5 text-sm font-semibold text-white hover:bg-emerald-700">
        Cetak Struk
      </button>
    </div>
  </div>
</div>

<!-- Modal Pengaturan Toko & Diskon -->
<div id="settings-modal" class="no-print fixed inset-0 z-50 hidden items-center justify-center bg-slate-950/60 p-4 backdrop-blur-[1px]" role="dialog" aria-modal="true">
  <div class="flex max-h-[92vh] w-full max-w-lg flex-col overflow-hidden rounded-xl border border-slate-300 bg-[#f3f6f5] shadow-xl">
    <div class="flex items-center justify-between border-b border-emerald-950/30 bg-[#11221e] px-5 py-4 text-white">
      <h2 class="text-base font-semibold text-white">Pengaturan Toko, Struk &amp; Diskon</h2>
      <button type="button" onclick="closeSettingsModal()" class="rounded-lg px-2 py-1 text-sm text-slate-300 hover:bg-white/10 hover:text-white">✕</button>
    </div>

    <form id="settings-form" class="space-y-4 overflow-y-auto p-5">
      <div>
        <label for="setting-store-name" class="mb-1 block text-xs font-medium text-slate-700">Nama Toko</label>
        <input id="setting-store-name" type="text" required value="<?= e($settings['storeName']) ?>" class="w-full rounded-lg border border-slate-300 bg-[#fafcfc] px-3 py-2 text-sm text-slate-900 focus:border-emerald-600 focus:outline-none" />
      </div>
      <div>
        <label for="setting-address" class="mb-1 block text-xs font-medium text-slate-700">Alamat Toko</label>
        <input id="setting-address" type="text" required value="<?= e($settings['address']) ?>" class="w-full rounded-lg border border-slate-300 bg-[#fafcfc] px-3 py-2 text-sm text-slate-900 focus:border-emerald-600 focus:outline-none" />
      </div>
      <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
        <div>
          <label for="setting-phone" class="mb-1 block text-xs font-medium text-slate-700">No. Telepon / WA Toko</label>
          <input id="setting-phone" type="text" value="<?= e($settings['phone'] ?? '') ?>" class="w-full rounded-lg border border-slate-300 bg-[#fafcfc] px-3 py-2 text-sm text-slate-900 focus:border-emerald-600 focus:outline-none" />
        </div>
        <div>
          <label for="setting-cashier-name" class="mb-1 block text-xs font-medium text-slate-700">Nama Kasir Default</label>
          <input id="setting-cashier-name" type="text" value="<?= e($settings['cashierName'] ?? '') ?>" class="w-full rounded-lg border border-slate-300 bg-[#fafcfc] px-3 py-2 text-sm text-slate-900 focus:border-emerald-600 focus:outline-none" />
        </div>
      </div>
      <div>
        <label for="setting-footer" class="mb-1 block text-xs font-medium text-slate-700">Pesan Bawah Struk</label>
        <input id="setting-footer" type="text" required value="<?= e($settings['receiptFooter']) ?>" class="w-full rounded-lg border border-slate-300 bg-[#fafcfc] px-3 py-2 text-sm text-slate-900 focus:border-emerald-600 focus:outline-none" />
      </div>

      <div class="rounded-xl border border-emerald-300/80 bg-emerald-100/50 p-3.5">
        <div class="flex items-start justify-between gap-2">
          <div>
            <h3 class="text-xs font-bold text-slate-900">Diskon Otomatis Per Pembelian</h3>
            <p class="mt-0.5 text-[11px] text-slate-700">Contoh: Belanja minimal Rp 100.000 otomatis mendapat diskon 2%.</p>
          </div>
          <label class="inline-flex shrink-0 cursor-pointer items-center gap-1.5 text-xs font-semibold text-slate-800">
            <input id="setting-promo-enabled" type="checkbox" <?= !empty($settings['purchaseDiscount']['enabled']) ? 'checked' : '' ?> class="h-4 w-4 rounded border-slate-300 text-emerald-600" />
            <span>Aktif</span>
          </label>
        </div>

        <div id="setting-tiers-wrapper" class="mt-3 space-y-2"></div>
        <button type="button" onclick="addPromoTierRow()" class="mt-2 inline-flex items-center gap-1 rounded-lg border border-emerald-300 bg-[#fafcfc] px-2.5 py-1.5 text-xs font-semibold text-emerald-800 hover:bg-emerald-50">
          + Tambah Tingkat Belanja
        </button>
      </div>

      <div id="settings-error-box" class="hidden rounded-lg border border-red-200 bg-red-50 px-3 py-2 text-xs text-red-700"></div>

      <div class="flex items-center justify-end gap-2.5 pt-2">
        <button type="button" onclick="closeSettingsModal()" class="rounded-lg border border-slate-300 bg-[#fafcfc] px-4 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-200/70">Batal</button>
        <button type="submit" id="settings-save-btn" class="rounded-lg bg-emerald-600 px-4 py-2 text-sm font-semibold text-white hover:bg-emerald-700">Simpan Pengaturan</button>
      </div>
    </form>
  </div>
</div>

<script>
  function openReceiptModal(tx) {
    const modal = document.getElementById('receipt-modal');
    const container = document.getElementById('thermal-receipt-print');
    const settings = window.APP_SETTINGS || {};

    const itemsHtml = (tx.items || []).map((item) => {
      const discLine = item.discount && item.discount > 0
        ? `<div class="flex justify-between text-[10px] text-red-700 tabular-nums"><span>Potongan item</span><span>-${formatRupiah(item.discount)}</span></div>`
        : '';
      return `
        <div>
          <div class="font-medium text-slate-900">${escapeHtml(item.name)}</div>
          <div class="flex justify-between text-[11px] text-slate-700 tabular-nums">
            <span>${item.qty} ${escapeHtml(item.unit)} x ${Number(item.sellPrice).toLocaleString('id-ID')}</span>
            <span class="font-semibold text-slate-900">${Number(item.subtotal).toLocaleString('id-ID')}</span>
          </div>
          ${discLine}
        </div>
      `;
    }).join('');

    const voidBanner = tx.status === 'void'
      ? '<div class="mt-2 border border-red-400 bg-red-50 px-2 py-1 text-[11px] font-bold text-red-700">TRANSAKSI DIBATALKAN (VOID)</div>'
      : '';

    const itemDiscRow = tx.itemDiscountTotal && tx.itemDiscountTotal > 0
      ? `<div class="flex justify-between text-slate-600"><span>(Termasuk diskon item)</span><span>-${formatRupiah(tx.itemDiscountTotal)}</span></div>`
      : '';

    const cartDiscRow = tx.discount > 0
      ? `<div class="flex justify-between"><span class="text-slate-600">Diskon Total</span><span>-${formatRupiah(tx.discount)}</span></div>`
      : '';

    container.innerHTML = `
      <div class="text-center">
        <div class="text-sm font-bold tracking-tight text-slate-950">${escapeHtml(settings.storeName || 'Kasir Ilham')}</div>
        <div class="mt-0.5 text-[11px] text-slate-600">${escapeHtml(settings.address || '')}</div>
        ${settings.phone ? `<div class="text-[11px] text-slate-600">Telp: ${escapeHtml(settings.phone)}</div>` : ''}
        ${voidBanner}
      </div>
      <div class="my-3 border-t border-dashed border-slate-400"></div>
      <div class="space-y-0.5 text-[11px]">
        <div class="flex justify-between gap-2"><span class="text-slate-600">No. Struk</span><span class="font-semibold tabular-nums">${escapeHtml(tx.invoiceNumber)}</span></div>
        <div class="flex justify-between gap-2"><span class="text-slate-600">Tanggal</span><span class="tabular-nums">${escapeHtml(formatIndoDateTime(tx.createdAt))}</span></div>
        <div class="flex justify-between gap-2"><span class="text-slate-600">Kasir</span><span>${escapeHtml(tx.cashierName)}</span></div>
      </div>
      <div class="my-3 border-t border-dashed border-slate-400"></div>
      <div class="space-y-2">${itemsHtml}</div>
      <div class="my-3 border-t border-dashed border-slate-400"></div>
      <div class="space-y-1 text-[11px] tabular-nums">
        <div class="flex justify-between"><span class="text-slate-600">Subtotal</span><span>${formatRupiah(tx.subtotal)}</span></div>
        ${itemDiscRow}
        ${cartDiscRow}
        <div class="flex justify-between border-t border-slate-200 pt-1 text-xs font-bold text-slate-950">
          <span>TOTAL</span><span>${formatRupiah(tx.total)}</span>
        </div>
        <div class="flex justify-between pt-0.5">
          <span class="text-slate-600">Bayar (${escapeHtml(tx.paymentMethod)})</span><span>${formatRupiah(tx.cashPaid)}</span>
        </div>
        <div class="flex justify-between font-semibold">
          <span class="text-slate-600">Kembalian</span><span>${formatRupiah(tx.changeAmount)}</span>
        </div>
      </div>
      <div class="my-3 border-t border-dashed border-slate-400"></div>
      <div class="text-center text-[11px] text-slate-600">${escapeHtml(settings.receiptFooter || '')}</div>
    `;

    modal.classList.remove('hidden');
    modal.classList.add('flex');
  }

  function closeReceiptModal() {
    const modal = document.getElementById('receipt-modal');
    modal.classList.add('hidden');
    modal.classList.remove('flex');
  }

  let promoTiersState = [];

  function renderPromoTierRows() {
    const wrap = document.getElementById('setting-tiers-wrapper');
    const enabled = document.getElementById('setting-promo-enabled').checked;
    wrap.style.display = enabled ? 'block' : 'none';
    wrap.innerHTML = promoTiersState.map((tier, idx) => `
      <div class="grid grid-cols-[minmax(0,1fr)_96px_auto] items-end gap-2 rounded-lg border border-emerald-200 bg-[#fafcfc] p-2.5">
        <div>
          <label class="mb-1 block text-[11px] font-medium text-slate-600">Minimal Belanja (Rp)</label>
          <input type="number" min="1000" step="1" ${enabled ? 'required' : 'disabled'} value="${tier.minPurchase}" oninput="promoTiersState[${idx}].minPurchase = Number(this.value || 0)" class="w-full rounded-md border border-slate-300 bg-white px-2.5 py-1.5 font-mono text-xs text-slate-900 tabular-nums" />
        </div>
        <div>
          <label class="mb-1 block text-[11px] font-medium text-slate-600">Diskon (%)</label>
          <input type="number" min="0.1" max="100" step="any" ${enabled ? 'required' : 'disabled'} value="${tier.discountPct}" oninput="promoTiersState[${idx}].discountPct = Number(this.value || 0)" class="w-full rounded-md border border-slate-300 bg-white px-2.5 py-1.5 text-right font-mono text-xs text-slate-900 tabular-nums" />
        </div>
        <button type="button" ${promoTiersState.length <= 1 ? 'disabled' : ''} onclick="removePromoTierRow(${idx})" class="flex h-8 w-8 items-center justify-center rounded-md border border-slate-200 text-xs text-slate-500 hover:bg-red-50 hover:text-red-600 disabled:opacity-40">✕</button>
      </div>
    `).join('');
  }

  function addPromoTierRow() {
    const maxMin = promoTiersState.reduce((m, t) => Math.max(m, Number(t.minPurchase) || 0), 0);
    const maxPct = promoTiersState.reduce((m, t) => Math.max(m, Number(t.discountPct) || 0), 0);
    promoTiersState.push({
      id: 'tier-' + Date.now(),
      minPurchase: maxMin > 0 ? maxMin + 100000 : 100000,
      discountPct: Math.min(100, maxPct > 0 ? maxPct + 2 : 2),
    });
    renderPromoTierRows();
  }

  function removePromoTierRow(idx) {
    if (promoTiersState.length <= 1) return;
    promoTiersState.splice(idx, 1);
    renderPromoTierRows();
  }

  function openSettingsModal() {
    const pd = (window.APP_SETTINGS && window.APP_SETTINGS.purchaseDiscount) || { enabled: true, tiers: [{ id: 'tier-100k', minPurchase: 100000, discountPct: 2 }] };
    document.getElementById('setting-promo-enabled').checked = Boolean(pd.enabled);
    promoTiersState = JSON.parse(JSON.stringify(pd.tiers && pd.tiers.length ? pd.tiers : [{ id: 'tier-100k', minPurchase: 100000, discountPct: 2 }]));
    const errBox = document.getElementById('settings-error-box');
    if (errBox) {
      errBox.textContent = '';
      errBox.classList.add('hidden');
    }
    renderPromoTierRows();
    const modal = document.getElementById('settings-modal');
    modal.classList.remove('hidden');
    modal.classList.add('flex');
  }

  function closeSettingsModal() {
    const modal = document.getElementById('settings-modal');
    modal.classList.add('hidden');
    modal.classList.remove('flex');
  }

  document.getElementById('setting-promo-enabled')?.addEventListener('change', renderPromoTierRows);
  document.getElementById('settings-form')?.addEventListener('submit', async (e) => {
    e.preventDefault();
    const btn = document.getElementById('settings-save-btn');
    const errBox = document.getElementById('settings-error-box');
    errBox.classList.add('hidden');
    btn.disabled = true;
    try {
      const updated = await apiRequest('store-settings', {
        method: 'PUT',
        body: JSON.stringify({
          storeName: document.getElementById('setting-store-name').value.trim(),
          address: document.getElementById('setting-address').value.trim(),
          phone: document.getElementById('setting-phone').value.trim(),
          cashierName: document.getElementById('setting-cashier-name').value.trim(),
          receiptFooter: document.getElementById('setting-footer').value.trim(),
          purchaseDiscount: {
            enabled: document.getElementById('setting-promo-enabled').checked,
            tiers: promoTiersState,
          },
        }),
      });
      window.APP_SETTINGS = updated;
      closeSettingsModal();
      window.location.reload();
    } catch (err) {
      errBox.textContent = err.message;
      errBox.classList.remove('hidden');
    } finally {
      btn.disabled = false;
    }
  });
</script>
