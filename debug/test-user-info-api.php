<?php
// debug/test-user-info-api.php
// Test user info API

session_start();
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';

header('Content-Type: text/plain');

echo "=== TESTING USER INFO API ===\n\n";

// Check session
echo "1. Checking session...\n";
echo "Session ID: " . session_id() . "\n";
echo "User ID: " . ($_SESSION['user_id'] ?? 'not set') . "\n";
echo "Role: " . ($_SESSION['role'] ?? 'not set') . "\n";
echo "Full Name: " . ($_SESSION['full_name'] ?? 'not set') . "\n";
echo "Is Logged In: " . (isLoggedIn() ? 'YES' : 'NO') . "\n\n";

// Test getCurrentUser function
echo "2. Testing getCurrentUser function...\n";
$user = getCurrentUser();
if ($user) {
    echo "✅ getCurrentUser successful:\n";
    echo json_encode($user, JSON_PRETTY_PRINT) . "\n\n";
} else {
    echo "❌ getCurrentUser failed\n\n";
}

// Test the exact API response
echo "3. Testing API response...\n";
if (!isLoggedIn()) {
    echo "❌ Not authenticated\n";
} else {
    $response = [
        'success' => true,
        'user' => getCurrentUser()
    ];
    echo "✅ API Response:\n";
    echo json_encode($response, JSON_PRETTY_PRINT) . "\n";
}

echo "\n=== TEST COMPLETED ===\n";
?>
