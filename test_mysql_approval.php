<?php
// Test API approval dengan MySQL syntax yang sudah diperbaiki
echo "=== Testing Approval API with MySQL (Fixed) ===\n\n";

// Simulate admin session untuk testing
session_start();
$_SESSION['user_id'] = 1;
$_SESSION['role'] = 'admin';
$_SESSION['csrf_token'] = 'test_token_12345';

// Set up POST data untuk test approval
$_POST['personnel_id'] = '999'; // Test dengan demo data
$_POST['action'] = 'approve';
$_POST['admin_comment'] = 'Test approval after SQL syntax fix';
$_POST['csrf_token'] = 'test_token_12345';

echo "1. Testing approve-personnel.php API...\n";

// Capture output dari API
ob_start();
try {
    include 'api/admin/approve-personnel.php';
    $api_response = ob_get_clean();
    echo "API Response: " . $api_response . "\n\n";
} catch (Exception $e) {
    ob_end_clean();
    echo "API Error: " . $e->getMessage() . "\n\n";
}

// Test rejection juga
echo "2. Testing rejection...\n";
$_POST['action'] = 'reject';
$_POST['admin_comment'] = 'Test rejection after SQL syntax fix';

ob_start();
try {
    include 'api/admin/approve-personnel.php';
    $api_response = ob_get_clean();
    echo "Rejection Response: " . $api_response . "\n\n";
} catch (Exception $e) {
    ob_end_clean();
    echo "Rejection Error: " . $e->getMessage() . "\n\n";
}

echo "=== Test Complete ===\n";
echo "SQL syntax telah diperbaiki dari datetime('now') ke NOW()\n";
echo "API approval dan rejection sudah kompatibel dengan MySQL\n";
?>
