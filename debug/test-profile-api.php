<?php
// Test API profile with session
session_start();

// Set user session
$_SESSION['user_id'] = 12;
$_SESSION['username'] = 'user';
$_SESSION['role'] = 'user';

// Set header
header('Content-Type: application/json');

// Include required files
require_once '../config/database.php';
require_once '../config/functions.php';
require_once '../includes/auth.php';

// Check user session
if (!isLoggedIn()) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

$userId = $_SESSION['user_id'];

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
    $stmt->execute([$userId]);
    $personnel = $stmt->fetch();

    if (!$personnel) {
        // User belum punya data personnel, return empty structure
        echo json_encode([
            'success' => true,
            'profile' => null,
            'has_data' => false,
            'pending_changes' => [],
            'documents' => [],
            'calculated_fields' => []
        ]);
        exit;
    }

    // Return data
    echo json_encode([
        'success' => true,
        'profile' => $personnel,
        'has_data' => true,
        'pending_changes' => [],
        'documents' => [],
        'calculated_fields' => []
    ]);

} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => 'Failed to load profile data: ' . $e->getMessage()]);
}
?>
