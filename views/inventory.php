<?php
declare(strict_types=1);
/** @var array $products */
$summary = computeInventorySummary($products);
$requestedStatus = isset($_GET['status']) ? (string)$_GET['status'] : 'semua';
$initialStatus = in_array($requestedStatus, ['semua', 'menipis', 'habis'], true) ? $requestedStatus : 'semua';
?>
<div class="space-y-4">
  <!-- KPI Ringkas -->
  <div class="grid grid-cols-2 gap-2.5 sm:gap-4 lg:grid-cols-4">
    <div class="rounded-xl border border-slate-300/80 bg-[#f3f6f5] p-3.5 sm:p-4">
      <div class="text-xs font-medium text-slate-600">Total SKU Barang</div>
      <div class="mt-1 font-mono text-xl font-bold text-slate-900 tabular-nums"><?= (int)$summary['totalSku'] ?></div>
    </div>
    <div class="rounded-xl border border-amber-300/80 bg-amber-50 p-3.5 sm:p-4">
      <div class="text-xs font-medium text-amber-900">Stok Menipis</div>
      <div id="inv-kpi-low" class="mt-1 font-mono text-xl font-bold text-amber-700 tabular-nums"><?= (int)$summary['lowStockCount'] ?></div>
    </div>
    <div class="rounded-xl border border-red-300/80 bg-red-50 p-3.5 sm:p-4">
      <div class="text-xs font-medium text-red-900">Stok Habis</div>
      <div id="inv-kpi-out" class="mt-1 font-mono text-xl font-bold text-red-700 tabular-nums"><?= (int)$summary['outOfStockCount'] ?></div>
    </div>
    <div class="rounded-xl border border-emerald-300/80 bg-[#e6f0ec] p-3.5 sm:p-4">
      <div class="text-xs font-medium text-emerald-900">Nilai Aset (Modal)</div>
      <div class="mt-1 truncate font-mono text-lg font-bold text-emerald-800 tabular-nums sm:text-xl"><?= e(formatRupiah($summary['inventoryAssetValue'])) ?></div>
    </div>
  </div>
  <div id="inv-error-box" class="hidden rounded-lg border border-red-200 bg-red-50 px-3 py-2 text-xs font-medium text-red-700"></div>

  <!-- Filter & Tombol Tambah -->
  <div class="flex flex-col gap-2.5 rounded-xl border border-slate-300/80 bg-[#f3f6f5] p-3.5 sm:flex-row sm:items-center sm:justify-between sm:p-4">
    <div class="flex flex-wrap items-center gap-2">
      <div class="flex gap-1 rounded-lg bg-[#dfe8e6] p-1">
        <?php foreach (['semua' => 'Semua', 'menipis' => 'Perlu Restok', 'habis' => 'Stok Habis'] as $key => $label): ?>
          <button
            type="button"
            data-status="<?= e($key) ?>"
            onclick="setInvStatus('<?= e($key) ?>')"
            class="inv-status-btn rounded-md px-2.5 py-1 text-xs font-semibold <?= $initialStatus === $key ? 'bg-[#fafcfc] text-slate-900 shadow-xs' : 'text-slate-600' ?>"
          >
            <?= e($label) ?>
          </button>
        <?php endforeach; ?>
      </div>
      <input id="inv-search-input" type="text" placeholder="Cari nama, SKU, kategori..." oninput="renderInventory()" class="rounded-lg border border-slate-300 bg-[#fafcfc] px-3 py-1.5 text-xs text-slate-900 focus:border-emerald-600 focus:outline-none sm:w-56" />
    </div>

    <div class="flex items-center gap-2">
      <label class="flex items-center gap-1.5 text-xs text-slate-700">
        <span>Batas Alert:</span>
        <input id="inv-threshold-input" type="number" min="1" value="<?= DEFAULT_LOW_STOCK_THRESHOLD ?>" oninput="renderInventory()" class="w-14 rounded-md border border-slate-300 bg-white px-2 py-1 font-mono text-xs tabular-nums" />
      </label>
      <button type="button" onclick="openAddProductModal()" class="rounded-lg bg-emerald-600 px-3.5 py-2 text-xs font-semibold text-white hover:bg-emerald-700">
        + Tambah Barang
      </button>
    </div>
  </div>

  <!-- Tabel Barang -->
  <div class="overflow-hidden rounded-xl border border-slate-300/80 bg-[#f3f6f5]">
    <div class="overflow-x-auto">
      <table class="w-full border-collapse text-left text-xs">
        <thead class="border-b border-slate-300 bg-[#e6eeec] text-[11px] font-semibold uppercase tracking-wider text-slate-600">
          <tr>
            <th class="px-4 py-3">SKU &amp; Nama Barang</th>
            <th class="px-4 py-3">Kategori</th>
            <th class="px-4 py-3 text-right">Harga Beli</th>
            <th class="px-4 py-3 text-right">Harga Jual</th>
            <th class="px-4 py-3 text-center">Stok</th>
            <th class="px-4 py-3 text-right">Aksi</th>
          </tr>
        </thead>
        <tbody id="inv-table-body" class="divide-y divide-slate-200/80 bg-[#fafcfc]"></tbody>
      </table>
    </div>
  </div>
