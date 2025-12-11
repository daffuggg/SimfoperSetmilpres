<?php
// api/admin/reset_user_password.php
session_start();
require_once '../../config/database.php';
require_once '../../includes/auth.php';
require_once '../../config/functions.php';

// Check if user is logged in and is admin
if (!isLoggedIn() || $_SESSION['role'] !== 'admin') {
    header('Location: ../../auth/login.php');
    exit();
}

// Check if method is POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    $_SESSION['error_message'] = "Metode tidak diizinkan";
    header('Location: ../../pages/admin/user_management.php');
    exit();
}

// Get input and log for debugging
error_log("Reset Password - POST data received: " . print_r($_POST, true));
$userId = filter_input(INPUT_POST, 'user_id', FILTER_VALIDATE_INT);
error_log("Reset Password - User ID: $userId");

// Validation
if (!$userId) {
    $_SESSION['error_message'] = "ID pengguna tidak valid";
    header('Location: ../../pages/admin/user_management.php');
    exit();
}

try {
    $pdo = getConnection();
    
    // Check if user exists
    $stmt = $pdo->prepare("SELECT username FROM users WHERE id = ?");
    $stmt->execute([$userId]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$user) {
        $_SESSION['error_message'] = "Pengguna tidak ditemukan";
        header('Location: ../../pages/admin/user_management.php');
        exit();
    }
    
    // Generate default password (username123)
    $defaultPassword = $user['username'] . '123';
    $hashedPassword = password_hash($defaultPassword, PASSWORD_DEFAULT);
    
    // Reset password
    $stmt = $pdo->prepare("UPDATE users SET password = ? WHERE id = ?");
    $result = $stmt->execute([$hashedPassword, $userId]);
    
    if ($result) {
        // Log activity
        $adminId = $_SESSION['user_id'];
        logActivity($pdo, $adminId, 'RESET_USER_PASSWORD', "Admin mereset password untuk pengguna: {$user['username']}");
        
        // Redirect with success message
        $_SESSION['success_message'] = "Password pengguna {$user['username']} berhasil direset menjadi: {$defaultPassword}";
        header('Location: ../../pages/admin/user_management.php');
    } else {
        $_SESSION['error_message'] = "Gagal mereset password";
        header('Location: ../../pages/admin/user_management.php');
    }
    
} catch (PDOException $e) {
    error_log("Reset user password error: " . $e->getMessage());
    $_SESSION['error_message'] = "Database error: " . $e->getMessage();
    header('Location: ../../pages/admin/user_management.php');
    exit();
} catch (Exception $e) {
    error_log("General error: " . $e->getMessage());
    $_SESSION['error_message'] = "Error: " . $e->getMessage();
    header('Location: ../../pages/admin/user_management.php');
    exit();
}