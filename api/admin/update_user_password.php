<?php
session_start();
require_once '../../config/database.php';
require_once '../../config/functions.php';
require_once '../../includes/auth.php';

// Check if user is admin
if (!isLoggedIn() || !isAdmin()) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Unauthorized access']);
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $userId = $_POST['userId'] ?? '';
    $newPassword = $_POST['newPassword'] ?? '';

    if (empty($userId) || empty($newPassword)) {
        echo json_encode(['success' => false, 'message' => 'Data tidak lengkap']);
        exit();
    }

    try {
        $pdo = getConnection();
        
        // Hash password baru
        $hashedPassword = password_hash($newPassword, PASSWORD_DEFAULT);
        
        // Update password
        $stmt = $pdo->prepare("UPDATE users SET password = ? WHERE id = ?");
        $success = $stmt->execute([$hashedPassword, $userId]);

        if ($success) {
            // Log activity
            $admin_id = $_SESSION['user_id'];
            logActivity($pdo, $admin_id, 'UPDATE_PASSWORD', "Admin mengubah password untuk user ID: $userId");
            
            echo json_encode([
                'success' => true,
                'message' => 'Password berhasil diperbarui'
            ]);
        } else {
            echo json_encode([
                'success' => false,
                'message' => 'Gagal memperbarui password'
            ]);
        }
    } catch (PDOException $e) {
        error_log("Error updating password: " . $e->getMessage());
        echo json_encode([
            'success' => false,
            'message' => 'Terjadi kesalahan saat memperbarui password'
        ]);
    }
    exit();
}