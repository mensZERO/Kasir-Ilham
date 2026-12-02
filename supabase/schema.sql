-- =====================================================================
-- Skema Database Supabase (PostgreSQL) — Kasir Ilham
-- Jalankan seluruh skrip ini di Supabase Dashboard -> SQL Editor
-- =====================================================================

-- 1. Tabel Akun Pengguna (Admin & Pegawai)
CREATE TABLE IF NOT EXISTS public.users (
  id TEXT PRIMARY KEY,
  username TEXT NOT NULL UNIQUE,
  full_name TEXT NOT NULL,
  role TEXT NOT NULL CHECK (role IN ('admin', 'pegawai')),
  password_hash TEXT NOT NULL,
  active BOOLEAN NOT NULL DEFAULT true,
  created_at TIMESTAMPTZ NOT NULL DEFAULT now()
);

-- 2. Tabel Pengaturan Toko & Struk (1 baris aktif dengan id = 1)
CREATE TABLE IF NOT EXISTS public.store_settings (
  id INTEGER PRIMARY KEY DEFAULT 1 CHECK (id = 1),
  store_name TEXT NOT NULL,
  address TEXT NOT NULL,
  phone TEXT NOT NULL,
  cashier_name TEXT NOT NULL,
  receipt_footer TEXT NOT NULL,
  purchase_discount JSONB NULL,
  updated_at TIMESTAMPTZ NOT NULL DEFAULT now()
);

ALTER TABLE public.store_settings
  ADD COLUMN IF NOT EXISTS purchase_discount JSONB NULL;

-- 3. Tabel Produk / Inventaris Toko
CREATE TABLE IF NOT EXISTS public.products (
  id TEXT PRIMARY KEY,
  sku TEXT NOT NULL UNIQUE,
  name TEXT NOT NULL,
  category TEXT NOT NULL CHECK (
    category IN ('Sembako', 'Minuman', 'Makanan Ringan', 'Bumbu Dapur', 'Kebersihan', 'Lainnya')
  ),
  unit TEXT NOT NULL,
  buy_price INTEGER NOT NULL CHECK (buy_price >= 0),
  sell_price INTEGER NOT NULL CHECK (sell_price >= 0),
  stock INTEGER NOT NULL DEFAULT 0 CHECK (stock >= 0),
  min_stock INTEGER NOT NULL DEFAULT 5 CHECK (min_stock >= 0),
  updated_at TIMESTAMPTZ NOT NULL DEFAULT now()
);

-- 4. Tabel Transaksi Penjualan (Header)
CREATE TABLE IF NOT EXISTS public.transactions (
  id TEXT PRIMARY KEY,
  invoice_number TEXT NOT NULL UNIQUE,
  created_at TIMESTAMPTZ NOT NULL DEFAULT now(),
  cashier_id TEXT NULL,
  cashier_name TEXT NOT NULL,
  payment_method TEXT NOT NULL CHECK (payment_method IN ('Tunai', 'QRIS', 'Transfer')),
  subtotal INTEGER NOT NULL CHECK (subtotal >= 0),
  item_discount_total INTEGER NOT NULL DEFAULT 0 CHECK (item_discount_total >= 0),
  discount INTEGER NOT NULL DEFAULT 0 CHECK (discount >= 0),
  total INTEGER NOT NULL CHECK (total >= 0),
  total_profit INTEGER NOT NULL,
  cash_paid INTEGER NOT NULL CHECK (cash_paid >= 0),
  change_amount INTEGER NOT NULL DEFAULT 0 CHECK (change_amount >= 0),
  status TEXT NOT NULL DEFAULT 'selesai' CHECK (status IN ('selesai', 'void')),
  voided_at TIMESTAMPTZ NULL,
  voided_by TEXT NULL,
  void_reason TEXT NULL
);

-- 5. Tabel Rincian Item per Transaksi
CREATE TABLE IF NOT EXISTS public.transaction_items (
  id BIGSERIAL PRIMARY KEY,
  transaction_id TEXT NOT NULL REFERENCES public.transactions(id) ON DELETE CASCADE,
  product_id TEXT NOT NULL,
  sku TEXT NOT NULL,
  name TEXT NOT NULL,
  unit TEXT NOT NULL,
  qty INTEGER NOT NULL CHECK (qty > 0),
  sell_price INTEGER NOT NULL CHECK (sell_price >= 0),
  buy_price INTEGER NOT NULL CHECK (buy_price >= 0),
  discount INTEGER NOT NULL DEFAULT 0 CHECK (discount >= 0),
  subtotal INTEGER NOT NULL CHECK (subtotal >= 0)
);

