<?php
// File: api/admin/approve-personnel.php
// API untuk admin approve/reject data personnel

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
    
    $personnelId = $input['personnel_id'] ?? null;
    $action = $input['action'] ?? null; // 'approve' or 'reject'
    $comment = $input['comment'] ?? '';
    
    if (!$personnelId || !in_array($action, ['approve', 'reject'])) {
        sendResponse(false, null, 'Invalid parameters');
    }
    
    // Handle sample data (ID 999) for demonstration
    if ($personnelId == 999) {
        $status = ($action === 'approve') ? 'approved' : 'rejected';
        
        sendResponse(true, [
            'personnel_id' => $personnelId,
            'action' => $action,
            'status' => $status,
            'message' => "Sample data successfully $action (demo mode)"
        ], "Personnel successfully $action (demo mode)");
        return;
    }
    
    $pdo = getConnection();
    $adminId = $_SESSION['user_id'];
    
    // Begin transaction
    $pdo->beginTransaction();
    
    try {
        // Check if personnel exists
        $checkSql = "SELECT id, nama, nrp FROM personnel WHERE id = ?";
        $stmt = $pdo->prepare($checkSql);
        $stmt->execute([$personnelId]);
        $personnel = $stmt->fetch();
        
        if (!$personnel) {
            throw new Exception('Personnel not found or already processed');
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
        
        // Get personnel info for logging
        $stmt = $pdo->prepare("SELECT p.nama, p.nrp, u.full_name as user_name 
                              FROM personnel p 
                              LEFT JOIN users u ON p.user_id = u.id 
                              WHERE p.id = ?");
        $stmt->execute([$personnelId]);
        $personnel = $stmt->fetch();
        
        // Log activity
        logActivity($pdo, $adminId, 'PERSONNEL_' . strtoupper($action), 
                   "Personnel {$personnel['nama']} ({$personnel['nrp']}) $action" . 
                   ($comment ? " - Comment: $comment" : ""), 
                   $personnelId);
        
        // If approved, also approve any pending update history for this personnel
        if ($action === 'approve') {
            // First, get all pending changes for this personnel
            $getChangesSql = "SELECT field_name, new_value FROM update_history 
                             WHERE personnel_id = ? AND status = 'pending'";
            $stmt = $pdo->prepare($getChangesSql);
            $stmt->execute([$personnelId]);
            $pendingChanges = $stmt->fetchAll();
            
            // Apply each change to the personnel table
            if (!empty($pendingChanges)) {
                $updateFields = [];
                $updateValues = [];
                
                foreach ($pendingChanges as $change) {
                    $fieldName = $change['field_name'];
                    $newValue = $change['new_value'];
                    
                    // Add field to update array
                    $updateFields[] = "$fieldName = ?";
                    $updateValues[] = $newValue;
                }
                
                if (!empty($updateFields)) {
                    // Update personnel table with new values
                    $updatePersonnelSql = "UPDATE personnel SET " . 
                                         implode(', ', $updateFields) . 
                                         ", updated_at = NOW() WHERE id = ?";
                    $updateValues[] = $personnelId;
                    
                    $stmt = $pdo->prepare($updatePersonnelSql);
                    $stmt->execute($updateValues);
                    
                    // Log the applied changes
                    logActivity($pdo, $adminId, 'PERSONNEL_CHANGES_APPLIED', 
                               "Applied " . count($pendingChanges) . " field changes to personnel {$personnel['nama']}", 
                               $personnelId);
                }
            }
            
            // Then update the status of update_history records
            $updateHistorySql = "UPDATE update_history SET 
                                status = 'approved',
                                processed_by = ?,
                                processed_at = NOW()
                                WHERE personnel_id = ? AND status = 'pending'";
            
            $stmt = $pdo->prepare($updateHistorySql);
            $stmt->execute([$adminId, $personnelId]);
        }
        
        $pdo->commit();
        
        sendResponse(true, [
            'personnel_id' => $personnelId,
            'action' => $action,
            'status' => $status
        ], "Personnel successfully $action");
        
    } catch (Exception $e) {
        $pdo->rollback();
        throw $e;
    }
    
} catch (Exception $e) {
    error_log("Admin approve API error: " . $e->getMessage());
    sendResponse(false, null, 'Error processing request: ' . $e->getMessage());
}
?>
