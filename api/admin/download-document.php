<?php
// File: api/admin/download-document.php
// API untuk download dokumen

session_start();
require_once '../../config/database.php';
require_once '../../includes/auth.php';

// Check admin access
if (!isLoggedIn() || !isAdmin()) {
    http_response_code(403);
    exit('Unauthorized access');
}

$documentId = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($documentId <= 0) {
    http_response_code(400);
    exit('Invalid document ID');
}

try {
    $pdo = getConnection();
    
    // Get document info
    $stmt = $pdo->prepare("
        SELECT pd.*, p.nama as personnel_name, p.nrp
        FROM personnel_documents pd
        LEFT JOIN personnel p ON pd.personnel_id = p.id
        WHERE pd.id = ?
    ");
    $stmt->execute([$documentId]);
    $document = $stmt->fetch();
    
    if (!$document) {
        http_response_code(404);
        exit('Document not found');
    }
    
    $filePath = '../../' . $document['file_path'];
    
    if (!file_exists($filePath)) {
        http_response_code(404);
        exit('File not found on server');
    }
    
    // Log download activity
    require_once '../../config/functions.php';
    logActivity($pdo, $_SESSION['user_id'], 'DOCUMENT_DOWNLOAD', 
               "Downloaded document: {$document['file_name']} for {$document['personnel_name']}", 
               $document['personnel_id']);
    
    // Set headers for download
    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $mimeType = finfo_file($finfo, $filePath);
    finfo_close($finfo);
    
    header('Content-Type: ' . $mimeType);
    header('Content-Disposition: attachment; filename="' . $document['file_name'] . '"');
    header('Content-Length: ' . filesize($filePath));
    header('Cache-Control: must-revalidate');
    header('Pragma: no-cache');
    header('Expires: 0');
    
    // Output file
    readfile($filePath);
    exit;
    
} catch (Exception $e) {
    error_log("Download document error: " . $e->getMessage());
    http_response_code(500);
    exit('Failed to download document');
}
?>
