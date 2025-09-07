<?php
// Test file to check user profile data loading
require_once '../config/database.php';
require_once '../config/functions.php';
require_once '../includes/auth.php';

// Simulate user session
session_start();
$_SESSION['user_id'] = 12;
$_SESSION['username'] = 'user';
$_SESSION['role'] = 'user';

echo "Testing user profile data for user ID: " . $_SESSION['user_id'] . "\n\n";

try {
    // Get PDO connection
    $pdo = getConnection();
    
    // Get complete user profile data
    $stmt = $pdo->prepare("
        SELECT 
            p.*,
            u.username,
            u.full_name as user_full_name,
            u.role,
            ua.full_name as approved_by_name
        FROM personnel p
        LEFT JOIN users u ON p.user_id = u.id
        LEFT JOIN users ua ON p.approved_by = ua.id
        WHERE p.user_id = ?
    ");
    $stmt->execute([$_SESSION['user_id']]);
    $personnel = $stmt->fetch();

    if (!$personnel) {
        echo "No personnel data found for user ID: " . $_SESSION['user_id'];
    } else {
        echo "Personnel data found:\n";
        echo "- Nama: " . $personnel['nama'] . "\n";
        echo "- NRP: " . $personnel['nrp'] . "\n";
        echo "- Status: " . $personnel['status_data'] . "\n";
        echo "- Matra: " . $personnel['matra'] . "\n";
        echo "- Pangkat: " . $personnel['pangkat'] . "\n";
        echo "- User ID: " . $personnel['user_id'] . "\n";
        echo "\nData complete - should work in profile page!\n";
    }

} catch (Exception $e) {
    echo "Error: " . $e->getMessage();
}
?>
