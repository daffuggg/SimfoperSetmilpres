<?php
// Bootstrap file untuk testing
define('ROOT_PATH', dirname(__DIR__));

// Load semua file konfigurasi yang dibutuhkan
require_once ROOT_PATH . '/config/environment.php';
require_once ROOT_PATH . '/config/database.php';
require_once ROOT_PATH . '/config/functions.php';

// Fungsi helper untuk testing
function getTestDatabaseConnection() {
    try {
        $db_config = require ROOT_PATH . '/config/database.php';
        
        // Gunakan database test jika ada
        $dsn = "mysql:host={$db_config['host']};dbname={$db_config['database']};charset=utf8mb4";
        
        $options = [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ];
        
        return new PDO($dsn, $db_config['username'], $db_config['password'], $options);
    } catch (PDOException $e) {
        die("Connection failed: " . $e->getMessage());
    }
}

// Fungsi untuk setup database test
function setupTestDatabase() {
    $db = getTestDatabaseConnection();
    
    // Bersihkan data test sebelumnya jika ada
    $db->exec("DELETE FROM users WHERE username = 'testuser'");
    $db->exec("DELETE FROM personel WHERE nrp = '12345678'");
    
    // Setup data test
    $password_hash = password_hash('testpass123', PASSWORD_DEFAULT);
    $db->exec("INSERT INTO users (username, password, role) VALUES ('testuser', '$password_hash', 'user')");
    
    return $db;
}

// Fungsi untuk cleanup setelah testing
function cleanupTestDatabase() {
    $db = getTestDatabaseConnection();
    $db->exec("DELETE FROM users WHERE username = 'testuser'");
    $db->exec("DELETE FROM personel WHERE nrp = '12345678'");
}