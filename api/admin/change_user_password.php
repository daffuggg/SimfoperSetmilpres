<?php
// api/admin/change_user_password.php
session_start();
require_once '../../config/database.php';
require_once '../../includes/auth.php';
require_once '../../config/functions.php';

// Check if user is logged in and is admin
if (!isLoggedIn() || $_SESSION['role'] !== 'admin') {
    $_SESSION['error_message'] = 'Unauthorized access';
    header('Location: ../../pages/admin/user_management.php');
    exit();
}

// Check if method is POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    $_SESSION['error_message'] = 'Method not allowed';
    header('Location: ../../pages/admin/user_management.php');
    exit();
}

// Get input and log for debugging
error_log("POST data received: " . print_r($_POST, true));
$userId = filter_input(INPUT_POST, 'user_id', FILTER_VALIDATE_INT);
$newPassword = $_POST['new_password'] ?? '';
$confirmNewPassword = $_POST['confirm_new_password'] ?? '';

error_log("User ID: $userId, Has new password: " . (!empty($newPassword) ? 'Yes' : 'No'));

// Validation
if (!$userId) {
    $_SESSION['error_message'] = 'ID pengguna tidak valid';
    header('Location: ../../pages/admin/user_management.php');
    exit();
}

if (empty($newPassword)) {
    $_SESSION['error_message'] = 'Password baru harus diisi';
    header('Location: ../../pages/admin/user_management.php');
    exit();
}

if ($newPassword !== $confirmNewPassword) {
    $_SESSION['error_message'] = 'Password baru tidak cocok dengan konfirmasi';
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
        $_SESSION['error_message'] = 'Pengguna tidak ditemukan';
        header('Location: ../../pages/admin/user_management.php');
        exit();
    }
    
    // Update password
    $hashedPassword = password_hash($newPassword, PASSWORD_DEFAULT);
    $stmt = $pdo->prepare("UPDATE users SET password = ? WHERE id = ?");
    $result = $stmt->execute([$hashedPassword, $userId]);
    
    if ($result) {
        // Log activity
        $adminId = $_SESSION['user_id'];
        logActivity($pdo, $adminId, 'CHANGE_USER_PASSWORD', "Admin mengubah password untuk pengguna: {$user['username']}");
        
        // Redirect with success message
        $_SESSION['success_message'] = "Password pengguna {$user['username']} berhasil diubah";
        header('Location: ../../pages/admin/user_management.php');
        exit();
    } else {
        $_SESSION['error_message'] = 'Gagal mengubah password';
        header('Location: ../../pages/admin/user_management.php');
        exit();
    }
    
} catch (PDOException $e) {
    error_log("Change user password error: " . $e->getMessage());
    $_SESSION['error_message'] = 'Database error: ' . $e->getMessage();
    header('Location: ../../pages/admin/user_management.php');
    exit();
} catch (Exception $e) {
    error_log("General error: " . $e->getMessage());
    $_SESSION['error_message'] = 'Error: ' . $e->getMessage();
    header('Location: ../../pages/admin/user_management.php');
    exit();
}