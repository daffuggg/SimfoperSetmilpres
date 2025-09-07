-- Simple schema without triggers for easier setup
-- Run this first, then triggers separately

-- Database: `sistem_personel_tni_polri`

-- Struktur dari tabel `users` (create first - no dependencies)
CREATE TABLE IF NOT EXISTS `users` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `username` varchar(50) NOT NULL,
  `password` varchar(255) NOT NULL,
  `role` enum('admin','user') NOT NULL DEFAULT 'user',
  `full_name` varchar(100) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `created_by` int(11) DEFAULT NULL,
  `last_login` timestamp NULL DEFAULT NULL,
  `is_active` tinyint(1) DEFAULT 1,
  PRIMARY KEY (`id`),
  UNIQUE KEY `username` (`username`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Struktur dari tabel `personnel`
CREATE TABLE IF NOT EXISTS `personnel` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) DEFAULT NULL,
  `foto` varchar(255) DEFAULT NULL,
  `nrp` varchar(50) NOT NULL,
  `nama` varchar(100) NOT NULL,
  `pangkat` varchar(50) DEFAULT NULL,
  `korp` varchar(50) DEFAULT NULL,
  `sumber_masuk_tni` varchar(100) DEFAULT NULL,
  `tmt_masuk_tni` date DEFAULT NULL,
  `jabatan_setneg` varchar(100) DEFAULT NULL,
  `jabatan_satuan` varchar(100) DEFAULT NULL,
  `matra` enum('TNI AD','TNI AU','TNI AL','POLRI') DEFAULT NULL,
  `tmt_kep_tni` date DEFAULT NULL,
  `nomor_kep_tni` varchar(100) DEFAULT NULL,
  `tmt_kep_men` date DEFAULT NULL,
  `nomor_kep_men` varchar(100) DEFAULT NULL,
  `tanggal_lahir` date DEFAULT NULL,
  `umur` int(11) DEFAULT NULL,
  `jenis_kelamin` enum('Laki-laki','Perempuan') DEFAULT NULL,
  `satker` varchar(100) DEFAULT NULL,
  `riil_tempat_dinas` varchar(100) DEFAULT NULL,
  `pendidikan_umum` varchar(50) DEFAULT NULL,
  `jurusan` varchar(100) DEFAULT NULL,
  `status_kawin` varchar(30) DEFAULT NULL,
  `uk_topi` varchar(10) DEFAULT NULL,
  `uk_kemeja_pdh` varchar(10) DEFAULT NULL,
  `uk_celana_pdh` varchar(10) DEFAULT NULL,
  `uk_kaos_olahraga` varchar(10) DEFAULT NULL,
  `uk_pdl` varchar(10) DEFAULT NULL,
  `uk_kaos_pdl` varchar(10) DEFAULT NULL,
  `uk_sepatu` varchar(10) DEFAULT NULL,
  `status_kepegawaian` enum('Aktif','Nonaktif') DEFAULT 'Aktif',
  `status_data` enum('approved','pending','rejected') DEFAULT 'pending',
  `admin_comment` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `approved_by` int(11) DEFAULT NULL,
  `approved_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `nrp` (`nrp`),
  UNIQUE KEY `user_id` (`user_id`),
  KEY `approved_by` (`approved_by`),
  KEY `idx_personnel_nama` (`nama`),
  KEY `idx_personnel_nrp` (`nrp`),
  KEY `idx_personnel_matra` (`matra`),
  KEY `idx_personnel_status` (`status_kepegawaian`),
  KEY `idx_personnel_birthday` (`tanggal_lahir`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Struktur dari tabel `activity_log`
CREATE TABLE IF NOT EXISTS `activity_log` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) DEFAULT NULL,
  `personnel_id` int(11) DEFAULT NULL,
  `action` varchar(50) NOT NULL,
  `description` text DEFAULT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `user_agent` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `personnel_id` (`personnel_id`),
  KEY `idx_activity_date` (`created_at`),
  KEY `idx_activity_user` (`user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Struktur dari tabel `personnel_documents`
CREATE TABLE IF NOT EXISTS `personnel_documents` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `personnel_id` int(11) NOT NULL,
  `document_type` varchar(50) NOT NULL,
  `file_name` varchar(255) NOT NULL,
  `file_path` varchar(500) NOT NULL,
  `file_size` int(11) DEFAULT NULL,
  `uploaded_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_personnel_docs` (`personnel_id`,`document_type`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Struktur dari tabel `update_history`
CREATE TABLE IF NOT EXISTS `update_history` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `personnel_id` int(11) NOT NULL,
  `field_name` varchar(50) DEFAULT NULL,
  `old_value` text DEFAULT NULL,
  `new_value` text DEFAULT NULL,
  `updated_by` int(11) DEFAULT NULL,
  `status` enum('pending','approved','rejected') DEFAULT 'pending',
  `admin_comment` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `processed_at` timestamp NULL DEFAULT NULL,
  `processed_by` int(11) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `personnel_id` (`personnel_id`),
  KEY `updated_by` (`updated_by`),
  KEY `processed_by` (`processed_by`),
  KEY `idx_update_status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Struktur dari tabel `dashboard_stats`
CREATE TABLE IF NOT EXISTS `dashboard_stats` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `stat_date` date DEFAULT NULL,
  `total_personnel` int(11) DEFAULT 0,
  `total_tni` int(11) DEFAULT 0,
  `total_tni_ad` int(11) DEFAULT 0,
  `total_tni_au` int(11) DEFAULT 0,
  `total_tni_al` int(11) DEFAULT 0,
  `total_polri` int(11) DEFAULT 0,
  `total_active` int(11) DEFAULT 0,
  `total_inactive` int(11) DEFAULT 0,
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `stat_date` (`stat_date`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
