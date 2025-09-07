<?php
// debug/check_users.php
// HAPUS FILE INI SETELAH DEBUGGING SELESAI!

require_once '../config/database.php';

echo "<h2>Debug User Database</h2>";

try {
    $conn = getDBConnection();
    
    // Get all users
    $sql = "SELECT id, username, password, role, full_name, is_active, created_at FROM users";
    $users = getMultipleRows($conn, $sql);
    
    echo "<h3>Users in Database:</h3>";
    echo "<table border='1' style='border-collapse: collapse; width: 100%;'>";
    echo "<tr><th>ID</th><th>Username</th><th>Password Hash</th><th>Role</th><th>Full Name</th><th>Active</th><th>Created</th><th>Test Password</th></tr>";
    
    foreach ($users as $user) {
        echo "<tr>";
        echo "<td>" . $user['id'] . "</td>";
        echo "<td>" . $user['username'] . "</td>";
        echo "<td>" . substr($user['password'], 0, 30) . "...</td>";
        echo "<td>" . $user['role'] . "</td>";
        echo "<td>" . $user['full_name'] . "</td>";
        echo "<td>" . ($user['is_active'] ? 'Yes' : 'No') . "</td>";
        echo "<td>" . $user['created_at'] . "</td>";
        
        // Test passwords
        $testPasswords = ['admin123', 'user123', 'admin', 'user', '123456'];
        $validPassword = '';
        foreach ($testPasswords as $testPwd) {
            if (password_verify($testPwd, $user['password'])) {
                $validPassword = $testPwd;
                break;
            }
        }
        echo "<td style='color: " . ($validPassword ? 'green' : 'red') . ";'>" . 
             ($validPassword ? "✓ '$validPassword'" : "✗ None match") . "</td>";
        echo "</tr>";
    }
    
    echo "</table>";
    
    // Test creating new password hashes
    echo "<h3>Create New Password Hashes:</h3>";
    echo "<p><strong>admin123:</strong> " . password_hash('admin123', PASSWORD_DEFAULT) . "</p>";
    echo "<p><strong>user123:</strong> " . password_hash('user123', PASSWORD_DEFAULT) . "</p>";
    
    closeDBConnection($conn);
    
} catch (Exception $e) {
    echo "<p style='color: red;'>Error: " . $e->getMessage() . "</p>";
}

echo "<hr>";
echo "<h3>Steps to Fix:</h3>";
echo "<ol>";
echo "<li>If no passwords match, run the SQL below to reset them:</li>";
echo "<li>DELETE this debug file after fixing!</li>";
echo "</ol>";

echo "<h4>SQL to Reset Passwords:</h4>";
echo "<pre style='background: #f5f5f5; padding: 10px;'>";
echo "UPDATE users SET password = '" . password_hash('admin123', PASSWORD_DEFAULT) . "' WHERE username = 'admin';\n";
echo "UPDATE users SET password = '" . password_hash('user123', PASSWORD_DEFAULT) . "' WHERE username = 'user';\n";
echo "</pre>";
?>

<style>
body { font-family: Arial, sans-serif; margin: 20px; }
table { margin: 10px 0; }
th, td { padding: 8px; text-align: left; }
th { background: #f0f0f0; }
</style>