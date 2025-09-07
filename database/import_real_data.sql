-- Import real data from the provided SQL file

-- Clear existing data
DELETE FROM activity_log;
DELETE FROM personnel_documents;
DELETE FROM update_history;
DELETE FROM personnel;
DELETE FROM dashboard_stats;
DELETE FROM users WHERE id > 1; -- Keep the admin user we created

-- Reset AUTO_INCREMENT
ALTER TABLE activity_log AUTO_INCREMENT = 1;
ALTER TABLE personnel AUTO_INCREMENT = 1;
ALTER TABLE personnel_documents AUTO_INCREMENT = 1;
ALTER TABLE update_history AUTO_INCREMENT = 1;
ALTER TABLE users AUTO_INCREMENT = 10; -- Start from 10 like in the original

-- Insert real users data
INSERT INTO `users` (`id`, `username`, `password`, `role`, `full_name`, `created_at`, `created_by`, `last_login`, `is_active`) VALUES
(10, 'admin', '$2y$10$KC.btKQpwMSI34gF3jdlROx.Lrp4ByN5u.H9SDSmvJ9BieVZ/4xl2', 'admin', 'Administrator', '2025-08-03 05:15:51', NULL, '2025-08-11 04:12:57', 1),
(12, 'user', '$2y$10$/3ADIOBhkMhra1zBzbW7eukWXhGHIAtnjfPAxgj/7ojA0v8s01M.e', 'user', 'User Test', '2025-08-04 04:42:38', NULL, '2025-08-10 19:30:09', 1),
(15, 'budisantoso', '$2y$10$7tymXpLKTMH.8YwcOjkE1uPIuh1sA.Zjg57E/h9cosRwHRfq4EyAq', 'user', 'Serda Budi Santoso', '2025-08-04 05:14:06', NULL, '2025-08-11 04:13:16', 1),
(16, 'saridewi', '$2y$10$H7.eEbkaLlbb10HRxMctrOTC9iwXF8zyKIj/5Axb.GL8uZ/g078bS', 'user', 'Kopda Sari Dewi', '2025-08-04 05:14:06', NULL, '2025-08-07 02:01:20', 1);

-- Insert real activity log data
INSERT INTO `activity_log` (`id`, `user_id`, `personnel_id`, `action`, `description`, `ip_address`, `user_agent`, `created_at`) VALUES
(2, 10, NULL, 'LOGIN', 'User logged in successfully', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/138.0.0.0 Safari/537.36 Edg/138.0.0.0', '2025-08-03 05:39:51'),
(3, 10, NULL, 'LOGIN', 'User logged in successfully', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/138.0.0.0 Safari/537.36 Edg/138.0.0.0', '2025-08-04 03:35:59'),
(4, 10, NULL, 'LOGIN', 'User logged in successfully', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/138.0.0.0 Safari/537.36 Edg/138.0.0.0', '2025-08-04 03:58:55'),
(5, 10, NULL, 'LOGIN', 'User logged in successfully', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/138.0.0.0 Safari/537.36 Edg/138.0.0.0', '2025-08-05 03:33:26'),
(6, 10, NULL, 'LOGIN', 'User logged in successfully', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/138.0.0.0 Safari/537.36 Edg/138.0.0.0', '2025-08-05 03:33:57'),
(7, 12, NULL, 'LOGIN', 'User logged in successfully', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/138.0.0.0 Safari/537.36 Edg/138.0.0.0', '2025-08-05 03:34:23'),
(8, 15, NULL, 'LOGIN', 'User logged in successfully', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/138.0.0.0 Safari/537.36 Edg/138.0.0.0', '2025-08-05 03:35:31'),
(9, NULL, NULL, 'LOGIN_FAILED', 'Failed login attempt for username: admin123', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/138.0.0.0 Safari/537.36 Edg/138.0.0.0', '2025-08-05 03:41:38'),
(10, 10, NULL, 'LOGIN', 'User logged in successfully', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/138.0.0.0 Safari/537.36 Edg/138.0.0.0', '2025-08-05 03:41:48'),
(11, NULL, NULL, 'LOGIN_FAILED', 'Failed login attempt for username: adams', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/138.0.0.0 Safari/537.36 Edg/138.0.0.0', '2025-08-05 03:43:49'),
(12, 10, NULL, 'LOGIN', 'User logged in successfully', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/138.0.0.0 Safari/537.36 Edg/138.0.0.0', '2025-08-05 03:44:19'),
(13, 10, NULL, 'LOGIN', 'User logged in successfully', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/138.0.0.0 Safari/537.36 Edg/138.0.0.0', '2025-08-07 01:58:54'),
(14, NULL, NULL, 'LOGIN_FAILED', 'Failed login attempt for username: daffataf', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/138.0.0.0 Safari/537.36 Edg/138.0.0.0', '2025-08-07 02:00:43'),
(15, 16, NULL, 'LOGIN', 'User logged in successfully', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/138.0.0.0 Safari/537.36 Edg/138.0.0.0', '2025-08-07 02:01:20'),
(16, 10, NULL, 'LOGIN', 'User logged in successfully', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/138.0.0.0 Safari/537.36 Edg/138.0.0.0', '2025-08-10 19:19:33'),
(17, 12, NULL, 'LOGIN', 'User logged in successfully', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/138.0.0.0 Safari/537.36 Edg/138.0.0.0', '2025-08-10 19:30:09'),
(18, 10, NULL, 'LOGIN', 'User logged in successfully', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/138.0.0.0 Safari/537.36 Edg/138.0.0.0', '2025-08-10 19:46:40'),
(19, 15, NULL, 'LOGIN', 'User logged in successfully', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/138.0.0.0 Safari/537.36 Edg/138.0.0.0', '2025-08-10 19:47:11'),
(20, 15, NULL, 'LOGIN', 'User logged in successfully', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/138.0.0.0 Safari/537.36 Edg/138.0.0.0', '2025-08-10 19:48:13'),
(21, 15, NULL, 'LOGIN', 'User logged in successfully', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/138.0.0.0 Safari/537.36 Edg/138.0.0.0', '2025-08-10 20:46:06'),
(22, NULL, NULL, 'LOGIN_FAILED', 'Failed login attempt for username: daffuggg', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/138.0.0.0 Safari/537.36 Edg/138.0.0.0', '2025-08-10 20:46:18'),
(23, 10, NULL, 'LOGIN', 'User logged in successfully', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/138.0.0.0 Safari/537.36 Edg/138.0.0.0', '2025-08-10 21:15:00'),
(24, 15, NULL, 'LOGIN', 'User logged in successfully', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/138.0.0.0 Safari/537.36 Edg/138.0.0.0', '2025-08-10 21:17:29'),
(25, 10, NULL, 'LOGIN', 'User logged in successfully', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/138.0.0.0 Safari/537.36 Edg/138.0.0.0', '2025-08-11 04:12:57'),
(26, 15, NULL, 'LOGIN', 'User logged in successfully', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/138.0.0.0 Safari/537.36 Edg/138.0.0.0', '2025-08-11 04:13:16');
