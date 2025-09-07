-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Waktu pembuatan: 11 Agu 2025 pada 06.22
-- Versi server: 10.4.28-MariaDB
-- Versi PHP: 8.2.4

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `sistem_personel_tni_polri`
--

-- --------------------------------------------------------

--
-- Struktur dari tabel `activity_log`
--

CREATE TABLE `activity_log` (
  `id` int(11) NOT NULL,
  `user_id` int(11) DEFAULT NULL,
  `personnel_id` int(11) DEFAULT NULL,
  `action` varchar(50) NOT NULL,
  `description` text DEFAULT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `user_agent` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `dashboard_stats`
--

CREATE TABLE `dashboard_stats` (
  `id` int(11) NOT NULL,
  `stat_date` date DEFAULT NULL,
  `total_personnel` int(11) DEFAULT 0,
  `total_tni` int(11) DEFAULT 0,
  `total_tni_ad` int(11) DEFAULT 0,
  `total_tni_au` int(11) DEFAULT 0,
  `total_tni_al` int(11) DEFAULT 0,
  `total_polri` int(11) DEFAULT 0,
  `total_active` int(11) DEFAULT 0,
  `total_inactive` int(11) DEFAULT 0,
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `personnel`
--

CREATE TABLE `personnel` (
  `id` int(11) NOT NULL,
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
  `approved_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Trigger `personnel`
--
DELIMITER $$
CREATE TRIGGER `calculate_age_before_insert` BEFORE INSERT ON `personnel` FOR EACH ROW BEGIN
    IF NEW.tanggal_lahir IS NOT NULL THEN
        SET NEW.umur = TIMESTAMPDIFF(YEAR, NEW.tanggal_lahir, CURDATE());
    END IF;
END
$$
DELIMITER ;
DELIMITER $$
CREATE TRIGGER `calculate_age_before_update` BEFORE UPDATE ON `personnel` FOR EACH ROW BEGIN
    IF NEW.tanggal_lahir IS NOT NULL THEN
        SET NEW.umur = TIMESTAMPDIFF(YEAR, NEW.tanggal_lahir, CURDATE());
    END IF;
END
$$
DELIMITER ;

-- --------------------------------------------------------

--
-- Struktur dari tabel `personnel_documents`
--

CREATE TABLE `personnel_documents` (
  `id` int(11) NOT NULL,
  `personnel_id` int(11) NOT NULL,
  `document_type` varchar(50) NOT NULL,
  `file_name` varchar(255) NOT NULL,
  `file_path` varchar(500) NOT NULL,
  `file_size` int(11) DEFAULT NULL,
  `uploaded_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `update_history`
--

CREATE TABLE `update_history` (
  `id` int(11) NOT NULL,
  `personnel_id` int(11) NOT NULL,
  `field_name` varchar(50) DEFAULT NULL,
  `old_value` text DEFAULT NULL,
  `new_value` text DEFAULT NULL,
  `updated_by` int(11) DEFAULT NULL,
  `status` enum('pending','approved','rejected') DEFAULT 'pending',
  `admin_comment` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `processed_at` timestamp NULL DEFAULT NULL,
  `processed_by` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `username` varchar(50) NOT NULL,
  `password` varchar(255) NOT NULL,
  `role` enum('admin','user') NOT NULL DEFAULT 'user',
  `full_name` varchar(100) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `created_by` int(11) DEFAULT NULL,
  `last_login` timestamp NULL DEFAULT NULL,
  `is_active` tinyint(1) DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Struktur untuk view `upcoming_birthdays`
--
CREATE ALGORITHM=UNDEFINED DEFINER=`root`@`localhost` SQL SECURITY DEFINER VIEW `upcoming_birthdays` AS 
SELECT 
    `personnel`.`id` AS `id`, 
    `personnel`.`nama` AS `nama`, 
    `personnel`.`pangkat` AS `pangkat`, 
    `personnel`.`matra` AS `matra`, 
    `personnel`.`tanggal_lahir` AS `tanggal_lahir`, 
    to_days(cast(concat(year(curdate()),'-',month(`personnel`.`tanggal_lahir`),'-',dayofmonth(`personnel`.`tanggal_lahir`)) as date)) - to_days(curdate()) AS `days_until_birthday` 
FROM `personnel` 
WHERE `personnel`.`status_kepegawaian` = 'Aktif' 
AND to_days(cast(concat(year(curdate()),'-',month(`personnel`.`tanggal_lahir`),'-',dayofmonth(`personnel`.`tanggal_lahir`)) as date)) - to_days(curdate()) between 0 and 5 
ORDER BY to_days(cast(concat(year(curdate()),'-',month(`personnel`.`tanggal_lahir`),'-',dayofmonth(`personnel`.`tanggal_lahir`)) as date)) - to_days(curdate()) ASC;

--
-- Indexes for dumped tables
--

--
-- Indeks untuk tabel `activity_log`
--
ALTER TABLE `activity_log`
  ADD PRIMARY KEY (`id`),
  ADD KEY `personnel_id` (`personnel_id`),
  ADD KEY `idx_activity_date` (`created_at`),
  ADD KEY `idx_activity_user` (`user_id`);

--
-- Indeks untuk tabel `dashboard_stats`
--
ALTER TABLE `dashboard_stats`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `stat_date` (`stat_date`);

--
-- Indeks untuk tabel `personnel`
--
ALTER TABLE `personnel`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `nrp` (`nrp`),
  ADD UNIQUE KEY `user_id` (`user_id`),
  ADD KEY `approved_by` (`approved_by`),
  ADD KEY `idx_personnel_nama` (`nama`),
  ADD KEY `idx_personnel_nrp` (`nrp`),
  ADD KEY `idx_personnel_matra` (`matra`),
  ADD KEY `idx_personnel_status` (`status_kepegawaian`),
  ADD KEY `idx_personnel_birthday` (`tanggal_lahir`);

--
-- Indeks untuk tabel `personnel_documents`
--
ALTER TABLE `personnel_documents`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_personnel_docs` (`personnel_id`,`document_type`);

--
-- Indeks untuk tabel `update_history`
--
ALTER TABLE `update_history`
  ADD PRIMARY KEY (`id`),
  ADD KEY `personnel_id` (`personnel_id`),
  ADD KEY `updated_by` (`updated_by`),
  ADD KEY `processed_by` (`processed_by`),
  ADD KEY `idx_update_status` (`status`);

--
-- Indeks untuk tabel `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `username` (`username`),
  ADD KEY `created_by` (`created_by`);

--
-- AUTO_INCREMENT untuk tabel yang dibuang
--

--
-- AUTO_INCREMENT untuk tabel `activity_log`
--
ALTER TABLE `activity_log`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `dashboard_stats`
--
ALTER TABLE `dashboard_stats`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `personnel`
--
ALTER TABLE `personnel`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `personnel_documents`
--
ALTER TABLE `personnel_documents`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `update_history`
--
ALTER TABLE `update_history`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- Ketidakleluasaan untuk tabel pelimpahan (Dumped Tables)
--

--
-- Ketidakleluasaan untuk tabel `activity_log`
--
ALTER TABLE `activity_log`
  ADD CONSTRAINT `activity_log_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`),
  ADD CONSTRAINT `activity_log_ibfk_2` FOREIGN KEY (`personnel_id`) REFERENCES `personnel` (`id`);

--
-- Ketidakleluasaan untuk tabel `personnel`
--
ALTER TABLE `personnel`
  ADD CONSTRAINT `personnel_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`),
  ADD CONSTRAINT `personnel_ibfk_2` FOREIGN KEY (`approved_by`) REFERENCES `users` (`id`);

--
-- Ketidakleluasaan untuk tabel `personnel_documents`
--
ALTER TABLE `personnel_documents`
  ADD CONSTRAINT `personnel_documents_ibfk_1` FOREIGN KEY (`personnel_id`) REFERENCES `personnel` (`id`) ON DELETE CASCADE;

--
-- Ketidakleluasaan untuk tabel `update_history`
--
ALTER TABLE `update_history`
  ADD CONSTRAINT `update_history_ibfk_1` FOREIGN KEY (`personnel_id`) REFERENCES `personnel` (`id`),
  ADD CONSTRAINT `update_history_ibfk_2` FOREIGN KEY (`updated_by`) REFERENCES `users` (`id`),
  ADD CONSTRAINT `update_history_ibfk_3` FOREIGN KEY (`processed_by`) REFERENCES `users` (`id`);

--
-- Ketidakleluasaan untuk tabel `users`
--
ALTER TABLE `users`
  ADD CONSTRAINT `users_ibfk_1` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`);

COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
