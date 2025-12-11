<?php
// api/admin/manage-updates.php
session_start();
require_once '../../config/database.php';
require_once '../../config/functions.php';
require_once '../../includes/auth.php';

header('Content-Type: application/json');

// Check if user is logged in and is admin
if (!isLoggedIn() || $_SESSION['role'] !== 'admin') {
    sendResponse(false, null, 'Unauthorized', 401);
}

try {
    $pdo = getConnection();
    
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        sendResponse(false, null, 'Method not allowed', 405);
    }
    
    $input = json_decode(file_get_contents('php://input'), true);
    $action = $input['action'] ?? '';
    $personnel_id = $input['personnel_id'] ?? 0;
    $admin_id = $_SESSION['user_id'];
    $comment = $input['comment'] ?? '';
    
    if (!in_array($action, ['approve', 'reject'])) {
        sendResponse(false, null, 'Invalid action', 400);
    }
    
    if (!$personnel_id) {
        sendResponse(false, null, 'Personnel ID required', 400);
    }
    
    $pdo->beginTransaction();
    
    if ($action === 'approve') {
        // Get all pending updates for this personnel
        $stmt = $pdo->prepare("
            SELECT * FROM update_history 
            WHERE personnel_id = ? AND status = 'pending'
            ORDER BY created_at ASC
        ");
        $stmt->execute([$personnel_id]);
        $updates = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        if (empty($updates)) {
            $pdo->rollBack();
            sendResponse(false, null, 'No pending updates found', 404);
        }
        
        // Apply updates to personnel table
        foreach ($updates as $update) {
            $field = $update['field_name'];
            $newValue = $update['new_value'];
            
            // Update personnel table
            $updateSql = "UPDATE personnel SET $field = ?, updated_at = NOW() WHERE id = ?";
            $stmt = $pdo->prepare($updateSql);
            $stmt->execute([$newValue, $personnel_id]);
            
            // Mark update as approved
            $stmt = $pdo->prepare("
                UPDATE update_history 
                SET status = 'approved', processed_by = ?, processed_at = NOW() 
                WHERE id = ?
            ");
            $stmt->execute([$admin_id, $update['id']]);
        }
        
        // Log activity
        $stmt = $pdo->prepare("
            INSERT INTO activity_log (user_id, personnel_id, action, description, created_at)
            VALUES (?, ?, 'approve_updates', 'Approved " . count($updates) . " pending updates', NOW())
        ");
        $stmt->execute([$admin_id, $personnel_id]);
        
        $pdo->commit();
        sendResponse(true, null, 'Updates approved successfully', 200);
        
    } else if ($action === 'reject') {
        // Mark all pending updates as rejected
        $stmt = $pdo->prepare("
            UPDATE update_history 
            SET status = 'rejected', processed_by = ?, processed_at = NOW(), admin_comment = ?
            WHERE personnel_id = ? AND status = 'pending'
        ");
        $stmt->execute([$admin_id, $comment, $personnel_id]);
        
        $affected = $stmt->rowCount();
        
        if ($affected === 0) {
            $pdo->rollBack();
            sendResponse(false, null, 'No pending updates found', 404);
        }
        
        // Log activity
        // Tambahkan alasan ke log jika ada
        $description = 'Rejected ' . $affected . ' pending updates';
        if (!empty($comment)) {
            $description .= " - Alasan: " . substr($comment, 0, 100);
            if (strlen($comment) > 100) $description .= "...";
        }
        
        $stmt = $pdo->prepare("
            INSERT INTO activity_log (user_id, personnel_id, action, description, created_at)
            VALUES (?, ?, 'reject_updates', ?, NOW())
        ");
        $stmt->execute([$admin_id, $personnel_id, $description]);
        
        $pdo->commit();
        sendResponse(true, null, 'Updates rejected successfully', 200);
    }
    
} catch (Exception $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log("Manage updates error: " . $e->getMessage());
    sendResponse(false, null, 'Error processing updates', 500);
}
?>
