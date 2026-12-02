<?php
declare(strict_types=1);
/** @var array $products */
/** @var array $myTransactions */
/** @var array $lowStockAlerts */
/** @var array $settings */
/** @var array $currentUser */
?>
<div class="space-y-4">
  <!-- Sub-tab Kasir & Riwayat Hari Ini -->
  <div class="flex flex-wrap items-center justify-between gap-2">
    <div class="inline-flex rounded-lg bg-[#d2dedb] p-1">
      <button type="button" id="pos-tab-btn-transaksi" onclick="switchPosTab('transaksi')" class="rounded-md bg-[#fafcfc] px-3 py-1.5 text-xs font-semibold text-slate-900 shadow-xs">
        Kasir Penjualan
      </button>
      <button type="button" id="pos-tab-btn-riwayat" onclick="switchPosTab('riwayat')" class="rounded-md px-3 py-1.5 text-xs font-semibold text-slate-600 hover:text-slate-900">
        Riwayat Hari Ini (<span id="my-tx-count"><?= count($myTransactions) ?></span>)
      </button>
    </div>

    <?php if (count($lowStockAlerts) > 0): ?>
      <a href="index.php?tab=inventaris&status=menipis" class="inline-flex items-center gap-1.5 rounded-lg border border-amber-300 bg-amber-50 px-3 py-1.5 text-xs font-semibold text-amber-900 hover:bg-amber-100">
        <span>⚠ <?= count($lowStockAlerts) ?> barang stok menipis/habis</span>
      </a>
    <?php endif; ?>
  </div>

  <!-- Panel Kasir -->
  <div id="pos-panel-transaksi" class="grid grid-cols-1 gap-4 lg:grid-cols-[1fr_390px]">
    <!-- Daftar Barang -->
    <div class="flex flex-col rounded-xl border border-slate-300/80 bg-[#f3f6f5] p-3.5 sm:p-4">
      <form id="pos-search-form" class="mb-3 flex flex-col gap-2 sm:flex-row">
        <div class="relative flex-1">
          <input
            id="pos-search-input"
            type="text"
            placeholder="Cari nama barang atau scan SKU/Barcode (F2)..."
            class="w-full rounded-lg border border-slate-300 bg-[#fafcfc] px-3.5 py-2.5 text-sm text-slate-900 placeholder:text-slate-400 focus:border-emerald-600 focus:outline-none"
          />
        </div>
      </form>

      <div id="pos-category-pills" class="mb-3 flex flex-nowrap gap-1.5 overflow-x-auto pb-1 sm:flex-wrap sm:pb-0">
        <button type="button" data-cat="Semua" onclick="setPosCategory('Semua')" class="pos-cat-btn shrink-0 rounded-lg bg-emerald-600 px-3 py-1.5 text-xs font-semibold text-white">Semua</button>
        <?php foreach (PRODUCT_CATEGORIES as $cat): ?>
          <button type="button" data-cat="<?= e($cat) ?>" onclick="setPosCategory('<?= e($cat) ?>')" class="pos-cat-btn shrink-0 rounded-lg border border-slate-300 bg-[#e6eeec] px-3 py-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-200">
            <?= e($cat) ?>
          </button>
        <?php endforeach; ?>
      </div>

      <div id="pos-product-grid" class="grid grid-cols-2 gap-2.5 sm:grid-cols-3"></div>
    </div>

    <!-- Keranjang & Pembayaran -->
    <div class="flex flex-col rounded-xl border border-slate-300/80 bg-[#f3f6f5] p-3.5 sm:p-4">
      <div class="mb-3 flex items-center justify-between border-b border-slate-200 pb-2.5">
        <div>
          <h2 class="text-sm font-bold text-slate-900">Keranjang Belanja</h2>
          <p class="text-[11px] text-slate-500">Kasir: <?= e($currentUser['fullName']) ?></p>
        </div>
        <button type="button" onclick="clearCart()" class="rounded-lg border border-slate-300 bg-[#fafcfc] px-2.5 py-1 text-xs font-medium text-slate-600 hover:bg-red-50 hover:text-red-700">
          Kosongkan
        </button>
      </div>

      <div id="pos-cart-items" class="max-h-72 space-y-2 overflow-y-auto pr-1"></div>

      <!-- Diskon -->
      <div class="mt-3 rounded-lg border border-slate-300/80 bg-[#e8efed] p-3">
        <div class="mb-2 flex items-center justify-between gap-2">
          <span class="text-xs font-semibold text-slate-800">Diskon</span>
          <div class="flex gap-1 rounded-md bg-[#d2dedb] p-0.5 text-[11px] font-semibold">
            <button type="button" id="disc-scope-auto" onclick="setDiscountScope('auto')" class="rounded px-2 py-0.5 bg-white text-slate-900 shadow-xs">Otomatis</button>
            <button type="button" id="disc-scope-total" onclick="setDiscountScope('total')" class="rounded px-2 py-0.5 text-slate-600">Total</button>
            <button type="button" id="disc-scope-item" onclick="setDiscountScope('item')" class="rounded px-2 py-0.5 text-slate-600">Per Item</button>
          </div>
        </div>

        <div id="disc-auto-info" class="text-[11px] text-emerald-900"></div>

        <div id="disc-manual-box" class="hidden items-center gap-2">
          <select id="cart-disc-mode" onchange="onCartDiscModeChange()" class="rounded-md border border-slate-300 bg-white px-2 py-1 text-xs font-semibold">
            <option value="rp">Rp</option>
            <option value="pct">%</option>
          </select>
          <input id="cart-disc-input" type="number" min="0" step="100" value="0" oninput="renderCartTotalsOnly()" class="w-full rounded-md border border-slate-300 bg-white px-2.5 py-1 font-mono text-xs tabular-nums" />
        </div>
      </div>

      <!-- Ringkasan Harga -->
      <div class="mt-3 space-y-1 border-t border-slate-200 pt-3 text-xs tabular-nums">
        <div class="flex justify-between text-slate-600">
          <span>Subtotal</span>
          <span id="cart-subtotal-text" class="font-semibold text-slate-900">Rp 0</span>
        </div>
        <div class="flex justify-between text-slate-600">
          <span>Diskon</span>
          <span id="cart-discount-text" class="font-semibold text-red-700">-Rp 0</span>
        </div>
        <div class="flex justify-between border-t border-slate-200 pt-1.5 text-base font-bold text-slate-950">
          <span>TOTAL</span>
          <span id="cart-total-text" class="font-mono text-emerald-700">Rp 0</span>
        </div>
      </div>

      <!-- Pembayaran -->
      <div class="mt-3 space-y-2.5">
        <div>
          <label class="mb-1 block text-xs font-semibold text-slate-700">Metode Pembayaran</label>
          <div class="grid grid-cols-3 gap-1.5">
            <?php foreach (PAYMENT_METHODS as $idx => $pm): ?>
              <button
                type="button"
                data-pm="<?= e($pm) ?>"
                onclick="setPaymentMethod('<?= e($pm) ?>')"
                class="pm-btn rounded-lg border px-2 py-2 text-xs font-semibold transition <?= $idx === 0 ? 'border-emerald-600 bg-emerald-600 text-white' : 'border-slate-300 bg-[#fafcfc] text-slate-700 hover:bg-slate-100' ?>"
              >
                <?= e($pm) ?>
              </button>
            <?php endforeach; ?>
          </div>
        </div>

        <div id="cash-payment-box">
          <label for="cash-paid-input" class="mb-1 block text-xs font-semibold text-slate-700">Uang Tunai Diterima (Rp)</label>
          <input id="cash-paid-input" type="number" min="0" step="500" placeholder="0" oninput="updatePaymentPreview()" class="w-full rounded-lg border border-slate-300 bg-[#fafcfc] px-3 py-2 font-mono text-sm font-bold text-slate-900 tabular-nums focus:border-emerald-600 focus:outline-none" />
          <div class="mt-1.5 flex flex-wrap gap-1.5">
            <button type="button" onclick="setExactCash()" class="rounded-md border border-emerald-300 bg-emerald-50 px-2 py-1 text-[11px] font-semibold text-emerald-800 hover:bg-emerald-100">Uang Pas</button>
            <button type="button" onclick="addQuickCash(10000)" class="rounded-md border border-slate-300 bg-white px-2 py-1 font-mono text-[11px] font-semibold text-slate-700 hover:bg-slate-100">+10rb</button>
            <button type="button" onclick="addQuickCash(50000)" class="rounded-md border border-slate-300 bg-white px-2 py-1 font-mono text-[11px] font-semibold text-slate-700 hover:bg-slate-100">+50rb</button>
            <button type="button" onclick="addQuickCash(100000)" class="rounded-md border border-slate-300 bg-white px-2 py-1 font-mono text-[11px] font-semibold text-slate-700 hover:bg-slate-100">+100rb</button>
          </div>
          <div class="mt-2 flex items-center justify-between rounded-lg bg-[#e8efed] px-3 py-2 text-xs">
            <span class="font-medium text-slate-700">Kembalian</span>
            <span id="cash-change-text" class="font-mono text-sm font-bold text-slate-900 tabular-nums">Rp 0</span>
          </div>
        </div>

        <div id="pos-error-box" class="hidden rounded-lg border border-red-200 bg-red-50 px-3 py-2 text-xs font-medium text-red-700"></div>

        <button
          id="checkout-btn"
          type="button"
          onclick="submitCheckout()"
          class="w-full rounded-lg bg-emerald-600 px-4 py-3 text-sm font-bold text-white transition-colors hover:bg-emerald-700 disabled:opacity-50"
        >
          Bayar &amp; Cetak Struk
        </button>
      </div>
    </div>
  </div>

  <!-- Panel Riwayat Transaksi Hari Ini -->
  <div id="pos-panel-riwayat" class="hidden rounded-xl border border-slate-300/80 bg-[#f3f6f5] p-4">
    <div class="mb-3 flex items-center justify-between">
      <h2 class="text-sm font-bold text-slate-900">Transaksi Hari Ini (Maks. 10 Terbaru)</h2>
      <button type="button" onclick="window.location.reload()" class="rounded-lg border border-slate-300 bg-[#fafcfc] px-3 py-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-100">
        Muat Ulang
      </button>
    </div>
    <div id="my-tx-list" class="space-y-2.5"></div>
  </div>
