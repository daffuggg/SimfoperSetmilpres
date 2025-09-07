<?php
// api/admin/get-all-users.php
session_start();
require_once '../../config/database.php';
require_once '../../includes/auth.php';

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
    $pdo = getConnection();
    
    // Check if database connection is working
    if (!$pdo) {
        throw new Exception("Failed to connect to database");
    }
    
    // Check if users table exists
    $stmt = $pdo->query("SHOW TABLES LIKE 'users'");
    if ($stmt->rowCount() == 0) {
        throw new Exception("Users table does not exist");
    }
    
    // Get all users with basic information
    $stmt = $pdo->query("
        SELECT 
            u.id,
            u.username,
            u.full_name,
            u.role,
            u.created_at,
            u.last_login,
            u.is_active
        FROM users u
        ORDER BY u.created_at DESC
    ");
    
    if (!$stmt) {
        throw new Exception("Failed to execute users query");
    }
    
    $users = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Get personnel count for each user separately
    foreach ($users as &$user) {
        try {
            $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM personnel WHERE user_id = ?");
            $stmt->execute([$user['id']]);
            $result = $stmt->fetch(PDO::FETCH_ASSOC);
            $user['personnel_count'] = $result ? (int)$result['count'] : 0;
        } catch (Exception $e) {
            // If personnel table doesn't exist or query fails, set count to 0
            $user['personnel_count'] = 0;
        }
        
        $user['is_active'] = (bool)$user['is_active'];
        
        // Format dates
        if ($user['created_at']) {
            $user['created_at_formatted'] = date('d M Y H:i', strtotime($user['created_at']));
        } else {
            $user['created_at_formatted'] = 'N/A';
        }
        
        if ($user['last_login']) {
            $user['last_login_formatted'] = date('d M Y H:i', strtotime($user['last_login']));
            
            // Calculate time since last login
            $time_diff = time() - strtotime($user['last_login']);
            if ($time_diff < 300) { // 5 minutes
                $user['status'] = 'online';
            } elseif ($time_diff < 3600) { // 1 hour
                $user['status'] = 'recently_active';
            } else {
                $user['status'] = 'offline';
            }
        } else {
            $user['last_login_formatted'] = 'Belum pernah login';
            $user['status'] = 'never_logged_in';
        }
    }
    
    echo json_encode([
        'success' => true,
        'message' => 'Users data retrieved successfully',
        'data' => $users
    ]);
    
} catch (PDOException $e) {
    error_log("Database error in get-all-users.php: " . $e->getMessage());
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Terjadi kesalahan database. Silakan coba lagi.'
    ]);
} catch (Exception $e) {
    error_log("General error in get-all-users.php: " . $e->getMessage());
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Terjadi kesalahan sistem. Silakan coba lagi.'
    ]);
}
?>
