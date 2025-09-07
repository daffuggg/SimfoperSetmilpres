<?php
// Debug: test personnel data for user
session_start();
require_once '../../config/database.php';
require_once '../../includes/auth.php';

header('Content-Type: application/json');

if (!isLoggedIn()) {
    echo json_encode(['error' => 'Not logged in', 'session' => $_SESSION]);
    exit;
}

$userId = $_SESSION['user_id'];

try {
    $pdo = getConnection();
    
    // Test query
    $stmt = $pdo->prepare("
        SELECT 
            p.*,
            u.username,
            u.full_name as user_full_name,
            u.role
        FROM personnel p
        LEFT JOIN users u ON p.user_id = u.id
        WHERE p.user_id = ?
    ");
    $stmt->execute([$userId]);
    $personnel = $stmt->fetch();

    echo json_encode([
        'success' => true,
        'user_id' => $userId,
        'session' => $_SESSION,
        'personnel' => $personnel,
        'has_personnel' => $personnel ? true : false
    ]);

} catch (Exception $e) {
    echo json_encode(['error' => 'Database error: ' . $e->getMessage()]);
}
?>
