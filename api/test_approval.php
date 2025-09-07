<?php
session_start();

// Set admin session
$_SESSION['user_id'] = 1;
$_SESSION['username'] = 'admin';
$_SESSION['role'] = 'admin';

// Simulate POST request
$_SERVER['REQUEST_METHOD'] = 'POST';

// Include the API
require_once '../config/database.php';
require_once '../config/functions.php';
require_once '../includes/auth.php';

// Get JSON input (simulate)
$input = [
    'personnel_id' => 1,
    'action' => 'approve',
    'comment' => 'Test approval for real personnel'
];

if (!$input['personnel_id'] || !in_array($input['action'], ['approve', 'reject'])) {
    echo json_encode(['success' => false, 'message' => 'Invalid parameters']);
    exit;
}

try {
    $pdo = getConnection();
    $adminId = $_SESSION['user_id'];
    $personnelId = $input['personnel_id'];
    $action = $input['action'];
    $comment = $input['comment'];
    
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
        
        // Update personnel status
        $status = ($action === 'approve') ? 'approved' : 'rejected';
        
        $sql = "UPDATE personnel SET 
                status_data = ?, 
                approved_by = ?, 
                approved_at = NOW(),
                admin_comment = ?
                WHERE id = ?";
        
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$status, $adminId, $comment, $personnelId]);
        
        if ($stmt->rowCount() === 0) {
            throw new Exception('Personnel not found or already processed');
        }
        
        // Log activity
        $logResult = logActivity($pdo, $adminId, 'PERSONNEL_' . strtoupper($action), 
                   "Personnel {$personnel['nama']} ({$personnel['nrp']}) $action" . 
                   ($comment ? " - Comment: $comment" : ""), 
                   $personnelId);
        
        // If approved, also approve any pending update history for this personnel
        if ($action === 'approve') {
            $updateHistorySql = "UPDATE update_history SET 
                                status = 'approved',
                                processed_by = ?,
                                processed_at = NOW()
                                WHERE personnel_id = ? AND status = 'pending'";
            
            $stmt = $pdo->prepare($updateHistorySql);
            $stmt->execute([$adminId, $personnelId]);
        }
        
        $pdo->commit();
        
        echo json_encode([
            'success' => true,
            'data' => [
                'personnel_id' => $personnelId,
                'action' => $action,
                'status' => $status
            ],
            'message' => "Personnel successfully $action"
        ], JSON_PRETTY_PRINT);
        
    } catch (Exception $e) {
        $pdo->rollback();
        throw $e;
    }
    
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'message' => 'Error processing request: ' . $e->getMessage()
    ], JSON_PRETTY_PRINT);
}
?>