-- 6. Tabel Log Aktivitas / Audit (Khusus Admin)
CREATE TABLE IF NOT EXISTS public.activity_logs (
  id TEXT PRIMARY KEY,
  created_at TIMESTAMPTZ NOT NULL DEFAULT now(),
  actor_id TEXT NOT NULL,
  actor_username TEXT NOT NULL,
  actor_name TEXT NOT NULL,
  actor_role TEXT NOT NULL CHECK (actor_role IN ('admin', 'pegawai')),
  action TEXT NOT NULL,
  target_type TEXT NOT NULL CHECK (target_type IN ('product', 'transaction', 'user', 'settings', 'auth')),
  target_id TEXT NULL,
  target_name TEXT NOT NULL,
  detail TEXT NOT NULL
);

-- Indeks untuk query kasir, inventaris, laporan harian, dan log aktivitas yang cepat
CREATE INDEX IF NOT EXISTS idx_products_category ON public.products(category);
CREATE INDEX IF NOT EXISTS idx_products_stock ON public.products(stock);
CREATE INDEX IF NOT EXISTS idx_transactions_created_at ON public.transactions(created_at DESC);
CREATE INDEX IF NOT EXISTS idx_transactions_cashier_id ON public.transactions(cashier_id);
CREATE INDEX IF NOT EXISTS idx_transaction_items_tx_id ON public.transaction_items(transaction_id);
CREATE INDEX IF NOT EXISTS idx_activity_logs_created_at ON public.activity_logs(created_at DESC);
CREATE INDEX IF NOT EXISTS idx_activity_logs_actor_id ON public.activity_logs(actor_id);
CREATE INDEX IF NOT EXISTS idx_activity_logs_action ON public.activity_logs(action);

-- Aktifkan Row Level Security (RLS) pada semua tabel.
-- Tidak ada policy publik untuk role anon/authenticated agar akses hanya
-- dapat dilakukan melalui backend Express di Railway memakai service_role.
ALTER TABLE public.users ENABLE ROW LEVEL SECURITY;
ALTER TABLE public.store_settings ENABLE ROW LEVEL SECURITY;
ALTER TABLE public.products ENABLE ROW LEVEL SECURITY;
ALTER TABLE public.transactions ENABLE ROW LEVEL SECURITY;
ALTER TABLE public.transaction_items ENABLE ROW LEVEL SECURITY;
ALTER TABLE public.activity_logs ENABLE ROW LEVEL SECURITY;

-- =====================================================================
-- RPC Function 1: Checkout Transaksi Atomik (Lock Stok + Buat Struk)
-- =====================================================================
CREATE OR REPLACE FUNCTION public.pos_checkout_transaction(
  p_tx_id TEXT,
  p_date_prefix TEXT,
  p_cashier_id TEXT,
  p_cashier_name TEXT,
  p_payment_method TEXT,
  p_discount_type TEXT,
  p_discount_value NUMERIC,
  p_cash_paid INTEGER,
  p_items JSONB
)
RETURNS JSONB
LANGUAGE plpgsql
SECURITY DEFINER
SET search_path = public
AS $$
DECLARE
  v_item JSONB;
  v_product public.products%ROWTYPE;
  v_qty INTEGER;
  v_line_gross INTEGER;
  v_item_disc_type TEXT;
  v_item_disc_val NUMERIC;
  v_item_disc INTEGER;
  v_line_sub INTEGER;
  v_subtotal INTEGER := 0;
  v_item_disc_total INTEGER := 0;
  v_gross_profit INTEGER := 0;
  v_cart_disc INTEGER := 0;
  v_total INTEGER := 0;
  v_total_profit INTEGER := 0;
  v_change INTEGER := 0;
  v_cash_paid INTEGER := 0;
  v_prefix TEXT;
  v_seq INTEGER;
  v_invoice_number TEXT;
  v_now TIMESTAMPTZ := now();
  v_resolved_items JSONB := '[]'::JSONB;
