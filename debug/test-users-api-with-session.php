<?php
// debug/test-users-api-with-session.php
// Test script to debug users API with session

session_start();
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';

header('Content-Type: text/plain');

try {
    echo "=== TESTING USERS API WITH SESSION ===\n\n";
    
    // Check session data
    echo "1. Checking session data...\n";
    echo "Session ID: " . session_id() . "\n";
    echo "User ID: " . ($_SESSION['user_id'] ?? 'not set') . "\n";
    echo "Role: " . ($_SESSION['role'] ?? 'not set') . "\n";
    echo "Full Name: " . ($_SESSION['full_name'] ?? 'not set') . "\n";
    echo "Is Logged In: " . (isLoggedIn() ? 'YES' : 'NO') . "\n";
    echo "Is Admin: " . (($_SESSION['role'] ?? '') === 'admin' ? 'YES' : 'NO') . "\n\n";
    
    // Set admin session for testing
    if (!isLoggedIn() || $_SESSION['role'] !== 'admin') {
        echo "2. Setting admin session for testing...\n";
        $_SESSION['user_id'] = 1;
        $_SESSION['username'] = 'admin';
        $_SESSION['full_name'] = 'Administrator';
        $_SESSION['role'] = 'admin';
        $_SESSION['login_time'] = time();
        echo "✅ Admin session set\n\n";
    }
    
    // Test the exact same code as API
    echo "3. Testing API logic...\n";
    
    // Check authentication and admin role
    if (!isLoggedIn() || $_SESSION['role'] !== 'admin') {
        echo "❌ Authentication failed\n";
        exit();
    }
    echo "✅ Authentication passed\n";
    
    $pdo = getConnection();
    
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
    
    $users = $stmt->fetchAll(PDO::FETCH_ASSOC);
    echo "✅ Query executed, found " . count($users) . " users\n";
    
    // Get personnel count for each user separately
    foreach ($users as &$user) {
        try {
            $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM personnel WHERE user_id = ?");
            $stmt->execute([$user['id']]);
            $result = $stmt->fetch(PDO::FETCH_ASSOC);
            $user['personnel_count'] = $result ? (int)$result['count'] : 0;
        } catch (Exception $e) {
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
    
    echo "✅ Data processing completed\n\n";
    
    echo "4. Sample output:\n";
    echo json_encode([
        'success' => true,
        'message' => 'Users data retrieved successfully',
        'data' => array_slice($users, 0, 2) // Only show first 2 users
    ], JSON_PRETTY_PRINT);
    
    echo "\n\n✅ API test completed successfully!\n";
    
} catch (PDOException $e) {
    echo "❌ Database error: " . $e->getMessage() . "\n";
    echo "Error code: " . $e->getCode() . "\n";
} catch (Exception $e) {
    echo "❌ General error: " . $e->getMessage() . "\n";
}
?>