</div>

<!-- Modal Void Transaksi -->
<div id="void-modal" class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-950/60 p-4 backdrop-blur-[1px]">
  <div class="w-full max-w-md rounded-xl border border-slate-300 bg-[#f3f6f5] p-5 shadow-xl">
    <h3 class="text-base font-bold text-slate-900">Batalkan Transaksi (Void)</h3>
    <p id="void-target-label" class="mt-1 text-xs text-slate-600"></p>
    <div class="mt-3">
      <label for="void-reason-input" class="mb-1 block text-xs font-medium text-slate-700">Alasan Pembatalan</label>
      <input id="void-reason-input" type="text" placeholder="Contoh: Salah input barang / pembeli batal" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm" />
    </div>
    <div id="void-error-box" class="mt-3 hidden rounded-lg border border-red-200 bg-red-50 px-3 py-2 text-xs font-medium text-red-700"></div>
    <div class="mt-4 flex justify-end gap-2">
      <button type="button" onclick="closeVoidModal()" class="rounded-lg border border-slate-300 bg-white px-4 py-2 text-xs font-semibold text-slate-700">Batal</button>
      <button type="button" id="confirm-void-btn" onclick="confirmVoid()" class="rounded-lg bg-red-600 px-4 py-2 text-xs font-semibold text-white hover:bg-red-700">Konfirmasi Void</button>
    </div>
  </div>
