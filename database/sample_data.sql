-- Sample data untuk testing sistem
-- Insert sample users
INSERT INTO `users` (`username`, `password`, `role`, `full_name`, `is_active`) VALUES
('admin', '$2y$10$KC.btKQpwMSI34gF3jdlROx.Lrp4ByN5u.H9SDSmvJ9BieVZ/4xl2', 'admin', 'Administrator', 1),
('user', '$2y$10$/3ADIOBhkMhra1zBzbW7eukWXhGHIAtnjfPAxgj/7ojA0v8s01M.e', 'user', 'User Test', 1),
('budisantoso', '$2y$10$7tymXpLKTMH.8YwcOjkE1uPIuh1sA.Zjg57E/h9cosRwHRfq4EyAq', 'user', 'Serda Budi Santoso', 1),
('saridewi', '$2y$10$H7.eEbkaLlbb10HRxMctrOTC9iwXF8zyKIj/5Axb.GL8uZ/g078bS', 'user', 'Kopda Sari Dewi', 1);

-- Default passwords:
-- admin: admin123
-- user: user123
-- budisantoso: budi123
-- saridewi: sari123

-- Insert sample personnel data
INSERT INTO `personnel` (
    `user_id`, `nrp`, `nama`, `pangkat`, `korp`, `sumber_masuk_tni`, `tmt_masuk_tni`,
    `jabatan_setneg`, `jabatan_satuan`, `matra`, `tmt_kep_tni`, `nomor_kep_tni`,
    `tmt_kep_men`, `nomor_kep_men`, `tanggal_lahir`, `jenis_kelamin`, `satker`,
    `riil_tempat_dinas`, `pendidikan_umum`, `jurusan`, `status_kawin`,
    `uk_topi`, `uk_kemeja_pdh`, `uk_celana_pdh`, `uk_kaos_olahraga`, `uk_pdl`,
    `uk_kaos_pdl`, `uk_sepatu`, `status_kepegawaian`, `status_data`
) VALUES
(
    3, 'TNI001', 'Serda Budi Santoso', 'Serda', 'INF', 'Akmil', '2015-01-15',
    'Staff Protokol', 'Komandan Regu', 'TNI AD', '2015-01-15', 'KEP-001/2015',
    '2020-06-01', 'KEP-MEN-001/2020', '1992-05-20', 'Laki-laki', 'Kemensetneg',
    'Jakarta Pusat', 'SMA', 'IPA', 'Menikah',
    'M', 'M', '32', 'L', 'M', 'L', '42', 'Aktif', 'approved'
),
(
    4, 'TNI002', 'Kopda Sari Dewi', 'Kopda', 'ARM', 'Bintara', '2018-03-10',
    'Staff Administrasi', 'Operator', 'TNI AD', '2018-03-10', 'KEP-002/2018',
    '2022-01-15', 'KEP-MEN-002/2022', '1995-08-12', 'Perempuan', 'Kemensetneg',
    'Jakarta Pusat', 'SMA', 'IPS', 'Belum Menikah',
    'S', 'S', '28', 'S', 'S', 'S', '38', 'Aktif', 'approved'
);

-- Insert sample activity logs
INSERT INTO `activity_log` (`user_id`, `action`, `description`, `ip_address`, `user_agent`) VALUES
(1, 'LOGIN', 'User logged in successfully', '127.0.0.1', 'Mozilla/5.0 Test Browser'),
(2, 'LOGIN', 'User logged in successfully', '127.0.0.1', 'Mozilla/5.0 Test Browser'),
(3, 'PROFILE_UPDATE', 'Updated profile information', '127.0.0.1', 'Mozilla/5.0 Test Browser'),
(4, 'DOCUMENT_UPLOAD', 'Uploaded KTP document', '127.0.0.1', 'Mozilla/5.0 Test Browser');