BEGIN
  IF p_items IS NULL OR jsonb_typeof(p_items) <> 'array' OR jsonb_array_length(p_items) = 0 THEN
    RAISE EXCEPTION 'Keranjang belanja masih kosong.';
  END IF;

  IF p_payment_method NOT IN ('Tunai', 'QRIS', 'Transfer') THEN
    RAISE EXCEPTION 'Metode pembayaran tidak valid.';
  END IF;

  -- Lock & validasi setiap item secara atomik
  FOR v_item IN SELECT * FROM jsonb_array_elements(p_items)
  LOOP
    v_qty := floor(COALESCE((v_item->>'qty')::NUMERIC, 0))::INTEGER;
    IF v_qty <= 0 THEN
      RAISE EXCEPTION 'Jumlah item harus minimal 1.';
    END IF;

    SELECT * INTO v_product
    FROM public.products
    WHERE id = v_item->>'productId'
    FOR UPDATE;

    IF NOT FOUND THEN
      RAISE EXCEPTION 'Barang tidak ditemukan (%).', COALESCE(v_item->>'productId', '');
    END IF;

    IF v_product.stock < v_qty THEN
      RAISE EXCEPTION 'Stok "%" tidak mencukupi (tersisa %).', v_product.name, v_product.stock;
    END IF;

    v_line_gross := v_product.sell_price * v_qty;
    v_item_disc_type := CASE WHEN v_item->>'discountType' = 'pct' THEN 'pct' ELSE 'rp' END;
    v_item_disc_val := GREATEST(0, COALESCE((v_item->>'discountValue')::NUMERIC, 0));

    IF v_item_disc_type = 'pct' THEN
      v_item_disc := ROUND(v_line_gross * LEAST(100, v_item_disc_val) / 100.0)::INTEGER;
    ELSE
      v_item_disc := LEAST(v_line_gross, ROUND(v_item_disc_val)::INTEGER);
    END IF;
    v_item_disc := GREATEST(0, LEAST(v_line_gross, v_item_disc));
    v_line_sub := GREATEST(0, v_line_gross - v_item_disc);

    v_subtotal := v_subtotal + v_line_sub;
    v_item_disc_total := v_item_disc_total + v_item_disc;
    v_gross_profit := v_gross_profit + ((v_product.sell_price - v_product.buy_price) * v_qty - v_item_disc);

    UPDATE public.products
    SET stock = stock - v_qty,
        updated_at = v_now
    WHERE id = v_product.id;

    v_resolved_items := v_resolved_items || jsonb_build_array(
      jsonb_build_object(
        'productId', v_product.id,
        'sku', v_product.sku,
        'name', v_product.name,
        'unit', v_product.unit,
        'qty', v_qty,
        'sellPrice', v_product.sell_price,
        'buyPrice', v_product.buy_price,
        'discount', v_item_disc,
        'subtotal', v_line_sub
      )
    );
  END LOOP;

  -- Hitung diskon total belanja
  IF p_discount_type = 'pct' THEN
    v_cart_disc := ROUND(v_subtotal * LEAST(100, GREATEST(0, COALESCE(p_discount_value, 0))) / 100.0)::INTEGER;
  ELSE
    v_cart_disc := LEAST(v_subtotal, ROUND(GREATEST(0, COALESCE(p_discount_value, 0)))::INTEGER);
  END IF;
  v_cart_disc := GREATEST(0, LEAST(v_subtotal, v_cart_disc));

  v_total := GREATEST(0, v_subtotal - v_cart_disc);
  v_total_profit := v_gross_profit - v_cart_disc;

  IF p_payment_method = 'Tunai' THEN
    v_cash_paid := COALESCE(p_cash_paid, 0);
    IF v_cash_paid < v_total THEN
      RAISE EXCEPTION 'Uang tunai yang diterima kurang dari total belanja.';
    END IF;
    v_change := v_cash_paid - v_total;
  ELSE
    v_cash_paid := v_total;
    v_change := 0;
  END IF;

  -- Generate nomor struk berurutan secara aman dengan advisory lock harian
  v_prefix := 'INV-' || p_date_prefix || '-';
  PERFORM pg_advisory_xact_lock(hashtext(v_prefix));

  SELECT COALESCE(MAX(NULLIF(split_part(invoice_number, '-', 3), '')::INTEGER), 0) + 1
  INTO v_seq
  FROM public.transactions
  WHERE invoice_number LIKE v_prefix || '%'
    AND invoice_number ~ ('^' || v_prefix || '[0-9]+$');

  v_invoice_number := v_prefix || lpad(v_seq::TEXT, 4, '0');

  INSERT INTO public.transactions (
    id, invoice_number, created_at, cashier_id, cashier_name,
    payment_method, subtotal, item_discount_total, discount, total,
    total_profit, cash_paid, change_amount, status
  ) VALUES (
    p_tx_id, v_invoice_number, v_now, NULLIF(p_cashier_id, ''), p_cashier_name,
    p_payment_method, v_subtotal, v_item_disc_total, v_cart_disc, v_total,
    v_total_profit, v_cash_paid, v_change, 'selesai'
  );

  INSERT INTO public.transaction_items (
    transaction_id, product_id, sku, name, unit, qty, sell_price, buy_price, discount, subtotal
  )
  SELECT
    p_tx_id,
    item->>'productId',
    item->>'sku',
    item->>'name',
    item->>'unit',
    (item->>'qty')::INTEGER,
    (item->>'sellPrice')::INTEGER,
    (item->>'buyPrice')::INTEGER,
    (item->>'discount')::INTEGER,
    (item->>'subtotal')::INTEGER
  FROM jsonb_array_elements(v_resolved_items) AS item;

  RETURN jsonb_build_object(
    'id', p_tx_id,
    'invoiceNumber', v_invoice_number,
    'createdAt', v_now,
    'cashierId', NULLIF(p_cashier_id, ''),
    'cashierName', p_cashier_name,
    'paymentMethod', p_payment_method,
    'subtotal', v_subtotal,
    'itemDiscountTotal', v_item_disc_total,
    'discount', v_cart_disc,
    'total', v_total,
    'totalProfit', v_total_profit,
    'cashPaid', v_cash_paid,
    'changeAmount', v_change,
    'status', 'selesai',
    'items', v_resolved_items
  );
