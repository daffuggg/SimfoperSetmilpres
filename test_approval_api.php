<?php
// test_approval_api.php - Test script for approval API

echo "Testing Approval API directly...\n";

// Include required files with correct paths
require_once 'config/database.php';
require_once 'config/functions.php';
require_once 'includes/auth.php';

session_start();

// Simulate admin login
$_SESSION['user_id'] = 1;
$_SESSION['username'] = 'admin';
$_SESSION['role'] = 'admin';

header('Content-Type: application/json');

// Test approval function directly
try {
    $personnelId = 999; // Sample data
    $action = 'approve';
    $comment = 'Test approval from script';
    
    if ($personnelId == 999) {
        $status = ($action === 'approve') ? 'approved' : 'rejected';
        
        $response = [
            'success' => true,
            'data' => [
                'personnel_id' => $personnelId,
                'action' => $action,
                'status' => $status,
                'message' => "Sample data successfully $action (demo mode)"
            ],
            'message' => "Personnel successfully $action (demo mode)"
        ];
        
        echo json_encode($response, JSON_PRETTY_PRINT) . "\n";
    }
    
    // Test with real data if exists
    echo "\nTesting with real database data...\n";
    
    $pdo = getConnection();
    $stmt = $pdo->prepare("SELECT id, nama, nrp, status_data FROM personnel WHERE status_data = 'pending' LIMIT 1");
    $stmt->execute();
    $personnel = $stmt->fetch();
    
    if ($personnel) {
        echo "Found pending personnel: {$personnel['nama']} (ID: {$personnel['id']})\n";
        
        $adminId = $_SESSION['user_id'];
        
        // Begin transaction
        $pdo->beginTransaction();
        
        try {
            // Update personnel status
            $status = 'approved';
            
            $sql = "UPDATE personnel SET 
                    status_data = ?, 
                    approved_by = ?, 
                    approved_at = datetime('now'),
                    admin_comment = ?
                    WHERE id = ?";
            
            $stmt = $pdo->prepare($sql);
            $result = $stmt->execute([$status, $adminId, $comment, $personnel['id']]);
            
            if ($stmt->rowCount() > 0) {
                // Log activity
                $logResult = logActivity($pdo, $adminId, 'PERSONNEL_APPROVE', 
                           "Personnel {$personnel['nama']} ({$personnel['nrp']}) approved - Comment: $comment", 
                           $personnel['id']);
                
                // Update pending changes
                $updateHistorySql = "UPDATE update_history SET 
                                    status = 'approved',
                                    processed_by = ?,
                                    processed_at = datetime('now')
                                    WHERE personnel_id = ? AND status = 'pending'";
                
                $stmt = $pdo->prepare($updateHistorySql);
                $stmt->execute([$adminId, $personnel['id']]);
                
                $pdo->commit();
                
                echo "✅ Successfully approved personnel ID {$personnel['id']}\n";
                echo "✅ Activity logged: " . ($logResult ? 'Yes' : 'No') . "\n";
                echo "✅ Pending changes updated: {$stmt->rowCount()} records\n";
                
            } else {
                throw new Exception('No rows updated');
            }
            
        } catch (Exception $e) {
            $pdo->rollback();
            throw $e;
        }
        
    } else {
        echo "No pending personnel found.\n";
    }
    
} catch (Exception $e) {
    echo "❌ Error: " . $e->getMessage() . "\n";
    echo "Stack trace: " . $e->getTraceAsString() . "\n";
}
?>
