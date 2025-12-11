-- File: add_columns_personnel.sql
-- Menambahkan kolom baru ke tabel personnel

-- Kolom agama (varchar 25)
ALTER TABLE `personnel` ADD COLUMN `agama` varchar(25) DEFAULT NULL AFTER `status_kawin`;

-- Kolom alamat (varchar 255)
ALTER TABLE `personnel` ADD COLUMN `alamat` varchar(255) DEFAULT NULL AFTER `agama`;

-- Kolom no_telp (INT)
-- Catatan: Lebih baik menggunakan VARCHAR untuk nomor telepon karena:
-- 1. Nomor telepon bisa diawali dengan '0'
-- 2. Bisa berisi karakter '+' untuk kode negara
-- 3. Tipe INT memiliki batasan nilai yang mungkin tidak cukup untuk nomor telepon panjang
ALTER TABLE `personnel` ADD COLUMN `no_telp` varchar(20) DEFAULT NULL AFTER `alamat`;

-- Kolom email (varchar 100)
ALTER TABLE `personnel` ADD COLUMN `email` varchar(100) DEFAULT NULL AFTER `no_telp`;

-- Indexing untuk kolom email (opsional, untuk performa jika pencarian berdasarkan email sering dilakukan)
CREATE INDEX `idx_personnel_email` ON `personnel`(`email`);