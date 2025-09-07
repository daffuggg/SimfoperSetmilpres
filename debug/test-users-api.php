<?php
// debug/test-users-api.php
// Test script to debug users API

require_once __DIR__ . '/../config/database.php';

header('Content-Type: application/json');

try {
    $pdo = getConnection();
    
    // Test 1: Check database connection
    echo "1. Testing database connection...\n";
    if (!$pdo) {
        echo "❌ Database connection failed\n";
        exit();
    }
    echo "✅ Database connection successful\n\n";
    
    // Test 2: Check if users table exists
    echo "2. Checking users table...\n";
    $stmt = $pdo->query("SHOW TABLES LIKE 'users'");
    if ($stmt->rowCount() == 0) {
        echo "❌ Users table does not exist\n";
        echo "Available tables:\n";
        $stmt = $pdo->query("SHOW TABLES");
        while ($row = $stmt->fetch()) {
            echo "  - " . $row[0] . "\n";
        }
        exit();
    }
    echo "✅ Users table exists\n\n";
    
    // Test 3: Check users table structure
    echo "3. Checking users table structure...\n";
    $stmt = $pdo->query("DESCRIBE users");
    $columns = $stmt->fetchAll();
    foreach ($columns as $column) {
        echo "  - " . $column['Field'] . " (" . $column['Type'] . ")\n";
    }
    echo "\n";
    
    // Test 4: Count users
    echo "4. Counting users...\n";
    $stmt = $pdo->query("SELECT COUNT(*) as count FROM users");
    $count = $stmt->fetch()['count'];
    echo "✅ Total users: " . $count . "\n\n";
    
    // Test 5: Try to fetch all users (same query as API)
    echo "5. Testing users query...\n";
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
        LIMIT 5
    ");
    
    $users = $stmt->fetchAll(PDO::FETCH_ASSOC);
    echo "✅ Query successful, found " . count($users) . " users\n";
    
    if (count($users) > 0) {
        echo "Sample user data:\n";
        echo json_encode($users[0], JSON_PRETTY_PRINT) . "\n";
    }
    
    echo "\n6. Testing personnel count query...\n";
    if (count($users) > 0) {
        $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM personnel WHERE user_id = ?");
        $stmt->execute([$users[0]['id']]);
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        echo "✅ Personnel count query successful: " . ($result ? $result['count'] : 0) . "\n";
    }
    
    echo "\n✅ All tests passed! API should work now.\n";
    
} catch (PDOException $e) {
    echo "❌ Database error: " . $e->getMessage() . "\n";
    echo "Error code: " . $e->getCode() . "\n";
} catch (Exception $e) {
    echo "❌ General error: " . $e->getMessage() . "\n";
}
?>
