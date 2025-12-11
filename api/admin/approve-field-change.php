<?php
// File: api/admin/approve-field-change.php
// API untuk admin approve/reject perubahan data per bidang

session_start();
require_once '../../config/database.php';
require_once '../../config/functions.php';
require_once '../../includes/auth.php';

header('Content-Type: application/json');

// Only accept POST requests
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    sendResponse(false, null, 'Method not allowed', 405);
}

// Check admin access
if (!isLoggedIn() || !isAdmin()) {
    sendResponse(false, null, 'Unauthorized access', 403);
}

try {
    // Get JSON input
    $input = json_decode(file_get_contents('php://input'), true);
    
    $changeId = $input['change_id'] ?? null;
    $action = $input['action'] ?? null; // 'approve' or 'reject'
    $comment = $input['comment'] ?? '';
    
    if (!$changeId || !in_array($action, ['approve', 'reject'])) {
        sendResponse(false, null, 'Invalid parameters');
    }
    
    $pdo = getConnection();
    $adminId = $_SESSION['user_id'];
    
    // Begin transaction
    $pdo->beginTransaction();
    
    try {
        // First, get the change details
        $stmt = $pdo->prepare("
            SELECT uh.*, p.nama, p.nrp
            FROM update_history uh
            JOIN personnel p ON uh.personnel_id = p.id
            WHERE uh.id = ? AND uh.status = 'pending'
        ");
        $stmt->execute([$changeId]);
        $change = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$change) {
            throw new Exception('Change not found or already processed');
        }
        
        $personnelId = $change['personnel_id'];
        $fieldName = $change['field_name'];
        $newValue = $change['new_value'];
        
        // Update the change status
        $status = ($action === 'approve') ? 'approved' : 'rejected';
        
        $updateHistorySql = "UPDATE update_history SET 
                           status = ?, 
                           processed_by = ?, 
                           processed_at = NOW(),
                           admin_comment = ?
                           WHERE id = ?";
        
        $stmt = $pdo->prepare($updateHistorySql);
        $stmt->execute([$status, $adminId, $comment, $changeId]);
        
        // If approved, update the personnel field
        if ($action === 'approve') {
            $updateFieldSql = "UPDATE personnel SET 
                              $fieldName = ?,
                              updated_at = NOW()
                              WHERE id = ?";
            
            $stmt = $pdo->prepare($updateFieldSql);
            $stmt->execute([$newValue, $personnelId]);
        }
        
        // Log the action
        logActivity($pdo, $adminId, 'FIELD_CHANGE_' . strtoupper($action), 
                   "Field change {$change['field_name']} for personnel {$change['nama']} ({$change['nrp']}) $action" . 
                   ($comment ? " - Comment: $comment" : ""), 
                   $personnelId);
        
        // Check if all changes are processed
        $stmt = $pdo->prepare("
            SELECT COUNT(*) AS pending_count
            FROM update_history
            WHERE personnel_id = ? AND status = 'pending'
        ");
        $stmt->execute([$personnelId]);
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        $pendingCount = (int)$result['pending_count'];
        
        // If no more pending changes, update personnel status_data field
        if ($pendingCount === 0) {
            // Count approved vs rejected
            $stmt = $pdo->prepare("
                SELECT 
                    SUM(CASE WHEN status = 'approved' THEN 1 ELSE 0 END) AS approved_count,
                    SUM(CASE WHEN status = 'rejected' THEN 1 ELSE 0 END) AS rejected_count
                FROM update_history
                WHERE personnel_id = ? AND processed_by = ? AND processed_at >= DATE_SUB(NOW(), INTERVAL 1 DAY)
            ");
            $stmt->execute([$personnelId, $adminId]);
            $counts = $stmt->fetch(PDO::FETCH_ASSOC);
            
            // Determine overall status
            $overallStatus = ($counts['approved_count'] > 0) ? 'approved' : 'rejected';
            
            // Update personnel status
            $stmt = $pdo->prepare("
                UPDATE personnel 
                SET status_data = ?, 
                    approved_by = ?,
                    approved_at = NOW()
                WHERE id = ?
            ");
            $stmt->execute([$overallStatus, $adminId, $personnelId]);
        }
        
        $pdo->commit();
        
        sendResponse(true, [
            'change_id' => $changeId,
            'action' => $action,
            'status' => $status,
            'field_name' => $fieldName,
            'personnel_id' => $personnelId,
            'pending_count' => $pendingCount,
            'all_processed' => ($pendingCount === 0)
        ], "Field change successfully $action");
        
    } catch (Exception $e) {
        // Rollback transaction on error
        $pdo->rollBack();
        throw $e;
    }
} catch (Exception $e) {
    error_log("Error in approve-field-change.php: " . $e->getMessage());
    sendResponse(false, null, 'Server error: ' . $e->getMessage(), 500);
}
?>