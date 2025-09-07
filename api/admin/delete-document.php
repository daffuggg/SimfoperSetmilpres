<?php
// File: api/admin/delete-document.php
// API untuk hapus dokumen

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
    $input = json_decode(file_get_contents('php://input'), true);
    $documentId = $input['document_id'] ?? 0;
    
    if ($documentId <= 0) {
        sendResponse(false, null, 'Invalid document ID');
    }
    
    $pdo = getConnection();
    
    // Get document info before deletion
    $stmt = $pdo->prepare("
        SELECT pd.*, p.nama as personnel_name, p.nrp
        FROM personnel_documents pd
        LEFT JOIN personnel p ON pd.personnel_id = p.id
        WHERE pd.id = ?
    ");
    $stmt->execute([$documentId]);
    $document = $stmt->fetch();
    
    if (!$document) {
        sendResponse(false, null, 'Document not found');
    }
    
    $pdo->beginTransaction();
    
    try {
        // Delete from database
        $stmt = $pdo->prepare("DELETE FROM personnel_documents WHERE id = ?");
        $stmt->execute([$documentId]);
        
        if ($stmt->rowCount() === 0) {
            throw new Exception('Failed to delete document from database');
        }
        
        // Delete physical file
        $filePath = '../../' . $document['file_path'];
        if (file_exists($filePath)) {
            if (!unlink($filePath)) {
                // Log warning but don't fail the transaction
                error_log("Failed to delete physical file: " . $filePath);
            }
        }
        
        // Log activity
        logActivity($pdo, $_SESSION['user_id'], 'DOCUMENT_DELETE', 
                   "Deleted document: {$document['file_name']} for {$document['personnel_name']}", 
                   $document['personnel_id']);
        
        $pdo->commit();
        
        sendResponse(true, [
            'document_id' => $documentId,
            'file_name' => $document['file_name']
        ], 'Document deleted successfully');
        
    } catch (Exception $e) {
        $pdo->rollback();
        throw $e;
    }
    
} catch (Exception $e) {
    error_log("Delete document error: " . $e->getMessage());
    sendResponse(false, null, 'Failed to delete document: ' . $e->getMessage());
}
?>
