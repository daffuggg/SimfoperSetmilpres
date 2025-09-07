<?php
// Test approval functionality with correct paths

require_once 'config/database.php';
require_once 'config/functions.php';

session_start();

// Mock admin session
$_SESSION['user_id'] = 1;
$_SESSION['username'] = 'admin';
$_SESSION['role'] = 'admin';

try {
    $pdo = getConnection();
    echo "✅ Database connection successful\n";
    
    // Check if we have personnel data to approve
    $stmt = $pdo->prepare("SELECT id, nama, nrp, status_data FROM personnel LIMIT 1");
    $stmt->execute();
    $personnel = $stmt->fetch();
    
    if (!$personnel) {
        echo "❌ No personnel found in database\n";
        exit;
    }
    
    $personnelId = $personnel['id'];
    echo "✅ Found personnel: {$personnel['nama']} (ID: $personnelId, Status: {$personnel['status_data']})\n";
    
    // Test approval process step by step
    echo "\n🔄 Testing approval process...\n";
    
    $adminId = 1;
    $action = 'approve';
    $comment = 'Test approval';
    $status = 'approved';
    
    // Begin transaction
    $pdo->beginTransaction();
    
    try {
        // Check if personnel exists
        $checkSql = "SELECT id, nama, nrp FROM personnel WHERE id = ?";
        $stmt = $pdo->prepare($checkSql);
        $stmt->execute([$personnelId]);
        $personnel = $stmt->fetch();
        
        if (!$personnel) {
            throw new Exception('Personnel not found');
        }
        
        echo "✅ Personnel check passed\n";
        
        // Update personnel status
        $sql = "UPDATE personnel SET 
                status_data = ?, 
                approved_by = ?, 
                approved_at = NOW(),
                admin_comment = ?
                WHERE id = ?";
        
        echo "🔄 Executing SQL: $sql\n";
        echo "📝 Parameters: [$status, $adminId, $comment, $personnelId]\n";
        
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
        
        // Verify the update
        $stmt = $pdo->prepare("SELECT status_data, approved_by, approved_at, admin_comment FROM personnel WHERE id = ?");
        $stmt->execute([$personnelId]);
        $result = $stmt->fetch();
        
        echo "\n📋 Final personnel status:\n";
        echo "   Status: {$result['status_data']}\n";
        echo "   Approved by: {$result['approved_by']}\n";
        echo "   Approved at: {$result['approved_at']}\n";
        echo "   Comment: {$result['admin_comment']}\n";
        
    } catch (Exception $e) {
        $pdo->rollback();
        echo "❌ Transaction rolled back due to error: " . $e->getMessage() . "\n";
        throw $e;
    }
    
} catch (Exception $e) {
    echo "❌ Error: " . $e->getMessage() . "\n";
    
    // Check table structure
    echo "\n🔍 Checking personnel table structure...\n";
    try {
        $stmt = $pdo->query("DESCRIBE personnel");
        $columns = $stmt->fetchAll();
        
        echo "Personnel table columns:\n";
        foreach ($columns as $column) {
            echo "  - {$column['Field']} ({$column['Type']})\n";
        }
        
        // Check for approved_by column specifically
        $hasApprovedBy = false;
        foreach ($columns as $column) {
            if ($column['Field'] === 'approved_by') {
                $hasApprovedBy = true;
                break;
            }
        }
        
        echo "\n" . ($hasApprovedBy ? "✅" : "❌") . " approved_by column exists: " . ($hasApprovedBy ? "YES" : "NO") . "\n";
        
    } catch (Exception $e2) {
        echo "❌ Could not check table structure: " . $e2->getMessage() . "\n";
    }
}
?>
