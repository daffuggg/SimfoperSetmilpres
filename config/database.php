<?php
// config/database.php

// Load environment variables
require_once __DIR__ . '/env.php';

// Database configuration - use environment variables with fallbacks
define('DB_HOST', env('DB_HOST', 'localhost'));
define('DB_USER', env('DB_USER', 'root'));
define('DB_PASS', env('DB_PASS', ''));
define('DB_NAME', env('DB_NAME', 'sistem_personel_tni_polri'));

// Application settings
define('APP_ENV', env('APP_ENV', 'development'));
define('APP_DEBUG', env('APP_DEBUG', true));

// Global PDO connection
$pdo = null;

// Initialize PDO connection
function initPDO() {
    global $pdo;
    if ($pdo === null) {
        try {
            $pdo = new PDO("mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4", DB_USER, DB_PASS);
            $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
            $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
        } catch(PDOException $e) {
            die("Koneksi database gagal: " . $e->getMessage());
        }
    }
    return $pdo;
}

// Get PDO connection
function getConnection() {
    return initPDO();
}

// Create database connection
function getDBConnection() {
    try {
        $conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
        
        // Check connection
        if ($conn->connect_error) {
            throw new Exception("Connection failed: " . $conn->connect_error);
        }
        
        // Set charset to UTF8
        $conn->set_charset("utf8mb4");
        
        return $conn;
        
    } catch (Exception $e) {
        // Log error (in production, don't show detailed errors)
        error_log("Database connection error: " . $e->getMessage());
        die("Maaf, terjadi kesalahan koneksi database. Silakan hubungi administrator.");
    }
}

// Execute query with error handling
function executeQuery($conn, $sql, $params = []) {
    try {
        $stmt = $conn->prepare($sql);
        
        if (!$stmt) {
            throw new Exception("Prepare failed: " . $conn->error);
        }
        
        // Bind parameters if any
        if (!empty($params)) {
            $types = '';
            $values = [];
            
            foreach ($params as $param) {
                if (is_int($param)) {
                    $types .= 'i';
                } elseif (is_double($param)) {
                    $types .= 'd';
                } else {
                    $types .= 's';
                }
                $values[] = $param;
            }
            
            $stmt->bind_param($types, ...$values);
        }
        
        if (!$stmt->execute()) {
            throw new Exception("Execute failed: " . $stmt->error);
        }
        
        return $stmt;
        
    } catch (Exception $e) {
        error_log("Query execution error: " . $e->getMessage());
        return false;
    }
}

// Get single row result
function getSingleRow($conn, $sql, $params = []) {
    $stmt = executeQuery($conn, $sql, $params);
    if ($stmt) {
        $result = $stmt->get_result();
        $row = $result->fetch_assoc();
        $stmt->close();
        return $row;
    }
    return null;
}

// Get multiple rows result
function getMultipleRows($conn, $sql, $params = []) {
    $stmt = executeQuery($conn, $sql, $params);
    if ($stmt) {
        $result = $stmt->get_result();
        $rows = [];
        while ($row = $result->fetch_assoc()) {
            $rows[] = $row;
        }
        $stmt->close();
        return $rows;
    }
    return [];
}

// Insert and get last ID
function insertAndGetId($conn, $sql, $params = []) {
    $stmt = executeQuery($conn, $sql, $params);
    if ($stmt) {
        $lastId = $conn->insert_id;
        $stmt->close();
        return $lastId;
    }
    return false;
}

// Update and get affected rows
function updateAndGetAffected($conn, $sql, $params = []) {
    $stmt = executeQuery($conn, $sql, $params);
    if ($stmt) {
        $affected = $stmt->affected_rows;
        $stmt->close();
        return $affected;
    }
    return 0;
}

// Close database connection
function closeDBConnection($conn) {
    if ($conn) {
        $conn->close();
    }
}

// Transaction helpers
function beginTransaction($conn) {
    $conn->begin_transaction();
}

function commitTransaction($conn) {
    $conn->commit();
}

function rollbackTransaction($conn) {
    $conn->rollback();
}

// Escape string for SQL
function escapeString($conn, $string) {
    return $conn->real_escape_string($string);
}

// Check if table exists
function tableExists($conn, $tableName) {
    $sql = "SHOW TABLES LIKE ?";
    $result = getSingleRow($conn, $sql, [$tableName]);
    return !empty($result);
}

// PDO Helper Functions
function executePDOQuery($sql, $params = []) {
    $pdo = getConnection();
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    return $stmt;
}

// Get single row with PDO
function getPDOSingleRow($sql, $params = []) {
    $stmt = executePDOQuery($sql, $params);
    return $stmt->fetch();
}

// Get multiple rows with PDO
function getPDOMultipleRows($sql, $params = []) {
    $stmt = executePDOQuery($sql, $params);
    return $stmt->fetchAll();
}

// Get enum values from column
function getEnumValues($conn, $table, $column) {
    $sql = "SHOW COLUMNS FROM `$table` WHERE Field = ?";
    $row = getSingleRow($conn, $sql, [$column]);
    
    if ($row && preg_match('/^enum\((.*)\)$/', $row['Type'], $matches)) {
        $values = [];
        foreach (explode(',', $matches[1]) as $value) {
            $values[] = trim($value, "'");
        }
        return $values;
    }
    return [];
}
?>