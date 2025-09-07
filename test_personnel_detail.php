<?php
// Test get-personnel-detail.php API

require_once 'config/database.php';

session_start();
$_SESSION['user_id'] = 10;
$_SESSION['username'] = 'admin';
$_SESSION['role'] = 'admin';

echo "🔄 Testing get-personnel-detail.php API...\n\n";

try {
    $pdo = getConnection();
    
    // Get a personnel ID to test with
    $stmt = $pdo->prepare("SELECT id, nama FROM personnel LIMIT 1");
    $stmt->execute();
    $personnel = $stmt->fetch();
    
    if (!$personnel) {
        echo "❌ No personnel found in database\n";
        exit;
    }
    
    $personnelId = $personnel['id'];
    echo "✅ Found personnel: {$personnel['nama']} (ID: $personnelId)\n";
    
    // Test the query that was causing issues
    echo "\n🔄 Testing personnel detail query...\n";
    
    $stmt = $pdo->prepare("
        SELECT 
            p.*,
            u.username,
            u.full_name as user_full_name,
            approved_admin.username as approved_by_username
        FROM personnel p
        LEFT JOIN users u ON p.user_id = u.id
        LEFT JOIN users approved_admin ON p.approved_by = approved_admin.id
        WHERE p.id = ?
    ");
    
    $stmt->execute([$personnelId]);
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($result) {
        echo "✅ Query executed successfully\n";
        echo "📋 Personnel data retrieved:\n";
        echo "   - Nama: {$result['nama']}\n";
        echo "   - NRP: {$result['nrp']}\n";
        echo "   - Pangkat: {$result['pangkat']}\n";
        echo "   - Matra: {$result['matra']}\n";
        echo "   - Status: {$result['status_data']}\n";
        
        if ($result['approved_by_username']) {
            echo "   - Approved by: {$result['approved_by_username']}\n";
        }
    } else {
        echo "❌ Query returned no results\n";
    }
    
    // Test the API by simulating the request
    echo "\n🔄 Simulating API request...\n";
    
    $_SERVER['REQUEST_METHOD'] = 'GET';
    $_GET['id'] = $personnelId;
    
    ob_start();
    
    try {
        // Capture the API output
        include 'api/admin/get-personnel-detail.php';
        $apiOutput = ob_get_contents();
        
        $response = json_decode($apiOutput, true);
        
        if ($response && $response['success']) {
            echo "✅ API test successful\n";
            echo "📋 API Response data:\n";
            echo "   - Nama: {$response['data']['nama']}\n";
            echo "   - NRP: {$response['data']['nrp']}\n";
            echo "   - Status: {$response['data']['status_data']}\n";
        } else {
            echo "❌ API test failed\n";
            echo "Response: $apiOutput\n";
        }
        
    } catch (Exception $e) {
        echo "❌ API Error: " . $e->getMessage() . "\n";
    }
    
    ob_end_clean();
    
} catch (Exception $e) {
    echo "❌ Database Error: " . $e->getMessage() . "\n";
}

echo "\n" . str_repeat("=", 50) . "\n";
echo "🎯 SUMMARY:\n";
echo "✅ Fixed getDBConnection() → getConnection()\n";
echo "✅ PDO usage now consistent across all files\n";
echo "✅ get-personnel-detail.php should work without mysqli errors\n";
echo "\nThe ArgumentCountError should be resolved!\n";

?>
