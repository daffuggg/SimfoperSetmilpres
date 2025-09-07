<?php
// Test the search API directly with proper authentication simulation
session_start();

// Simulate admin login
$_SESSION['user_id'] = 1;
$_SESSION['role'] = 'admin';
$_SESSION['username'] = 'admin';

// Set search parameters
$_GET['nama'] = 'sari';

echo "=== Testing Search API for 'sari' ===\n";
echo "Session data: " . json_encode($_SESSION) . "\n";
echo "GET parameters: " . json_encode($_GET) . "\n\n";

// Capture output
ob_start();
include 'api/user/search-personnel.php';
$output = ob_get_clean();

echo "API Response:\n";
echo $output . "\n";

// Test for existing names
echo "\n=== Testing Search API for 'user' ===\n";
$_GET['nama'] = 'user';
ob_start();
include 'api/user/search-personnel.php';
$output = ob_get_clean();
echo "API Response:\n";
echo $output . "\n";

// Test for budi (should return empty)
echo "\n=== Testing Search API for 'budi' ===\n";
$_GET['nama'] = 'budi';
ob_start();
include 'api/user/search-personnel.php';
$output = ob_get_clean();
echo "API Response:\n";
echo $output . "\n";
?>