</div>

<!-- Modal Tambah / Edit Barang -->
<div id="product-form-modal" class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-950/60 p-4 backdrop-blur-[1px]">
  <div class="w-full max-w-lg rounded-xl border border-slate-300 bg-[#f3f6f5] overflow-hidden shadow-xl">
    <div class="flex items-center justify-between bg-[#11221e] px-5 py-3.5 text-white">
      <h3 id="prd-modal-title" class="text-sm font-bold">Tambah Barang Baru</h3>
      <button type="button" onclick="closeProductModal()" class="text-slate-300 hover:text-white">✕</button>
    </div>
    <form id="product-form" class="space-y-3 p-5">
      <input type="hidden" id="prd-id" />
      <div class="grid grid-cols-2 gap-3">
        <div>
          <label class="mb-1 block text-xs font-medium text-slate-700">Kode SKU / Barcode</label>
          <input id="prd-sku" type="text" required class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 font-mono text-xs uppercase" />
        </div>
        <div>
          <label class="mb-1 block text-xs font-medium text-slate-700">Kategori</label>
          <select id="prd-category" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs">
            <?php foreach (PRODUCT_CATEGORIES as $cat): ?>
              <option value="<?= e($cat) ?>"><?= e($cat) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
      </div>
      <div class="grid grid-cols-3 gap-3">
        <div class="col-span-2">
          <label class="mb-1 block text-xs font-medium text-slate-700">Nama Barang</label>
          <input id="prd-name" type="text" required class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs" />
        </div>
        <div>
          <label class="mb-1 block text-xs font-medium text-slate-700">Satuan</label>
          <input id="prd-unit" type="text" required value="pcs" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs" />
        </div>
      </div>
      <div class="grid grid-cols-2 gap-3">
        <div>
          <label class="mb-1 block text-xs font-medium text-slate-700">Harga Beli (Rp)</label>
          <input id="prd-buy" type="number" min="0" required class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 font-mono text-xs" />
        </div>
        <div>
          <label class="mb-1 block text-xs font-medium text-slate-700">Harga Jual (Rp)</label>
          <input id="prd-sell" type="number" min="1" required class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 font-mono text-xs" />
        </div>
      </div>
      <div class="grid grid-cols-2 gap-3">
        <div>
          <label class="mb-1 block text-xs font-medium text-slate-700">Stok</label>
          <input id="prd-stock" type="number" min="0" required value="0" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 font-mono text-xs" />
        </div>
        <div>
          <label class="mb-1 block text-xs font-medium text-slate-700">Batas Stok Minimum</label>
          <input id="prd-min-stock" type="number" min="0" required value="5" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 font-mono text-xs" />
        </div>
      </div>
      <div id="prd-form-error" class="hidden rounded-lg border border-red-200 bg-red-50 px-3 py-2 text-xs text-red-700"></div>
      <div class="flex justify-end gap-2 pt-2">
        <button type="button" onclick="closeProductModal()" class="rounded-lg border border-slate-300 bg-white px-4 py-2 text-xs font-semibold text-slate-700">Batal</button>
        <button type="submit" id="prd-save-btn" class="rounded-lg bg-emerald-600 px-4 py-2 text-xs font-semibold text-white hover:bg-emerald-700">Simpan Barang</button>
      </div>
    </form>
  </div>
</div>

<!-- Modal Restok -->
<div id="restock-modal" class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-950/60 p-4 backdrop-blur-[1px]">
  <div class="w-full max-w-sm rounded-xl border border-slate-300 bg-[#f3f6f5] p-5 shadow-xl">
    <h3 class="text-sm font-bold text-slate-900">Tambah Stok Barang</h3>
    <p id="restock-label" class="mt-1 text-xs text-slate-600"></p>
    <input id="restock-qty-input" type="number" min="1" value="10" class="mt-3 w-full rounded-lg border border-slate-300 bg-white px-3 py-2 font-mono text-sm font-bold" />
    <div id="restock-error-box" class="mt-3 hidden rounded-lg border border-red-200 bg-red-50 px-3 py-2 text-xs text-red-700"></div>
    <div class="mt-4 flex justify-end gap-2">
      <button type="button" onclick="closeRestockModal()" class="rounded-lg border border-slate-300 bg-white px-4 py-2 text-xs font-semibold text-slate-700">Batal</button>
      <button type="button" onclick="submitRestock()" class="rounded-lg bg-emerald-600 px-4 py-2 text-xs font-semibold text-white hover:bg-emerald-700">Tambah Stok</button>
    </div>
  </div>
