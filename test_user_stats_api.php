<?php
// Test API get-statistics.php
session_start();

// Simulate user session
$_SESSION['user_id'] = 15;
$_SESSION['username'] = 'budisantoso';
$_SESSION['role'] = 'user';

echo "Testing API get-statistics.php...\n\n";

// Capture output
ob_start();
include 'api/user/get-statistics.php';
$output = ob_get_clean();

echo "API Response:\n";
echo $output . "\n\n";

// Parse JSON to verify structure
$data = json_decode($output, true);

if ($data && $data['success']) {
    echo "✅ API Success!\n";
    echo "Response Structure:\n";
    echo "- success: " . ($data['success'] ? 'true' : 'false') . "\n";
    echo "- data.stats.total_personnel: " . $data['data']['stats']['total_personnel'] . "\n";
    echo "- data.stats.total_tni: " . $data['data']['stats']['total_tni'] . "\n";
    echo "- data.stats.total_polri: " . $data['data']['stats']['total_polri'] . "\n";
    echo "- data.stats.total_active: " . $data['data']['stats']['total_active'] . "\n";
} else {
    echo "❌ API Error: " . ($data['message'] ?? 'Unknown error') . "\n";
}
?>
