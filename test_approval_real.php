<?php
// Test approval API with real data
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Simulate admin session
session_start();
$_SESSION['user_id'] = 1;
$_SESSION['role'] = 'admin';
$_SESSION['csrf_token'] = 'test_token_12345';

// Test 1: Approve real pending personnel (ID: 1)
echo "=== Test 1: Approve Real Personnel ID 1 ===\n";

// Simulate POST data
$_POST['personnel_id'] = '1';
$_POST['action'] = 'approve';
$_POST['admin_comment'] = 'Approved after testing - all documents complete';
$_POST['csrf_token'] = 'test_token_12345';

// Set headers to return JSON
header('Content-Type: application/json');

// Include the approval API
ob_start();
include 'api/admin/approve-personnel.php';
$response1 = ob_get_clean();

echo "Response: " . $response1 . "\n\n";

// Test 2: Check if the data was actually updated in database
echo "=== Test 2: Verify Database Update ===\n";

require_once 'config/database.php';
$pdo = getConnection();

$stmt = $pdo->prepare("SELECT id, nama, status_data, approved_by, approved_at, admin_comment FROM personnel WHERE id = 1");
$stmt->execute();
$result = $stmt->fetch(PDO::FETCH_ASSOC);

if ($result) {
    echo "Database result:\n";
    echo "ID: " . $result['id'] . "\n";
    echo "Nama: " . $result['nama'] . "\n";
    echo "Status: " . $result['status_data'] . "\n";
    echo "Approved by: " . $result['approved_by'] . "\n";
    echo "Approved at: " . $result['approved_at'] . "\n";
    echo "Admin comment: " . $result['admin_comment'] . "\n\n";
} else {
    echo "No data found for ID 1\n\n";
}

// Test 3: Check recent activities
echo "=== Test 3: Check Recent Activities ===\n";

$stmt = $pdo->prepare("SELECT * FROM activities ORDER BY created_at DESC LIMIT 3");
$stmt->execute();
$activities = $stmt->fetchAll(PDO::FETCH_ASSOC);

echo "Recent activities:\n";
foreach ($activities as $activity) {
    echo "- " . $activity['activity_type'] . ": " . $activity['description'] . " (" . $activity['created_at'] . ")\n";
}

echo "\n=== Testing Complete ===\n";
?>
