<?php
// api/admin/get-users-minimal.php
session_start();
require_once '../../config/database.php';
require_once '../../includes/auth.php';

// Enable error reporting for debugging
ini_set('display_errors', 1);
error_reporting(E_ALL);

// Set JSON header
header('Content-Type: application/json');

// Check authentication and admin role
if (!isLoggedIn() || $_SESSION['role'] !== 'admin') {
    http_response_code(401);
    echo json_encode([
        'success' => false,
        'message' => 'Akses tidak diizinkan. Silakan login sebagai administrator.'
    ]);
    exit();
}

try {
    // Log untuk membantu debug
    error_log("Attempting to connect to database in get-users-minimal.php");
    
    $pdo = getConnection();
    
    // Check if database connection is working
    if (!$pdo) {
        error_log("Database connection is null in get-users-minimal.php");
        throw new Exception("Failed to connect to database");
    }
    
    error_log("Database connection successful in get-users-minimal.php");
    
    // Simple query without pagination or search
    $query = "SELECT id, username, full_name, role FROM users LIMIT 10";
    $stmt = $pdo->query($query);
    
    if (!$stmt) {
        throw new Exception("Failed to execute users query");
    }
    
    $users = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo json_encode([
        'success' => true,
        'message' => 'Users data retrieved successfully',
        'data' => $users,
        'count' => count($users)
    ]);
    
} catch (PDOException $e) {
    error_log("Database error in get-users-minimal.php: " . $e->getMessage());
    error_log("Stack trace: " . $e->getTraceAsString());
    http_response_code(500);
    
    // Detailed error for debugging
    echo json_encode([
        'success' => false,
        'message' => 'Terjadi kesalahan database. Silakan coba lagi.',
        'error' => $e->getMessage(),
        'file' => $e->getFile(),
        'line' => $e->getLine()
    ]);
} catch (Exception $e) {
    error_log("General error in get-users-minimal.php: " . $e->getMessage());
    error_log("Stack trace: " . $e->getTraceAsString());
    http_response_code(500);
    
    echo json_encode([
        'success' => false,
        'message' => 'Terjadi kesalahan sistem. Silakan coba lagi.',
        'error' => $e->getMessage(),
        'file' => $e->getFile(),
        'line' => $e->getLine()
    ]);
}
?>