END;
$$;

-- =====================================================================
-- RPC Function 2: Void Transaksi Atomik (Kembalikan Stok Otomatis)
-- =====================================================================
CREATE OR REPLACE FUNCTION public.pos_void_transaction(
  p_tx_id TEXT,
  p_acting_user_id TEXT,
  p_acting_user_name TEXT,
  p_acting_role TEXT,
  p_today_key TEXT,
  p_timezone TEXT,
  p_reason TEXT
)
RETURNS JSONB
LANGUAGE plpgsql
SECURITY DEFINER
SET search_path = public
AS $$
DECLARE
  v_tx public.transactions%ROWTYPE;
  v_item RECORD;
  v_tx_date_key TEXT;
  v_is_owner BOOLEAN;
  v_now TIMESTAMPTZ := now();
  v_items_json JSONB;
BEGIN
  SELECT * INTO v_tx
  FROM public.transactions
  WHERE id = p_tx_id
  FOR UPDATE;

  IF NOT FOUND THEN
    RAISE EXCEPTION 'Transaksi tidak ditemukan.';
  END IF;

  IF v_tx.status = 'void' THEN
    RAISE EXCEPTION 'Transaksi ini sudah dibatalkan (void) sebelumnya.';
  END IF;

  v_tx_date_key := to_char(v_tx.created_at AT TIME ZONE COALESCE(NULLIF(p_timezone, ''), 'Asia/Jakarta'), 'YYYY-MM-DD');
  IF v_tx_date_key <> p_today_key THEN
    RAISE EXCEPTION 'Hanya transaksi hari ini yang dapat dibatalkan (void).';
  END IF;

  IF v_tx.cashier_id IS NOT NULL AND v_tx.cashier_id <> '' THEN
    v_is_owner := (v_tx.cashier_id = p_acting_user_id);
  ELSE
    v_is_owner := (lower(trim(v_tx.cashier_name)) = lower(trim(p_acting_user_name)));
  END IF;

  IF p_acting_role <> 'admin' AND NOT v_is_owner THEN
    RAISE EXCEPTION 'Anda hanya dapat membatalkan transaksi yang Anda buat sendiri.';
  END IF;

  FOR v_item IN
    SELECT product_id, qty
    FROM public.transaction_items
    WHERE transaction_id = p_tx_id
  LOOP
    UPDATE public.products
    SET stock = stock + v_item.qty,
        updated_at = v_now
    WHERE id = v_item.product_id;
  END LOOP;

  UPDATE public.transactions
  SET status = 'void',
      voided_at = v_now,
      voided_by = p_acting_user_name,
      void_reason = COALESCE(NULLIF(trim(p_reason), ''), 'Dibatalkan kasir')
  WHERE id = p_tx_id
  RETURNING * INTO v_tx;

  SELECT COALESCE(jsonb_agg(
    jsonb_build_object(
      'productId', ti.product_id,
      'sku', ti.sku,
      'name', ti.name,
      'unit', ti.unit,
      'qty', ti.qty,
      'sellPrice', ti.sell_price,
      'buyPrice', ti.buy_price,
      'discount', ti.discount,
      'subtotal', ti.subtotal
    )
    ORDER BY ti.id
  ), '[]'::JSONB)
  INTO v_items_json
  FROM public.transaction_items ti
  WHERE ti.transaction_id = p_tx_id;

  RETURN jsonb_build_object(
    'id', v_tx.id,
    'invoiceNumber', v_tx.invoice_number,
    'createdAt', v_tx.created_at,
    'cashierId', v_tx.cashier_id,
    'cashierName', v_tx.cashier_name,
    'paymentMethod', v_tx.payment_method,
    'subtotal', v_tx.subtotal,
    'itemDiscountTotal', v_tx.item_discount_total,
    'discount', v_tx.discount,
    'total', v_tx.total,
    'totalProfit', v_tx.total_profit,
    'cashPaid', v_tx.cash_paid,
    'changeAmount', v_tx.change_amount,
    'status', v_tx.status,
    'voidedAt', v_tx.voided_at,
    'voidedBy', v_tx.voided_by,
    'voidReason', v_tx.void_reason,
    'items', v_items_json
  );
