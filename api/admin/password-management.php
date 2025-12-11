<?php
// File: api/admin/password-management.php
// API untuk manajemen password (reset dan update)

session_start();
require_once '../../config/database.php';
require_once '../../config/functions.php';
require_once '../../includes/auth.php';

header('Content-Type: application/json');

// Check admin access
if (!isLoggedIn() || !isAdmin()) {
    sendResponse(false, null, 'Unauthorized access', 403);
}

// Only accept POST requests
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    sendResponse(false, null, 'Method not allowed', 405);
}

try {
    $pdo = getConnection();
    $action = $_POST['action'] ?? '';
    $userId = filter_input(INPUT_POST, 'user_id', FILTER_VALIDATE_INT);
    
    // Validasi user ID
    if (!$userId) {
        sendResponse(false, null, 'User ID tidak valid');
    }
    
    // Check if user exists and is not an admin (prevent admin password changes)
    $stmt = $pdo->prepare("SELECT username, role FROM users WHERE id = ?");
    $stmt->execute([$userId]);
    $user = $stmt->fetch();
    
    if (!$user) {
        sendResponse(false, null, 'User tidak ditemukan');
    }
    
    switch ($action) {
        case 'reset':
            // Generate random password
            $newPassword = generateRandomPassword();
            $hashedPassword = password_hash($newPassword, PASSWORD_DEFAULT);
            
            // Update password in database
            $stmt = $pdo->prepare("UPDATE users SET password = ? WHERE id = ?");
            if ($stmt->execute([$hashedPassword, $userId])) {
                // Log activity
                logActivity($pdo, $_SESSION['user_id'], 'PASSWORD_RESET', 
                    "Reset password for user: " . $user['username']);
                
                sendResponse(true, [
                    'message' => 'Password berhasil direset',
                    'new_password' => $newPassword
                ]);
            } else {
                sendResponse(false, null, 'Gagal mereset password');
            }
            break;
            
        case 'update':
            $newPassword = $_POST['new_password'] ?? '';
            $confirmPassword = $_POST['confirm_password'] ?? '';
            
            // Validate new password
            if (empty($newPassword)) {
                sendResponse(false, null, 'Password baru tidak boleh kosong');
            }
            
            if ($newPassword !== $confirmPassword) {
                sendResponse(false, null, 'Password konfirmasi tidak cocok');
            }
            
            // Update password
            $hashedPassword = password_hash($newPassword, PASSWORD_DEFAULT);
            $stmt = $pdo->prepare("UPDATE users SET password = ? WHERE id = ?");
            
            if ($stmt->execute([$hashedPassword, $userId])) {
                // Log activity
                logActivity($pdo, $_SESSION['user_id'], 'PASSWORD_UPDATE', 
                    "Updated password for user: " . $user['username']);
                
                sendResponse(true, [
                    'message' => 'Password berhasil diupdate'
                ]);
            } else {
                sendResponse(false, null, 'Gagal mengupdate password');
            }
            break;
            
        default:
            sendResponse(false, null, 'Action tidak valid');
    }
    
} catch (Exception $e) {
    sendResponse(false, null, 'Error: ' . $e->getMessage());
}

// Helper function to generate random password
function generateRandomPassword($length = 12) {
    $chars = 'abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789!@#$%^&*()';
    $password = '';
    for ($i = 0; $i < $length; $i++) {
        $password .= $chars[random_int(0, strlen($chars) - 1)];
    }
    return $password;
}