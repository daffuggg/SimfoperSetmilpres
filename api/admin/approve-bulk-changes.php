<?php
// api/admin/approve-bulk-changes.php
// API untuk admin menyetujui/menolak beberapa perubahan data sekaligus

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
    
    // Validate input
    $changeIds = $input['change_ids'] ?? [];
    $action = $input['action'] ?? null; // 'approve' or 'reject'
    $comment = $input['comment'] ?? '';
    
    if (empty($changeIds) || !is_array($changeIds) || !in_array($action, ['approve', 'reject'])) {
        sendResponse(false, null, 'Invalid parameters');
    }
    
    // For reject action, comment is required
    if ($action === 'reject' && empty($comment)) {
        sendResponse(false, null, 'Comment is required for rejection');
    }
    
    $pdo = getConnection();
    $adminId = $_SESSION['user_id'];
    
    // Begin transaction
    $pdo->beginTransaction();
    
    try {
        $processed = 0;
        $personnelIds = []; // Track affected personnel IDs
        
        foreach ($changeIds as $changeId) {
            // Get the change details
            $stmt = $pdo->prepare("
                SELECT uh.*, p.nama, p.nrp
                FROM update_history uh
                JOIN personnel p ON uh.personnel_id = p.id
                WHERE uh.id = ? AND uh.status = 'pending'
            ");
            $stmt->execute([$changeId]);
            $change = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if (!$change) {
                continue; // Skip if not found or already processed
            }
            
            $personnelId = $change['personnel_id'];
            $personnelIds[$personnelId] = $personnelId; // Track unique personnel IDs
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
            logActivity($pdo, $adminId, 'FIELD_CHANGE_BULK_' . strtoupper($action), 
                       "Field change {$change['field_name']} for personnel {$change['nama']} ({$change['nrp']}) $action in bulk operation" . 
                       ($comment ? " - Comment: $comment" : ""), 
                       $personnelId);
            
            $processed++;
        }
        
        // Process affected personnel status
        foreach ($personnelIds as $personnelId) {
            // Check for any remaining pending changes
            $stmt = $pdo->prepare("
                SELECT COUNT(*) AS pending_count
                FROM update_history
                WHERE personnel_id = ? AND status = 'pending'
            ");
            $stmt->execute([$personnelId]);
            $result = $stmt->fetch(PDO::FETCH_ASSOC);
            $pendingCount = (int)$result['pending_count'];
            
            // If no more pending changes, update personnel status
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
        }
        
        $pdo->commit();
        
        sendResponse(true, [
            'processed_count' => $processed,
            'action' => $action,
            'affected_personnel' => count($personnelIds)
        ], "Successfully " . ($action === 'approve' ? 'approved' : 'rejected') . " $processed changes");
        
    } catch (Exception $e) {
        // Rollback transaction on error
        $pdo->rollBack();
        throw $e;
    }
} catch (Exception $e) {
    error_log("Error in approve-bulk-changes.php: " . $e->getMessage());
    sendResponse(false, null, 'Server error: ' . $e->getMessage(), 500);
}
?>