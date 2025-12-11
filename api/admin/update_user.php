<?php
// api/admin/update_user.php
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

// Get input
$userId = filter_input(INPUT_POST, 'user_id', FILTER_VALIDATE_INT);
$username = trim($_POST['username'] ?? '');
$fullName = trim($_POST['full_name'] ?? '');

// Validation
if (!$userId) {
    $_SESSION['error_message'] = "ID pengguna tidak valid";
    header('Location: ../../pages/admin/user_management.php');
    exit();
}

if (empty($username)) {
    $_SESSION['error_message'] = "Username harus diisi";
    header('Location: ../../pages/admin/user_management.php');
    exit();
}

if (empty($fullName)) {
    $_SESSION['error_message'] = "Nama lengkap harus diisi";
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
    
    // Check if username already exists (for different user)
    $stmt = $pdo->prepare("SELECT id FROM users WHERE username = ? AND id != ?");
    $stmt->execute([$username, $userId]);
    if ($stmt->fetch()) {
        $_SESSION['error_message'] = "Username sudah digunakan oleh pengguna lain";
        header('Location: ../../pages/admin/user_management.php');
        exit();
    }
    
    // Update user
    $stmt = $pdo->prepare("UPDATE users SET username = ?, full_name = ? WHERE id = ?");
    $result = $stmt->execute([$username, $fullName, $userId]);
    
    if ($result) {
        // Log activity
        $adminId = $_SESSION['user_id'];
        logActivity($pdo, $adminId, 'UPDATE_USER', "Admin memperbarui data pengguna: {$user['username']} -> $username");
        
        // Redirect with success message
        $_SESSION['success_message'] = "Data pengguna berhasil diperbarui";
        header('Location: ../../pages/admin/user_management.php');
    } else {
        $_SESSION['error_message'] = "Gagal memperbarui data pengguna";
        header('Location: ../../pages/admin/user_management.php');
    }
    
} catch (PDOException $e) {
    error_log("Update user error: " . $e->getMessage());
    $_SESSION['error_message'] = "Database error: " . $e->getMessage();
    header('Location: ../../pages/admin/user_management.php');
    exit();
} catch (Exception $e) {
    error_log("General error: " . $e->getMessage());
    $_SESSION['error_message'] = "Error: " . $e->getMessage();
    header('Location: ../../pages/admin/user_management.php');
    exit();
}