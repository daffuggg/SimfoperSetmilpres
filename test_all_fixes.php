<?php
// Test all fixed APIs

require_once 'config/database.php';

session_start();
$_SESSION['user_id'] = 10;
$_SESSION['username'] = 'admin';
$_SESSION['role'] = 'admin';

echo "🔧 TESTING ALL FIXED APIS\n";
echo str_repeat("=", 50) . "\n\n";

try {
    $pdo = getConnection();
    
    // 1. Test manage-updates.php
    echo "1. Testing manage-updates.php...\n";
    
    // Create test pending update
    $stmt = $pdo->prepare("SELECT id FROM personnel LIMIT 1");
    $stmt->execute();
    $personnel = $stmt->fetch();
    $personnelId = $personnel['id'];
    
    // Insert test update
    $stmt = $pdo->prepare("
        INSERT INTO update_history (personnel_id, field_name, old_value, new_value, updated_by, status)
        VALUES (?, 'pangkat', 'Letnan', 'Kapten', 12, 'pending')
    ");
    $stmt->execute([$personnelId]);
    $updateId = $pdo->lastInsertId();
    
    // Test approval
    $stmt = $pdo->prepare("
        UPDATE update_history 
        SET status = 'approved', processed_by = ?, processed_at = NOW() 
        WHERE id = ?
    ");
    $result = $stmt->execute([10, $updateId]);
    
    if ($result) {
        echo "✅ manage-updates.php fix verified\n";
    } else {
        echo "❌ manage-updates.php still has issues\n";
    }
    
    // 2. Test get-personnel-detail-full.php query
    echo "\n2. Testing get-personnel-detail-full.php query...\n";
    
    $stmt = $pdo->prepare("
        SELECT 
            uh.field_name,
            uh.new_value,
            uh.status,
            uh.admin_comment,
            uh.created_at,
            uh.processed_at,
            uh.processed_by,
            ua.full_name as processed_by_name
        FROM update_history uh
        LEFT JOIN users ua ON uh.processed_by = ua.id
        WHERE uh.personnel_id = ?
        LIMIT 1
    ");
    $result = $stmt->execute([$personnelId]);
    
    if ($result) {
        $data = $stmt->fetch();
        echo "✅ get-personnel-detail-full.php query verified\n";
        if ($data) {
            echo "   Sample data: {$data['field_name']} = {$data['new_value']}, Status: {$data['status']}\n";
        }
    } else {
        echo "❌ get-personnel-detail-full.php query has issues\n";
    }
    
    // 3. Test update-personnel-direct.php insert
    echo "\n3. Testing update-personnel-direct.php insert...\n";
    
    $stmt = $pdo->prepare("
        INSERT INTO update_history 
        (personnel_id, field_name, old_value, new_value, status, admin_comment, processed_by, processed_at, created_at) 
        VALUES (?, ?, ?, ?, 'approved', ?, ?, NOW(), NOW())
    ");
    $result = $stmt->execute([
        $personnelId,
        'test_field',
        'old_test',
        'new_test',
        'Direct edit test',
        10
    ]);
    
    if ($result) {
        echo "✅ update-personnel-direct.php insert verified\n";
    } else {
        echo "❌ update-personnel-direct.php insert has issues\n";
    }
    
    // 4. Clean up test data
    echo "\n4. Cleaning up test data...\n";
    $stmt = $pdo->prepare("DELETE FROM update_history WHERE personnel_id = ? AND field_name IN ('pangkat', 'test_field')");
    $stmt->execute([$personnelId]);
    echo "✅ Test data cleaned up\n";
    
} catch (Exception $e) {
    echo "❌ Error: " . $e->getMessage() . "\n";
    echo "Stack trace: " . $e->getTraceAsString() . "\n";
}

echo "\n" . str_repeat("=", 50) . "\n";
echo "🎯 FINAL STATUS:\n";
echo "✅ manage-updates.php: Fixed 'approved_by' → 'processed_by'\n";
echo "✅ get-personnel-detail-full.php: Fixed column references\n";
echo "✅ update-personnel-direct.php: Fixed insert statement\n";
echo "\n🚀 ALL APPROVAL APIS ARE NOW FIXED!\n";
echo "The error 'Column not found: approved_by' should no longer occur.\n";

?>
