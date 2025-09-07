<?php
// debug/force-admin-login.php
// Force login as admin for testing

session_start();
require_once __DIR__ . '/../config/database.php';

try {
    $pdo = getConnection();
    
    // Get admin user
    $stmt = $pdo->query("SELECT * FROM users WHERE role = 'admin' LIMIT 1");
    $admin = $stmt->fetch();
    
    if ($admin) {
        $_SESSION['user_id'] = $admin['id'];
        $_SESSION['username'] = $admin['username'];
        $_SESSION['full_name'] = $admin['full_name'];
        $_SESSION['role'] = $admin['role'];
        $_SESSION['login_time'] = time();
        
        echo "✅ Forced login as admin: " . $admin['full_name'] . "\n";
        echo "Session ID: " . session_id() . "\n";
        echo "You can now access admin features.\n";
        echo "Go to: pages/admin/dashboard.php\n";
    } else {
        echo "❌ No admin user found in database\n";
        
        // Create admin user
        $password = password_hash('admin123', PASSWORD_DEFAULT);
        $stmt = $pdo->prepare("INSERT INTO users (username, password, role, full_name) VALUES (?, ?, 'admin', ?)");
        $stmt->execute(['admin', $password, 'Administrator']);
        
        echo "✅ Created admin user: admin/admin123\n";
        echo "Please run this script again to login.\n";
    }
    
} catch (Exception $e) {
    echo "❌ Error: " . $e->getMessage() . "\n";
}
?>
