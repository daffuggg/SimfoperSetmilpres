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
    $userId = $_POST['user_id'] ?? '';

    if (empty($userId)) {
        echo json_encode(['success' => false, 'message' => 'User ID tidak valid']);
        exit();
    }

    try {
        $pdo = getConnection();
        
        // Check if user exists and is not an admin
        $stmt = $pdo->prepare("SELECT role FROM users WHERE id = ?");
        $stmt->execute([$userId]);
        $user = $stmt->fetch();
        
        if (!$user) {
            echo json_encode(['success' => false, 'message' => 'User tidak ditemukan']);
            exit();
        }
        
        if ($user['role'] === 'admin') {
            echo json_encode(['success' => false, 'message' => 'Tidak dapat menghapus akun admin']);
            exit();
        }

        // Begin transaction
        $pdo->beginTransaction();

        // Delete related records (e.g., activity logs)
        $stmt = $pdo->prepare("DELETE FROM activity_log WHERE user_id = ?");
        $stmt->execute([$userId]);
        
        // Periksa apakah user ini terkait dengan personnel 
        $stmt = $pdo->prepare("UPDATE personnel SET user_id = NULL WHERE user_id = ?");
        $stmt->execute([$userId]);
        
        // Update update_history jika ada
        $stmt = $pdo->prepare("UPDATE update_history SET updated_by = NULL WHERE updated_by = ?");
        $stmt->execute([$userId]);
        
        $stmt = $pdo->prepare("UPDATE update_history SET processed_by = NULL WHERE processed_by = ?");
        $stmt->execute([$userId]);
        
        // Delete user
        $stmt = $pdo->prepare("DELETE FROM users WHERE id = ?");
        $success = $stmt->execute([$userId]);

        if ($success) {
            // Log activity
            $admin_id = $_SESSION['user_id'];
            logActivity($pdo, $admin_id, 'DELETE_USER', "Admin menghapus user ID: $userId");
            
            $pdo->commit();
            echo json_encode(['success' => true, 'message' => 'Pengguna berhasil dihapus']);
        } else {
            $pdo->rollBack();
            echo json_encode(['success' => false, 'message' => 'Gagal menghapus pengguna']);
        }
    } catch (PDOException $e) {
        $pdo->rollBack();
        $errorMsg = $e->getMessage();
        error_log("Error deleting user: " . $errorMsg);
        // Log error ke file khusus untuk debugging
        file_put_contents('../../logs/delete_user_errors.log', date('Y-m-d H:i:s') . " - Error deleting user ID $userId: $errorMsg\n", FILE_APPEND);
        echo json_encode(['success' => false, 'message' => 'Terjadi kesalahan saat menghapus pengguna: Database error', 'debug' => $errorMsg]);
    }
    exit();
}