END;
$$;

-- =====================================================================
-- Seed Data Awal (Pengaturan Toko & Produk Contoh Kasir Ilham)
-- =====================================================================
INSERT INTO public.store_settings (id, store_name, address, phone, cashier_name, receipt_footer, purchase_discount)
VALUES (
  1,
  'Kasir Ilham',
  'Jl. Merdeka No. 18, Kel. Sukamaju',
  '0812-3456-7890',
  'Ibu Sari',
  'Terima kasih! Barang yang sudah dibeli tidak dapat ditukar.',
  '{"enabled": true, "tiers": [{"id": "tier-100k", "minPurchase": 100000, "discountPct": 2}]}'::jsonb
)
ON CONFLICT (id) DO NOTHING;

INSERT INTO public.products (id, sku, name, category, unit, buy_price, sell_price, stock, min_stock)
VALUES
  ('prd-01', 'BRS-001', 'Beras Ramos Setra 5 kg', 'Sembako', 'sak', 64000, 72000, 18, 5),
  ('prd-02', 'MYK-001', 'Minyak Goreng Tropical 2 L', 'Sembako', 'pouch', 33000, 37500, 24, 6),
  ('prd-03', 'GLP-001', 'Gula Pasir Gulaku 1 kg', 'Sembako', 'kg', 15000, 17500, 30, 8),
  ('prd-04', 'TLR-001', 'Telur Ayam Negeri 1 kg', 'Sembako', 'kg', 25500, 29000, 12, 5),
  ('prd-05', 'MIE-001', 'Indomie Goreng Original', 'Sembako', 'pcs', 2700, 3500, 72, 20),
  ('prd-06', 'MIE-002', 'Indomie Soto Mie', 'Sembako', 'pcs', 2600, 3300, 48, 15),
  ('prd-07', 'TPG-001', 'Tepung Terigu Segitiga Biru 1 kg', 'Sembako', 'kg', 11000, 13000, 15, 5),
  ('prd-08', 'AIR-001', 'Aqua Air Mineral 600 ml', 'Minuman', 'botol', 2500, 4000, 40, 12),
  ('prd-09', 'TEH-001', 'Teh Pucuk Harum 350 ml', 'Minuman', 'botol', 2800, 4000, 36, 12),
  ('prd-10', 'KPI-001', 'Kopi Kapal Api Special Mix (Renceng)', 'Minuman', 'renceng', 12500, 15000, 14, 5),
  ('prd-11', 'SUS-001', 'Susu Kental Manis Frisian Flag 370 g', 'Minuman', 'kaleng', 10500, 12500, 4, 5),
  ('prd-12', 'SNK-001', 'Chitato Sapi Panggang 68 g', 'Makanan Ringan', 'pcs', 8500, 11000, 16, 5),
  ('prd-13', 'SNK-002', 'Biskuit Roma Kelapa 300 g', 'Makanan Ringan', 'pcs', 8000, 10000, 19, 5),
  ('prd-14', 'BMB-001', 'Kecap Manis Bango 520 ml', 'Bumbu Dapur', 'pouch', 19500, 23000, 10, 4),
  ('prd-15', 'BMB-002', 'Garam Dapur Dolpin 500 g', 'Bumbu Dapur', 'pcs', 3500, 5000, 22, 6),
  ('prd-16', 'BMB-003', 'Saus Sambal ABC 335 ml', 'Bumbu Dapur', 'botol', 13000, 16000, 3, 5),
  ('prd-17', 'KBR-001', 'Sabun Cuci Piring Sunlight 650 ml', 'Kebersihan', 'pouch', 11500, 14000, 20, 5),
  ('prd-18', 'KBR-002', 'Detergen Rinso Anti Noda 770 g', 'Kebersihan', 'pcs', 17500, 21000, 0, 5)
ON CONFLICT (id) DO NOTHING;