</div>

<script>
  const POS_PRODUCTS = <?= json_encode($products, JSON_UNESCAPED_UNICODE) ?>;
  let MY_TRANSACTIONS = <?= json_encode($myTransactions, JSON_UNESCAPED_UNICODE) ?>;
  let posCategory = 'Semua';
  let posSearch = '';
  let cart = [];
  let discountScope = 'auto';
  let paymentMethod = 'Tunai';
  let pendingVoidTxId = null;

  function switchPosTab(tab) {
    const isTx = tab === 'transaksi';
    document.getElementById('pos-panel-transaksi').classList.toggle('hidden', !isTx);
    document.getElementById('pos-panel-riwayat').classList.toggle('hidden', isTx);
    document.getElementById('pos-tab-btn-transaksi').className = isTx
      ? 'rounded-md bg-[#fafcfc] px-3 py-1.5 text-xs font-semibold text-slate-900 shadow-xs'
      : 'rounded-md px-3 py-1.5 text-xs font-semibold text-slate-600 hover:text-slate-900';
    document.getElementById('pos-tab-btn-riwayat').className = !isTx
      ? 'rounded-md bg-[#fafcfc] px-3 py-1.5 text-xs font-semibold text-slate-900 shadow-xs'
      : 'rounded-md px-3 py-1.5 text-xs font-semibold text-slate-600 hover:text-slate-900';
  }

  function setPosCategory(cat) {
    posCategory = cat;
    document.querySelectorAll('.pos-cat-btn').forEach((btn) => {
      const active = btn.dataset.cat === cat;
      btn.className = active
        ? 'pos-cat-btn shrink-0 rounded-lg bg-emerald-600 px-3 py-1.5 text-xs font-semibold text-white'
        : 'pos-cat-btn shrink-0 rounded-lg border border-slate-300 bg-[#e6eeec] px-3 py-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-200';
    });
    renderPosProducts();
  }

  function renderPosProducts() {
    const q = posSearch.trim().toLowerCase();
    const list = POS_PRODUCTS.filter((p) => {
      const matchCat = posCategory === 'Semua' || p.category === posCategory;
      const matchQ = !q || p.name.toLowerCase().includes(q) || p.sku.toLowerCase().includes(q) || p.category.toLowerCase().includes(q);
      return matchCat && matchQ;
    });
    const grid = document.getElementById('pos-product-grid');
    if (list.length === 0) {
      grid.innerHTML = '<div class="col-span-full py-10 text-center text-xs text-slate-500">Barang tidak ditemukan.</div>';
      return;
    }
    grid.innerHTML = list.map((p) => {
      const out = p.stock <= 0;
      const low = p.stock > 0 && p.stock <= p.minStock;
      const badge = out
        ? '<span class="rounded bg-red-100 px-1.5 py-0.5 font-mono text-[10px] font-bold text-red-700">Habis</span>'
        : low
        ? `<span class="rounded bg-amber-100 px-1.5 py-0.5 font-mono text-[10px] font-bold text-amber-800">Sisa ${p.stock}</span>`
        : `<span class="rounded bg-emerald-100 px-1.5 py-0.5 font-mono text-[10px] font-semibold text-emerald-800">Stok ${p.stock}</span>`;
      return `
        <button
          type="button"
          ${out ? 'disabled' : ''}
          onclick="addToCart('${escapeHtml(p.id)}')"
          class="flex flex-col justify-between rounded-xl border border-slate-300/80 bg-[#fafcfc] p-3 text-left transition hover:border-emerald-500 hover:shadow-xs disabled:cursor-not-allowed disabled:opacity-50"
        >
          <div>
            <div class="flex items-center justify-between gap-1">
              <span class="font-mono text-[10px] font-medium text-slate-500">${escapeHtml(p.sku)}</span>
              ${badge}
            </div>
            <div class="mt-1.5 line-clamp-2 text-xs font-semibold text-slate-900">${escapeHtml(p.name)}</div>
          </div>
          <div class="mt-2.5 flex items-baseline justify-between">
            <span class="font-mono text-sm font-bold text-emerald-700 tabular-nums">${formatRupiah(p.sellPrice)}</span>
            <span class="text-[10px] text-slate-500">/${escapeHtml(p.unit)}</span>
          </div>
        </button>
      `;
    }).join('');
  }

  function showPosError(msg) {
    const box = document.getElementById('pos-error-box');
    if (!msg) {
      box.classList.add('hidden');
      box.textContent = '';
    } else {
      box.textContent = msg;
      box.classList.remove('hidden');
    }
  }

  function addToCart(productId) {
    showPosError(null);
    const p = POS_PRODUCTS.find((x) => x.id === productId);
    if (!p || p.stock <= 0) {
      showPosError('Stok barang sedang habis.');
      return;
    }
    const existing = cart.find((c) => c.productId === productId);
    if (existing) {
      if (existing.qty >= p.stock) {
        showPosError(`Stok maksimal "${p.name}" adalah ${p.stock} ${p.unit}.`);
        return;
      }
      existing.qty += 1;
    } else {
      cart.push({
        productId: p.id,
        sku: p.sku,
        name: p.name,
        unit: p.unit,
        sellPrice: p.sellPrice,
        maxStock: p.stock,
        qty: 1,
        discountType: 'rp',
        discountValue: 0,
      });
    }
    renderCart();
  }

  function updateCartQty(idx, delta) {
    showPosError(null);
    const item = cart[idx];
    if (!item) return;
    const next = item.qty + delta;
    if (next <= 0) {
      cart.splice(idx, 1);
    } else if (next > item.maxStock) {
      showPosError(`Stok maksimal "${item.name}" adalah ${item.maxStock}.`);
      return;
    } else {
      item.qty = next;
    }
    renderCart();
  }

  function clearCart() {
    cart = [];
    showPosError(null);
    document.getElementById('cash-paid-input').value = '';
    document.getElementById('cart-disc-input').value = '0';
    renderCart();
  }

  function setDiscountScope(scope) {
    discountScope = scope;
    ['auto', 'total', 'item'].forEach((s) => {
      const btn = document.getElementById('disc-scope-' + s);
      btn.className = s === scope
        ? 'rounded px-2 py-0.5 bg-white text-slate-900 shadow-xs'
        : 'rounded px-2 py-0.5 text-slate-600';
    });
    document.getElementById('disc-auto-info').classList.toggle('hidden', scope !== 'auto');
    document.getElementById('disc-manual-box').classList.toggle('hidden', scope !== 'total');
    document.getElementById('disc-manual-box').classList.toggle('flex', scope === 'total');
    renderCart();
  }

  function getAutoDiscountMatch(subtotal) {
    const pd = (window.APP_SETTINGS && window.APP_SETTINGS.purchaseDiscount) || { enabled: false, tiers: [] };
    if (!pd.enabled || !Array.isArray(pd.tiers)) return { pct: 0, amount: 0, nextTier: null };
    const sorted = [...pd.tiers].sort((a, b) => a.minPurchase - b.minPurchase);
    let matched = null;
    let nextTier = null;
    for (const t of sorted) {
      if (subtotal >= t.minPurchase) matched = t;
      else if (!nextTier) nextTier = t;
    }
    const pct = matched ? Number(matched.discountPct) : 0;
    const amount = matched ? Math.min(subtotal, Math.round((subtotal * pct) / 100)) : 0;
    return { pct, amount, nextTier };
  }

  function onCartDiscModeChange() {
    const mode = document.getElementById('cart-disc-mode').value;
    const input = document.getElementById('cart-disc-input');
    if (mode === 'pct') {
      input.step = '0.5';
      input.max = '100';
      if (Number(input.value || 0) > 100) input.value = '100';
    } else {
      input.step = '100';
      input.removeAttribute('max');
    }
    renderCartTotalsOnly();
  }

  function getItemDiscountForLine(item) {
    if (discountScope !== 'item') return 0;
    const gross = item.sellPrice * item.qty;
    const val = Number(item.discountValue || 0);
    if (val <= 0) return 0;
    return item.discountType === 'pct'
      ? Math.min(gross, Math.round((gross * Math.min(100, val)) / 100))
      : Math.min(gross, Math.round(val));
  }

  function computeCartNumbers() {
    let subtotal = 0;
    for (const item of cart) {
      const gross = item.sellPrice * item.qty;
      const itemDisc = getItemDiscountForLine(item);
      subtotal += Math.max(0, gross - itemDisc);
    }

    let discount = 0;
    let autoInfo = null;
    if (discountScope === 'auto') {
      autoInfo = getAutoDiscountMatch(subtotal);
      discount = autoInfo.amount;
    } else if (discountScope === 'total') {
      const mode = document.getElementById('cart-disc-mode').value;
      const rawVal = Math.max(0, Number(document.getElementById('cart-disc-input').value || 0));
      discount = mode === 'pct'
        ? Math.min(subtotal, Math.round((subtotal * Math.min(100, rawVal)) / 100))
        : Math.min(subtotal, Math.round(rawVal));
    }
    const total = Math.max(0, subtotal - discount);
    return { subtotal, discount, total, autoInfo };
  }

  function renderCartTotalsOnly() {
    const { subtotal, discount, total, autoInfo } = computeCartNumbers();
    document.getElementById('cart-subtotal-text').textContent = formatRupiah(subtotal);
    document.getElementById('cart-discount-text').textContent = '-' + formatRupiah(discount);
    document.getElementById('cart-total-text').textContent = formatRupiah(total);

    if (discountScope === 'auto' && autoInfo) {
      const infoEl = document.getElementById('disc-auto-info');
      if (autoInfo.pct > 0) {
        infoEl.innerHTML = `<span class="font-semibold text-emerald-700">Diskon otomatis ${autoInfo.pct}% aktif (-${formatRupiah(autoInfo.amount)})</span>`;
      } else if (autoInfo.nextTier) {
        const gap = Math.max(0, autoInfo.nextTier.minPurchase - subtotal);
        infoEl.textContent = `Tambah ${formatRupiah(gap)} lagi untuk diskon otomatis ${autoInfo.nextTier.discountPct}%.`;
      } else {
        infoEl.textContent = 'Promo diskon otomatis belum aktif.';
      }
    }

    updatePaymentPreview();
  }

  function updateItemDiscountInput(idx, type, value) {
    const item = cart[idx];
    if (!item) return;
    if (type !== null) item.discountType = type;
    if (value !== null) item.discountValue = Math.max(0, Number(value || 0));
    const gross = item.sellPrice * item.qty;
    const itemDisc = getItemDiscountForLine(item);
    const net = Math.max(0, gross - itemDisc);
    const discEl = document.getElementById(`item-disc-line-${idx}`);
    if (discEl) {
      discEl.classList.toggle('hidden', itemDisc <= 0);
      discEl.classList.toggle('flex', itemDisc > 0);
      const valSpan = discEl.querySelector('[data-disc-val]');
      if (valSpan) valSpan.textContent = '-' + formatRupiah(itemDisc);
    }
    const subEl = document.getElementById(`item-sub-${idx}`);
    if (subEl) subEl.textContent = formatRupiah(net);
    renderCartTotalsOnly();
  }

  function renderCart() {
    const wrap = document.getElementById('pos-cart-items');
    if (cart.length === 0) {
      wrap.innerHTML = '<div class="py-8 text-center text-xs text-slate-500">Keranjang kosong. Pilih barang di sebelah kiri.</div>';
    } else {
      wrap.innerHTML = cart.map((item, idx) => {
        const gross = item.sellPrice * item.qty;
        const itemDisc = getItemDiscountForLine(item);
        const net = Math.max(0, gross - itemDisc);
        const itemDiscControl = discountScope === 'item'
          ? `<div class="mt-1.5 flex items-center gap-1.5">
               <span class="text-[10px] text-slate-500">Diskon item:</span>
               <select onchange="updateItemDiscountInput(${idx}, this.value, null)" class="rounded border border-slate-300 bg-white px-1 py-0.5 text-[10px]">
                 <option value="rp" ${item.discountType === 'rp' ? 'selected' : ''}>Rp</option>
                 <option value="pct" ${item.discountType === 'pct' ? 'selected' : ''}>%</option>
               </select>
               <input type="number" min="0" step="${item.discountType === 'pct' ? '0.5' : '100'}" value="${item.discountValue || 0}" oninput="updateItemDiscountInput(${idx}, null, this.value)" class="w-20 rounded border border-slate-300 bg-white px-1.5 py-0.5 font-mono text-[10px]" />
             </div>`
          : '';
        return `
          <div class="rounded-lg border border-slate-200 bg-[#fafcfc] p-2.5">
            <div class="flex items-start justify-between gap-2">
              <div class="min-w-0">
                <div class="truncate text-xs font-semibold text-slate-900">${escapeHtml(item.name)}</div>
                <div class="font-mono text-[11px] text-slate-500 tabular-nums">${formatRupiah(item.sellPrice)} / ${escapeHtml(item.unit)}</div>
              </div>
              <div class="flex items-center gap-1">
                <button type="button" onclick="updateCartQty(${idx}, -1)" class="flex h-6 w-6 items-center justify-center rounded border border-slate-300 bg-white text-xs font-bold hover:bg-slate-100">-</button>
                <span class="w-6 text-center font-mono text-xs font-bold tabular-nums">${item.qty}</span>
                <button type="button" onclick="updateCartQty(${idx}, 1)" class="flex h-6 w-6 items-center justify-center rounded border border-slate-300 bg-white text-xs font-bold hover:bg-slate-100">+</button>
              </div>
            </div>
            <div id="item-disc-line-${idx}" class="mt-1 ${itemDisc > 0 ? 'flex' : 'hidden'} justify-between font-mono text-[10px] text-red-700 tabular-nums"><span>Diskon item</span><span data-disc-val>-${formatRupiah(itemDisc)}</span></div>
            <div class="mt-1 flex justify-between font-mono text-[11px] font-semibold text-slate-700 tabular-nums">
              <span>Subtotal item</span>
              <span id="item-sub-${idx}">${formatRupiah(net)}</span>
            </div>
            ${itemDiscControl}
          </div>
        `;
      }).join('');
    }

    renderCartTotalsOnly();
  }

  function setPaymentMethod(pm) {
    paymentMethod = pm;
    document.querySelectorAll('.pm-btn').forEach((btn) => {
      const active = btn.dataset.pm === pm;
      btn.className = active
        ? 'pm-btn rounded-lg border border-emerald-600 bg-emerald-600 px-2 py-2 text-xs font-semibold text-white transition'
        : 'pm-btn rounded-lg border border-slate-300 bg-[#fafcfc] px-2 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-100 transition';
    });
    document.getElementById('cash-payment-box').classList.toggle('hidden', pm !== 'Tunai');
    updatePaymentPreview();
  }

  function setExactCash() {
    const { total } = computeCartNumbers();
    document.getElementById('cash-paid-input').value = total;
    updatePaymentPreview();
  }

  function addQuickCash(amount) {
    const input = document.getElementById('cash-paid-input');
    input.value = Math.max(0, Number(input.value || 0)) + amount;
    updatePaymentPreview();
  }

  function updatePaymentPreview() {
    const { total } = computeCartNumbers();
    const cashPaid = Math.max(0, Math.round(Number(document.getElementById('cash-paid-input').value || 0)));
    const change = paymentMethod === 'Tunai' ? Math.max(0, cashPaid - total) : 0;
    document.getElementById('cash-change-text').textContent = formatRupiah(change);
  }

  async function submitCheckout() {
    showPosError(null);
    if (cart.length === 0) {
      showPosError('Keranjang belanja masih kosong.');
      return;
    }
    const { total } = computeCartNumbers();
    const cashPaid = paymentMethod === 'Tunai'
      ? Math.max(0, Math.round(Number(document.getElementById('cash-paid-input').value || 0)))
      : total;
    if (paymentMethod === 'Tunai' && cashPaid < total) {
      showPosError('Uang tunai yang diterima kurang dari total belanja.');
      return;
    }

    const btn = document.getElementById('checkout-btn');
    btn.disabled = true;
    try {
      const payload = {
        items: cart.map((c) => ({
          productId: c.productId,
          qty: c.qty,
          discountType: discountScope === 'item' ? c.discountType : 'rp',
          discountValue: discountScope === 'item' ? c.discountValue : 0,
        })),
        useAutoDiscount: discountScope === 'auto',
        discountType: discountScope === 'total' ? document.getElementById('cart-disc-mode').value : 'rp',
        discountValue: discountScope === 'total' ? Number(document.getElementById('cart-disc-input').value || 0) : 0,
        paymentMethod,
        cashPaid,
      };
      const tx = await apiRequest('transactions', {
        method: 'POST',
        body: JSON.stringify(payload),
      });
      // Kurangi stok lokal sementara sebelum reload, dan tampilkan struk
      for (const item of cart) {
        const p = POS_PRODUCTS.find((x) => x.id === item.productId);
        if (p) p.stock = Math.max(0, p.stock - item.qty);
      }
      cart = [];
      document.getElementById('cash-paid-input').value = '';
      document.getElementById('cart-disc-input').value = '0';
      MY_TRANSACTIONS.unshift(tx);
      MY_TRANSACTIONS = MY_TRANSACTIONS.slice(0, 10);
      document.getElementById('my-tx-count').textContent = MY_TRANSACTIONS.length;
      renderPosProducts();
      renderCart();
      renderMyTransactions();
      openReceiptModal(tx);
    } catch (err) {
      showPosError(err.message);
    } finally {
      btn.disabled = false;
    }
  }

  function renderMyTransactions() {
    const wrap = document.getElementById('my-tx-list');
    if (!MY_TRANSACTIONS.length) {
      wrap.innerHTML = '<div class="py-8 text-center text-xs text-slate-500">Belum ada transaksi hari ini.</div>';
      return;
    }
    wrap.innerHTML = MY_TRANSACTIONS.map((tx, idx) => {
      const isVoid = tx.status === 'void';
      return `
        <div class="flex flex-wrap items-center justify-between gap-2 rounded-lg border border-slate-200 bg-[#fafcfc] p-3">
          <div>
            <div class="flex items-center gap-2">
              <span class="font-mono text-xs font-bold text-slate-900">${escapeHtml(tx.invoiceNumber)}</span>
              ${isVoid ? '<span class="rounded bg-red-100 px-1.5 py-0.5 text-[10px] font-bold text-red-700">VOID</span>' : ''}
            </div>
            <div class="mt-0.5 text-[11px] text-slate-500">${escapeHtml(formatIndoDateTime(tx.createdAt))} · ${escapeHtml(tx.paymentMethod)}</div>
          </div>
          <div class="flex items-center gap-2">
            <span class="font-mono text-sm font-bold text-slate-900 tabular-nums">${formatRupiah(tx.total)}</span>
            <button type="button" onclick="openReceiptModal(MY_TRANSACTIONS[${idx}])" class="rounded-md border border-slate-300 bg-white px-2.5 py-1 text-xs font-semibold text-slate-700 hover:bg-slate-100">Struk</button>
            ${!isVoid ? `<button type="button" onclick="openVoidModal('${escapeHtml(tx.id)}', '${escapeHtml(tx.invoiceNumber)}')" class="rounded-md border border-red-200 bg-red-50 px-2.5 py-1 text-xs font-semibold text-red-700 hover:bg-red-100">Void</button>` : ''}
          </div>
        </div>
      `;
    }).join('');
  }

  function openVoidModal(id, inv) {
    pendingVoidTxId = id;
    document.getElementById('void-target-label').textContent = `Batalkan transaksi ${inv} dan kembalikan stok barang?`;
    document.getElementById('void-reason-input').value = '';
    const errBox = document.getElementById('void-error-box');
    errBox.textContent = '';
    errBox.classList.add('hidden');
    document.getElementById('void-modal').classList.remove('hidden');
    document.getElementById('void-modal').classList.add('flex');
  }

  function closeVoidModal() {
    pendingVoidTxId = null;
    document.getElementById('void-modal').classList.add('hidden');
    document.getElementById('void-modal').classList.remove('flex');
  }

  async function confirmVoid() {
    if (!pendingVoidTxId) return;
    const btn = document.getElementById('confirm-void-btn');
    const errBox = document.getElementById('void-error-box');
    errBox.classList.add('hidden');
    btn.disabled = true;
    try {
      await apiRequest('transactions/void', {
        method: 'POST',
        query: '&id=' + encodeURIComponent(pendingVoidTxId),
        body: JSON.stringify({ reason: document.getElementById('void-reason-input').value.trim() }),
      });
      window.location.reload();
    } catch (err) {
      errBox.textContent = err.message;
      errBox.classList.remove('hidden');
    } finally {
      btn.disabled = false;
    }
  }

  document.getElementById('pos-search-input').addEventListener('input', (e) => {
    posSearch = e.target.value;
    renderPosProducts();
  });

  document.getElementById('pos-search-form').addEventListener('submit', (e) => {
    e.preventDefault();
    const q = posSearch.trim().toLowerCase();
    if (!q) return;
    const exact = POS_PRODUCTS.find((p) => p.sku.toLowerCase() === q);
    if (exact) {
      addToCart(exact.id);
      posSearch = '';
      document.getElementById('pos-search-input').value = '';
      renderPosProducts();
    }
  });

  window.addEventListener('keydown', (e) => {
    const tag = (e.target && e.target.tagName) || '';
    const typing = ['INPUT', 'TEXTAREA', 'SELECT'].includes(tag);
    if (e.key === 'F2' || (e.key === '/' && !typing)) {
      e.preventDefault();
      const input = document.getElementById('pos-search-input');
      input.focus();
      input.select();
    }
  });

  renderPosProducts();
  renderCart();
  renderMyTransactions();
</script>
