<?php
require_once 'config/database.php';

try {
    $conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
    
    echo "Importing real data...\n";
    
    // Clear existing data first
    $conn->query("DELETE FROM activity_log");
    $conn->query("DELETE FROM personnel_documents");
    $conn->query("DELETE FROM update_history");
    $conn->query("DELETE FROM personnel");
    $conn->query("DELETE FROM dashboard_stats");
    $conn->query("DELETE FROM users");  // Delete all users
    
    echo "Cleared existing data\n";
    
    // Reset AUTO_INCREMENT
    $conn->query("ALTER TABLE activity_log AUTO_INCREMENT = 1");
    $conn->query("ALTER TABLE personnel AUTO_INCREMENT = 1");
    $conn->query("ALTER TABLE personnel_documents AUTO_INCREMENT = 1");
    $conn->query("ALTER TABLE update_history AUTO_INCREMENT = 1");
    $conn->query("ALTER TABLE users AUTO_INCREMENT = 10");
    
    echo "Reset AUTO_INCREMENT\n";
    
    // Insert real users data
    $users_sql = "INSERT INTO `users` (`id`, `username`, `password`, `role`, `full_name`, `created_at`, `created_by`, `last_login`, `is_active`) VALUES
    (10, 'admin', '\$2y\$10\$KC.btKQpwMSI34gF3jdlROx.Lrp4ByN5u.H9SDSmvJ9BieVZ/4xl2', 'admin', 'Administrator', '2025-08-03 05:15:51', NULL, '2025-08-11 04:12:57', 1),
    (12, 'user', '\$2y\$10\$/3ADIOBhkMhra1zBzbW7eukWXhGHIAtnjfPAxgj/7ojA0v8s01M.e', 'user', 'User Test', '2025-08-04 04:42:38', NULL, '2025-08-10 19:30:09', 1),
    (15, 'budisantoso', '\$2y\$10\$7tymXpLKTMH.8YwcOjkE1uPIuh1sA.Zjg57E/h9cosRwHRfq4EyAq', 'user', 'Serda Budi Santoso', '2025-08-04 05:14:06', NULL, '2025-08-11 04:13:16', 1),
    (16, 'saridewi', '\$2y\$10\$H7.eEbkaLlbb10HRxMctrOTC9iwXF8zyKIj/5Axb.GL8uZ/g078bS', 'user', 'Kopda Sari Dewi', '2025-08-04 05:14:06', NULL, '2025-08-07 02:01:20', 1)";
    
    if ($conn->query($users_sql)) {
        echo "✓ Users data imported\n";
    } else {
        echo "Error importing users: " . $conn->error . "\n";
    }
    
    // Insert some sample activity log entries
    $activity_sql = "INSERT INTO `activity_log` (`id`, `user_id`, `personnel_id`, `action`, `description`, `ip_address`, `user_agent`, `created_at`) VALUES
    (2, 10, NULL, 'LOGIN', 'User logged in successfully', '::1', 'Mozilla/5.0', '2025-08-03 05:39:51'),
    (3, 10, NULL, 'LOGIN', 'User logged in successfully', '::1', 'Mozilla/5.0', '2025-08-04 03:35:59'),
    (4, 12, NULL, 'LOGIN', 'User logged in successfully', '::1', 'Mozilla/5.0', '2025-08-05 03:34:23'),
    (5, 15, NULL, 'LOGIN', 'User logged in successfully', '::1', 'Mozilla/5.0', '2025-08-05 03:35:31'),
    (6, 16, NULL, 'LOGIN', 'User logged in successfully', '::1', 'Mozilla/5.0', '2025-08-07 02:01:20')";
    
    if ($conn->query($activity_sql)) {
        echo "✓ Activity log data imported\n";
    } else {
        echo "Error importing activity log: " . $conn->error . "\n";
    }
    
    echo "\n=== REAL DATA IMPORT COMPLETED ===\n";
    echo "Available users:\n";
    echo "- admin (password: admin123)\n";
    echo "- user (password: user123)\n";
    echo "- budisantoso (password: budi123)\n";
    echo "- saridewi (password: sari123)\n";
    
} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
}
?>
