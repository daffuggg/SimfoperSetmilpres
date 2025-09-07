<?php
// Test approval with correct admin ID

require_once 'config/database.php';
require_once 'config/functions.php';

session_start();

// Use correct admin ID from database
$_SESSION['user_id'] = 10; // Admin user with ID 10
$_SESSION['username'] = 'admin';
$_SESSION['role'] = 'admin';

try {
    $pdo = getConnection();
    echo "✅ Database connection successful\n";
    
    // Get a personnel to test with
    $stmt = $pdo->prepare("SELECT id, nama, nrp, status_data FROM personnel LIMIT 1");
    $stmt->execute();
    $personnel = $stmt->fetch();
    
    if (!$personnel) {
        echo "❌ No personnel found in database\n";
        exit;
    }
    
    $personnelId = $personnel['id'];
    echo "✅ Found personnel: {$personnel['nama']} (ID: $personnelId, Status: {$personnel['status_data']})\n";
    
    // Test approval process
    echo "\n🔄 Testing approval process with correct admin ID...\n";
    
    $adminId = 10; // Correct admin ID
    $action = 'approve';
    $comment = 'Test approval with correct admin ID';
    $status = 'approved';
    
    // Begin transaction
    $pdo->beginTransaction();
    
    try {
        // Update personnel status
        $sql = "UPDATE personnel SET 
                status_data = ?, 
                approved_by = ?, 
                approved_at = NOW(),
                admin_comment = ?
                WHERE id = ?";
        
        $stmt = $pdo->prepare($sql);
        $result = $stmt->execute([$status, $adminId, $comment, $personnelId]);
        
        if (!$result) {
            $errorInfo = $stmt->errorInfo();
            throw new Exception("SQL Error: " . json_encode($errorInfo));
        }
        
        echo "✅ Personnel status updated successfully\n";
        echo "📊 Rows affected: " . $stmt->rowCount() . "\n";
        
        // Test update_history approval
        echo "\n🔄 Testing update_history approval...\n";
        
        // Check if there are pending updates
        $getChangesSql = "SELECT field_name, new_value FROM update_history 
                         WHERE personnel_id = ? AND status = 'pending'";
        $stmt = $pdo->prepare($getChangesSql);
        $stmt->execute([$personnelId]);
        $pendingChanges = $stmt->fetchAll();
        
        echo "📊 Found " . count($pendingChanges) . " pending changes\n";
        
        if (!empty($pendingChanges)) {
            // Update the status of update_history records
            $updateHistorySql = "UPDATE update_history SET 
                                status = 'approved',
                                processed_by = ?,
                                processed_at = NOW()
                                WHERE personnel_id = ? AND status = 'pending'";
            
            $stmt = $pdo->prepare($updateHistorySql);
            $result = $stmt->execute([$adminId, $personnelId]);
            
            if (!$result) {
                $errorInfo = $stmt->errorInfo();
                throw new Exception("Update history SQL Error: " . json_encode($errorInfo));
            }
            
            echo "✅ Update history approved successfully\n";
            echo "📊 History rows affected: " . $stmt->rowCount() . "\n";
        }
        
        $pdo->commit();
        echo "✅ Transaction committed successfully\n";
        
        // Verify the final result
        $stmt = $pdo->prepare("SELECT status_data, approved_by, approved_at, admin_comment FROM personnel WHERE id = ?");
        $stmt->execute([$personnelId]);
        $result = $stmt->fetch();
        
        echo "\n📋 Final personnel status:\n";
        echo "   Status: {$result['status_data']}\n";
        echo "   Approved by: {$result['approved_by']}\n";
        echo "   Approved at: {$result['approved_at']}\n";
        echo "   Comment: {$result['admin_comment']}\n";
        
        echo "\n✅ Approval process completed successfully!\n";
        
    } catch (Exception $e) {
        $pdo->rollback();
        echo "❌ Transaction rolled back due to error: " . $e->getMessage() . "\n";
        throw $e;
    }
    
} catch (Exception $e) {
    echo "❌ Error: " . $e->getMessage() . "\n";
}

// Test the actual API endpoint
echo "\n" . str_repeat("=", 50) . "\n";
echo "🔄 Testing actual approval API endpoint...\n";

// Simulate API call
$testData = [
    'personnel_id' => $personnel['id'],
    'action' => 'approve',
    'comment' => 'API test approval'
];

$url = 'http://localhost/api/admin/approve-personnel.php';
$postData = json_encode($testData);

$ch = curl_init();
curl_setopt($ch, CURLOPT_URL, $url);
curl_setopt($ch, CURLOPT_POST, 1);
curl_setopt($ch, CURLOPT_POSTFIELDS, $postData);
curl_setopt($ch, CURLOPT_HTTPHEADER, [
    'Content-Type: application/json',
    'Content-Length: ' . strlen($postData)
]);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_COOKIEJAR, 'cookies.txt');
curl_setopt($ch, CURLOPT_COOKIEFILE, 'cookies.txt');

$response = curl_exec($ch);
$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

echo "HTTP Code: $httpCode\n";
echo "Response: $response\n";

?>
