-- =====================================================================
-- Skema Database MySQL / MariaDB (phpMyAdmin / XAMPP / Laragon)
-- Cara pakai:
-- 1. Buka http://localhost/phpmyadmin
-- 2. Buat database baru bernama: kasir_kelontong (atau pilih tab SQL)
-- 3. Import / jalankan seluruh skrip ini
-- =====================================================================

CREATE DATABASE IF NOT EXISTS `kasir_kelontong`
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE `kasir_kelontong`;

-- 1. Tabel Akun Pengguna (Admin)
CREATE TABLE IF NOT EXISTS `users` (
  `id` VARCHAR(64) NOT NULL PRIMARY KEY,
  `username` VARCHAR(64) NOT NULL UNIQUE,
  `full_name` VARCHAR(120) NOT NULL,
  `role` ENUM('admin', 'pegawai') NOT NULL DEFAULT 'admin',
  `password_hash` VARCHAR(255) NOT NULL,
  `active` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 2. Tabel Pengaturan Toko & Struk (id = 1)
CREATE TABLE IF NOT EXISTS `store_settings` (
  `id` INT NOT NULL PRIMARY KEY,
  `store_name` VARCHAR(160) NOT NULL,
  `address` VARCHAR(255) NOT NULL,
  `phone` VARCHAR(64) NOT NULL,
  `cashier_name` VARCHAR(120) NOT NULL,
  `receipt_footer` VARCHAR(255) NOT NULL,
  `purchase_discount` TEXT NULL,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 3. Tabel Produk / Inventaris Toko
CREATE TABLE IF NOT EXISTS `products` (
  `id` VARCHAR(64) NOT NULL PRIMARY KEY,
  `sku` VARCHAR(64) NOT NULL UNIQUE,
  `name` VARCHAR(180) NOT NULL,
  `category` ENUM('Sembako', 'Minuman', 'Makanan Ringan', 'Bumbu Dapur', 'Kebersihan', 'Lainnya') NOT NULL DEFAULT 'Sembako',
  `unit` VARCHAR(40) NOT NULL,
  `buy_price` INT NOT NULL DEFAULT 0,
  `sell_price` INT NOT NULL DEFAULT 0,
  `stock` INT NOT NULL DEFAULT 0,
  `min_stock` INT NOT NULL DEFAULT 5,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  INDEX `idx_products_category` (`category`),
  INDEX `idx_products_stock` (`stock`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 4. Tabel Transaksi Penjualan (Header)
CREATE TABLE IF NOT EXISTS `transactions` (
  `id` VARCHAR(64) NOT NULL PRIMARY KEY,
  `invoice_number` VARCHAR(64) NOT NULL UNIQUE,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `cashier_id` VARCHAR(64) NULL,
  `cashier_name` VARCHAR(120) NOT NULL,
  `payment_method` ENUM('Tunai', 'QRIS', 'Transfer') NOT NULL DEFAULT 'Tunai',
  `subtotal` INT NOT NULL DEFAULT 0,
  `item_discount_total` INT NOT NULL DEFAULT 0,
  `discount` INT NOT NULL DEFAULT 0,
  `total` INT NOT NULL DEFAULT 0,
  `total_profit` INT NOT NULL DEFAULT 0,
  `cash_paid` INT NOT NULL DEFAULT 0,
  `change_amount` INT NOT NULL DEFAULT 0,
  `status` ENUM('selesai', 'void') NOT NULL DEFAULT 'selesai',
  `voided_at` DATETIME NULL,
  `voided_by` VARCHAR(120) NULL,
  `void_reason` VARCHAR(255) NULL,
  INDEX `idx_transactions_created_at` (`created_at`),
  INDEX `idx_transactions_cashier_id` (`cashier_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 5. Tabel Rincian Item per Transaksi
CREATE TABLE IF NOT EXISTS `transaction_items` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  `transaction_id` VARCHAR(64) NOT NULL,
  `product_id` VARCHAR(64) NOT NULL,
  `sku` VARCHAR(64) NOT NULL,
  `name` VARCHAR(180) NOT NULL,
  `unit` VARCHAR(40) NOT NULL,
  `qty` INT NOT NULL,
  `sell_price` INT NOT NULL,
  `buy_price` INT NOT NULL,
  `discount` INT NOT NULL DEFAULT 0,
  `subtotal` INT NOT NULL,
  INDEX `idx_tx_items_tx_id` (`transaction_id`),
  CONSTRAINT `fk_tx_items_transaction`
    FOREIGN KEY (`transaction_id`) REFERENCES `transactions` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 6. Tabel Log Aktivitas / Audit
CREATE TABLE IF NOT EXISTS `activity_logs` (
  `id` VARCHAR(64) NOT NULL PRIMARY KEY,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `actor_id` VARCHAR(64) NOT NULL,
  `actor_username` VARCHAR(64) NOT NULL,
  `actor_name` VARCHAR(120) NOT NULL,
  `actor_role` ENUM('admin', 'pegawai') NOT NULL DEFAULT 'admin',
  `action` VARCHAR(64) NOT NULL,
  `target_type` ENUM('product', 'transaction', 'user', 'settings', 'auth') NOT NULL,
  `target_id` VARCHAR(64) NULL,
  `target_name` VARCHAR(180) NOT NULL,
  `detail` TEXT NOT NULL,
  INDEX `idx_activity_created_at` (`created_at`),
  INDEX `idx_activity_actor_id` (`actor_id`),
  INDEX `idx_activity_action` (`action`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Seed Data Awal Pengaturan Toko & Produk Kasir Ilham
INSERT IGNORE INTO `store_settings` (`id`, `store_name`, `address`, `phone`, `cashier_name`, `receipt_footer`, `purchase_discount`)
VALUES (
  1,
  'Kasir Ilham',
  'Jl. Merdeka No. 18, Kel. Sukamaju',
  '0812-3456-7890',
  'Ibu Sari',
  'Terima kasih! Barang yang sudah dibeli tidak dapat ditukar.',
  '{"enabled":true,"tiers":[{"id":"tier-100k","minPurchase":100000,"discountPct":2}]}'
);

INSERT IGNORE INTO `products` (`id`, `sku`, `name`, `category`, `unit`, `buy_price`, `sell_price`, `stock`, `min_stock`)
VALUES
  ('prd-01', 'BRS-001', 'Beras Ramos Setra 5 kg', 'Sembako', 'sak', 64000, 72000, 18, 5),
  ('prd-02', 'MYK-001', 'Minyak Goreng Tropical 2 L', 'Sembako', 'pouch', 33000, 37500, 24, 6),
  ('prd-03', 'GLP-001', 'Gula Pasir Gulaku 1 kg', 'Sembako', 'kg', 15000, 17500, 30, 8),
  ('prd-04', 'TLR-001', 'Telur Ayam Negeri 1 kg', 'Sembako', 'kg', 25500, 29000, 12, 5),
  ('prd-05', 'MIE-001', 'Indomie Goreng Original', 'Sembako', 'pcs', 2700, 3500, 85, 20),
  ('prd-06', 'MIE-002', 'Indomie Soto Mie', 'Sembako', 'pcs', 2600, 3300, 48, 15),
  ('prd-07', 'TPG-001', 'Tepung Terigu Segitiga Biru 1 kg', 'Sembako', 'kg', 11000, 13000, 16, 5),
  ('prd-08', 'AIR-001', 'Aqua Air Mineral 600 ml', 'Minuman', 'botol', 2500, 4000, 45, 12),
  ('prd-09', 'TEH-001', 'Teh Pucuk Harum 350 ml', 'Minuman', 'botol', 2800, 4000, 32, 10),
  ('prd-10', 'KPI-001', 'Kopi Kapal Api Special Mix (Renceng)', 'Minuman', 'renceng', 12500, 15000, 14, 4),
  ('prd-11', 'SUS-001', 'Susu Kental Manis Frisian Flag 370 g', 'Minuman', 'kaleng', 10500, 12500, 4, 6),
  ('prd-12', 'SNK-001', 'Chitato Sapi Panggang 68 g', 'Makanan Ringan', 'pcs', 8500, 11000, 19, 5),
  ('prd-13', 'SNK-002', 'Biskuit Roma Kelapa 300 g', 'Makanan Ringan', 'pcs', 8000, 10000, 15, 5),
  ('prd-14', 'BMB-001', 'Kecap Manis Bango 520 ml', 'Bumbu Dapur', 'pouch', 19500, 23000, 14, 4),
  ('prd-15', 'BMB-002', 'Garam Halus Cap Kapal 250 g', 'Bumbu Dapur', 'pcs', 2000, 3000, 28, 8),
  ('prd-16', 'BMB-003', 'Saus Sambal ABC 335 ml', 'Bumbu Dapur', 'botol', 13000, 16000, 3, 5),
  ('prd-17', 'KBR-001', 'Sabun Cuci Piring Sunlight 650 ml', 'Kebersihan', 'pouch', 11500, 14000, 20, 5),
  ('prd-18', 'KBR-002', 'Detergen Rinso Anti Noda 770 g', 'Kebersihan', 'pcs', 17500, 21000, 0, 5);
