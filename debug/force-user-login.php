<?php
// debug/force-user-login.php
// Force login as user for testing

session_start();
require_once __DIR__ . '/../config/database.php';

try {
    $pdo = getConnection();
    
    // Get user with role 'user'
    $stmt = $pdo->query("SELECT * FROM users WHERE role = 'user' LIMIT 1");
    $user = $stmt->fetch();
    
    if ($user) {
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['username'] = $user['username'];
        $_SESSION['full_name'] = $user['full_name'];
        $_SESSION['role'] = $user['role'];
        $_SESSION['login_time'] = time();
        
        echo "✅ Forced login as user: " . $user['full_name'] . "\n";
        echo "Session ID: " . session_id() . "\n";
        echo "You can now access user features.\n";
        echo "Go to: pages/user/dashboard.php\n";
    } else {
        echo "❌ No user with role 'user' found in database\n";
        
        // Show available users
        $stmt = $pdo->query("SELECT id, username, full_name, role FROM users");
        $users = $stmt->fetchAll();
        echo "Available users:\n";
        foreach ($users as $u) {
            echo "  - ID: {$u['id']}, Username: {$u['username']}, Name: {$u['full_name']}, Role: {$u['role']}\n";
        }
    }
    
} catch (Exception $e) {
    echo "❌ Error: " . $e->getMessage() . "\n";
}
?>
