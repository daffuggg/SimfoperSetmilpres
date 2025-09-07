<?php
session_start();
require_once '../../config/database.php';
require_once '../../includes/auth.php';

header('Content-Type: application/json');

try {
    // Check if user is logged in
    if (!isLoggedIn()) {
        http_response_code(401);
        echo json_encode([
            'success' => false, 
            'message' => 'Not authenticated - please login',
            'redirect' => '../../auth/login.php'
        ]);
        exit;
    }

    $user = getCurrentUser();
    
    if (!$user) {
        http_response_code(500);
        echo json_encode([
            'success' => false, 
            'message' => 'Failed to get user data',
            'redirect' => '../../auth/login.php'
        ]);
        exit;
    }

    echo json_encode([
        'success' => true,
        'user' => $user
    ]);
    
} catch (Exception $e) {
    error_log("Error in get-user-info.php: " . $e->getMessage());
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Server error occurred',
        'error' => $e->getMessage()
    ]);
}
?>