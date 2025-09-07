<?php
// create-user.php - Script to create new users via command line

require_once __DIR__ . '/config/database.php';

echo "========================================\n";
echo "Create New User - Sistem Personel TNI-POLRI\n";
echo "========================================\n\n";

if (php_sapi_name() !== 'cli') {
    die("This script can only be run from command line.\n");
}

try {
    $conn = getDBConnection();
    
    // Get user input
    echo "Enter user details:\n";
    echo "==================\n";
    
    do {
        $username = trim(readline("Username: "));
        if (empty($username)) {
            echo "Username cannot be empty.\n";
            continue;
        }
        
        // Check if username exists
        $existing = getSingleRow($conn, "SELECT id FROM users WHERE username = ?", [$username]);
        if ($existing) {
            echo "Username already exists. Please choose another.\n";
            $username = '';
        }
    } while (empty($username));
    
    do {
        $password = trim(readline("Password: "));
        if (strlen($password) < 6) {
            echo "Password must be at least 6 characters long.\n";
        }
    } while (strlen($password) < 6);
    
    $fullName = trim(readline("Full Name: "));
    if (empty($fullName)) {
        $fullName = $username;
    }
    
    do {
        $role = trim(strtolower(readline("Role (admin/user) [user]: ")));
        if (empty($role)) {
            $role = 'user';
        }
    } while (!in_array($role, ['admin', 'user']));
    
    $isActive = trim(strtolower(readline("Active (y/n) [y]: ")));
    $isActive = empty($isActive) || $isActive === 'y' ? 1 : 0;
    
    // Confirm creation
    echo "\nUser Details:\n";
    echo "=============\n";
    echo "Username: $username\n";
    echo "Full Name: $fullName\n";
    echo "Role: $role\n";
    echo "Active: " . ($isActive ? 'Yes' : 'No') . "\n\n";
    
    $confirm = trim(strtolower(readline("Create this user? (y/n): ")));
    
    if ($confirm === 'y') {
        // Hash password
        $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
        
        // Insert user
        $sql = "INSERT INTO users (username, password, role, full_name, is_active) VALUES (?, ?, ?, ?, ?)";
        $result = executeQuery($conn, $sql, [$username, $hashedPassword, $role, $fullName, $isActive]);
        
        if ($result) {
            $userId = $conn->insert_id;
            echo "✓ User created successfully with ID: $userId\n";
            
            // Log the creation
            logActivity($conn, $userId, 'USER_CREATED', "New user account created: $username ($role)", null);
            
        } else {
            echo "❌ Failed to create user.\n";
        }
    } else {
        echo "User creation cancelled.\n";
    }
    
} catch (Exception $e) {
    echo "❌ Error: " . $e->getMessage() . "\n";
}

function readline($prompt) {
    echo $prompt;
    return trim(fgets(STDIN));
}
?>
