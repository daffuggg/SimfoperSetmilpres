<?php
session_start();
require_once '../../includes/auth.php';
require_once '../../config/database.php';

// Check if user is logged in and is user role
if (!isLoggedIn() || $_SESSION['role'] !== 'user') {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Access denied']);
    exit();
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit();
}

if (!isset($_POST['document_type'])) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Document type not specified']);
    exit();
}

$documentType = $_POST['document_type'];
$userId = $_SESSION['user_id'];

try {
    $pdo = getConnection();
    
    // Get personnel record
    $stmt = $pdo->prepare("SELECT id FROM personnel WHERE user_id = ?");
    $stmt->execute([$userId]);
    $personnel = $stmt->fetch();
    
    if (!$personnel) {
        echo json_encode(['success' => false, 'message' => 'Personnel record not found']);
        exit();
    }
    
    $personnelId = $personnel['id'];
    
    // Get document info before deleting
    $stmt = $pdo->prepare("
        SELECT file_name, file_path 
        FROM personnel_documents 
        WHERE personnel_id = ? AND document_type = ?
        ORDER BY uploaded_at DESC 
        LIMIT 1
    ");
    $stmt->execute([$personnelId, $documentType]);
    $document = $stmt->fetch();
    
    if (!$document) {
        echo json_encode(['success' => false, 'message' => 'Document not found']);
        exit();
    }
    
    // Delete from database
    $stmt = $pdo->prepare("
        DELETE FROM personnel_documents 
        WHERE personnel_id = ? AND document_type = ?
    ");
    $stmt->execute([$personnelId, $documentType]);
    
    // Delete physical file with proper path handling
    $filePath = $document['file_path'];
    
    // Fix path for API location (api/user/ needs to go back to root)
    if (strpos($filePath, '../../') === 0) {
        // Path is relative from pages/user/, fix for api/user/
        $actualPath = str_replace('../../', '../../', $filePath);
    } else {
        // If no relative path, assume it's just filename in uploads
        $actualPath = '../../assets/uploads/' . basename($filePath);
    }
    
    // Try to delete file
    $fileDeleted = false;
    if (file_exists($actualPath)) {
        $fileDeleted = unlink($actualPath);
    } else {
        // Try alternative path
        $alternativePath = '../../assets/uploads/' . $document['file_name'];
        if (file_exists($alternativePath)) {
            $fileDeleted = unlink($alternativePath);
        }
    }
    
    echo json_encode([
        'success' => true, 
        'message' => 'Dokumen berhasil dihapus' . ($fileDeleted ? ' (termasuk file fisik)' : ' (file fisik tidak ditemukan)'),
        'file_deleted' => $fileDeleted
    ]);
    
} catch (Exception $e) {
    error_log("Delete document error: " . $e->getMessage());
    echo json_encode([
        'success' => false, 
        'message' => 'Terjadi kesalahan saat menghapus dokumen'
    ]);
}
?>