</div>

<script>
  const INV_PRODUCTS = <?= json_encode($products, JSON_UNESCAPED_UNICODE) ?>;
  let invStatus = <?= json_encode($initialStatus) ?>;
  let restockProductId = null;

  function setInvStatus(st) {
    invStatus = st;
    document.querySelectorAll('.inv-status-btn').forEach((b) => {
      b.className = b.dataset.status === st
        ? 'inv-status-btn rounded-md bg-[#fafcfc] px-2.5 py-1 text-xs font-semibold text-slate-900 shadow-xs'
        : 'inv-status-btn rounded-md px-2.5 py-1 text-xs font-semibold text-slate-600';
    });
    renderInventory();
  }

  function renderInventory() {
    const q = document.getElementById('inv-search-input').value.trim().toLowerCase();
    const threshold = Math.max(1, Number(document.getElementById('inv-threshold-input').value || 5));
    let lowCount = 0;
    let outCount = 0;
    for (const p of INV_PRODUCTS) {
      if (p.stock <= 0) outCount++;
      else if (p.stock < threshold || p.stock <= p.minStock) lowCount++;
    }
    const lowEl = document.getElementById('inv-kpi-low');
    const outEl = document.getElementById('inv-kpi-out');
    if (lowEl) lowEl.textContent = lowCount;
    if (outEl) outEl.textContent = outCount;

    const list = INV_PRODUCTS.filter((p) => {
      const isAlert = p.stock < threshold || p.stock <= p.minStock;
      const matchSt = invStatus === 'semua'
        || (invStatus === 'menipis' && (isAlert || p.stock <= p.minStock || p.stock <= 0))
        || (invStatus === 'habis' && p.stock <= 0);
      const matchQ = !q || p.name.toLowerCase().includes(q) || p.sku.toLowerCase().includes(q) || p.category.toLowerCase().includes(q);
      return matchSt && matchQ;
    });

    const tbody = document.getElementById('inv-table-body');
    if (list.length === 0) {
      tbody.innerHTML = '<tr><td colspan="6" class="px-4 py-8 text-center text-xs text-slate-500">Tidak ada barang yang cocok.</td></tr>';
      return;
    }

    tbody.innerHTML = list.map((p) => {
      const statusBadge = p.stock <= 0
        ? '<span class="rounded bg-red-100 px-2 py-0.5 font-mono text-[11px] font-bold text-red-700">Habis (0)</span>'
        : (p.stock < threshold || p.stock <= p.minStock)
        ? `<span class="rounded bg-amber-100 px-2 py-0.5 font-mono text-[11px] font-bold text-amber-800">${p.stock} ${escapeHtml(p.unit)}</span>`
        : `<span class="rounded bg-emerald-100 px-2 py-0.5 font-mono text-[11px] font-semibold text-emerald-800">${p.stock} ${escapeHtml(p.unit)}</span>`;

      return `
        <tr class="hover:bg-slate-50">
          <td class="px-4 py-3">
            <div class="font-semibold text-slate-900">${escapeHtml(p.name)}</div>
            <div class="font-mono text-[11px] text-slate-500">${escapeHtml(p.sku)}</div>
          </td>
          <td class="px-4 py-3 text-slate-600">${escapeHtml(p.category)}</td>
          <td class="px-4 py-3 text-right font-mono tabular-nums text-slate-600">${formatRupiah(p.buyPrice)}</td>
          <td class="px-4 py-3 text-right font-mono font-semibold tabular-nums text-slate-900">${formatRupiah(p.sellPrice)}</td>
          <td class="px-4 py-3 text-center">${statusBadge}</td>
          <td class="px-4 py-3 text-right">
            <div class="inline-flex gap-1.5">
              <button type="button" onclick="openRestockModal('${escapeHtml(p.id)}')" class="rounded border border-emerald-300 bg-emerald-50 px-2 py-1 text-[11px] font-semibold text-emerald-800 hover:bg-emerald-100">+Stok</button>
              <button type="button" onclick="openEditProductModal('${escapeHtml(p.id)}')" class="rounded border border-slate-300 bg-white px-2 py-1 text-[11px] font-semibold text-slate-700 hover:bg-slate-100">Edit</button>
              <button type="button" onclick="deleteProductItem('${escapeHtml(p.id)}')" class="rounded border border-red-200 bg-red-50 px-2 py-1 text-[11px] font-semibold text-red-700 hover:bg-red-100">Hapus</button>
            </div>
          </td>
        </tr>
      `;
    }).join('');
  }

  function openAddProductModal() {
    document.getElementById('prd-modal-title').textContent = 'Tambah Barang Baru';
    document.getElementById('prd-id').value = '';
    document.getElementById('prd-sku').value = '';
    document.getElementById('prd-name').value = '';
    document.getElementById('prd-category').value = 'Sembako';
    document.getElementById('prd-unit').value = 'pcs';
    document.getElementById('prd-buy').value = '';
    document.getElementById('prd-sell').value = '';
    document.getElementById('prd-stock').value = '0';
    document.getElementById('prd-min-stock').value = '5';
    document.getElementById('prd-form-error').classList.add('hidden');
    document.getElementById('product-form-modal').classList.remove('hidden');
    document.getElementById('product-form-modal').classList.add('flex');
  }

  function openEditProductModal(id) {
    const p = INV_PRODUCTS.find((x) => x.id === id);
    if (!p) return;
    document.getElementById('prd-modal-title').textContent = 'Edit Data Barang';
    document.getElementById('prd-id').value = p.id;
    document.getElementById('prd-sku').value = p.sku;
    document.getElementById('prd-name').value = p.name;
    document.getElementById('prd-category').value = p.category;
    document.getElementById('prd-unit').value = p.unit;
    document.getElementById('prd-buy').value = p.buyPrice;
    document.getElementById('prd-sell').value = p.sellPrice;
    document.getElementById('prd-stock').value = p.stock;
    document.getElementById('prd-min-stock').value = p.minStock;
    document.getElementById('prd-form-error').classList.add('hidden');
    document.getElementById('product-form-modal').classList.remove('hidden');
    document.getElementById('product-form-modal').classList.add('flex');
  }

  function closeProductModal() {
    document.getElementById('product-form-modal').classList.add('hidden');
    document.getElementById('product-form-modal').classList.remove('flex');
  }

  document.getElementById('product-form').addEventListener('submit', async (e) => {
    e.preventDefault();
    const id = document.getElementById('prd-id').value;
    const payload = {
      sku: document.getElementById('prd-sku').value.trim().toUpperCase(),
      name: document.getElementById('prd-name').value.trim(),
      category: document.getElementById('prd-category').value,
      unit: document.getElementById('prd-unit').value.trim(),
      buyPrice: Number(document.getElementById('prd-buy').value),
      sellPrice: Number(document.getElementById('prd-sell').value),
      stock: Number(document.getElementById('prd-stock').value),
      minStock: Number(document.getElementById('prd-min-stock').value),
    };
    const errBox = document.getElementById('prd-form-error');
    errBox.classList.add('hidden');
    try {
      if (id) {
        await apiRequest('products/update', { method: 'PUT', query: '&id=' + encodeURIComponent(id), body: JSON.stringify(payload) });
      } else {
        await apiRequest('products', { method: 'POST', body: JSON.stringify(payload) });
      }
      window.location.reload();
    } catch (err) {
      errBox.textContent = err.message;
      errBox.classList.remove('hidden');
    }
  });

  function openRestockModal(id) {
    const p = INV_PRODUCTS.find((x) => x.id === id);
    if (!p) return;
    restockProductId = id;
    document.getElementById('restock-label').textContent = `Tambah stok masuk untuk "${p.name}"`;
    document.getElementById('restock-qty-input').value = '10';
    const errBox = document.getElementById('restock-error-box');
    errBox.textContent = '';
    errBox.classList.add('hidden');
    document.getElementById('restock-modal').classList.remove('hidden');
    document.getElementById('restock-modal').classList.add('flex');
  }

  function closeRestockModal() {
    restockProductId = null;
    document.getElementById('restock-modal').classList.add('hidden');
    document.getElementById('restock-modal').classList.remove('flex');
  }

  async function submitRestock() {
    if (!restockProductId) return;
    const errBox = document.getElementById('restock-error-box');
    errBox.classList.add('hidden');
    try {
      await apiRequest('products/restock', {
        method: 'PATCH',
        query: '&id=' + encodeURIComponent(restockProductId),
        body: JSON.stringify({ qty: Number(document.getElementById('restock-qty-input').value || 0) }),
      });
      window.location.reload();
    } catch (err) {
      errBox.textContent = err.message;
      errBox.classList.remove('hidden');
    }
  }

  async function deleteProductItem(id) {
    const p = INV_PRODUCTS.find((x) => x.id === id);
    const label = p ? p.name : id;
    const invErr = document.getElementById('inv-error-box');
    invErr.classList.add('hidden');
    if (!confirm(`Hapus barang "${label}" secara permanen?`)) return;
    try {
      await apiRequest('products/delete', { method: 'DELETE', query: '&id=' + encodeURIComponent(id) });
      window.location.reload();
    } catch (err) {
      invErr.textContent = err.message;
      invErr.classList.remove('hidden');
    }
  }

  renderInventory();
</script>
