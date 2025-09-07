<?php
session_start();
require_once '../../includes/auth.php';
require_once '../../config/database.php';

// Check if user is logged in and is user role
if (!isLoggedIn() || $_SESSION['role'] !== 'user') {
    http_response_code(403);
    exit('Access denied');
}

if (!isset($_GET['type'])) {
    http_response_code(400);
    exit('Document type not specified');
}

$documentType = $_GET['type'];
$userId = $_SESSION['user_id'];

try {
    $pdo = getConnection();
    
    // Get document info
    $stmt = $pdo->prepare("
        SELECT pd.file_name, pd.file_name as original_name, pd.file_path, 'application/octet-stream' as mime_type
        FROM personnel_documents pd
        JOIN personnel p ON pd.personnel_id = p.id
        WHERE p.user_id = ? AND pd.document_type = ? 
        ORDER BY pd.uploaded_at DESC 
        LIMIT 1
    ");
    
    $stmt->execute([$userId, $documentType]);
    $document = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$document) {
        http_response_code(404);
        exit('Document not found');
    }
    
    $filePath = $document['file_path'];
    
    // Fix path for API location (api/user/ needs to go back to root)
    if (strpos($filePath, '../../') === 0) {
        // Path is relative from pages/user/, fix for api/user/
        $filePath = str_replace('../../', '../../', $filePath);
    } else {
        // If no relative path, assume it's just filename in uploads
        $filePath = '../../assets/uploads/' . basename($filePath);
    }
    
    // Check if file exists
    if (!file_exists($filePath)) {
        // Try alternative path
        $alternativePath = '../../assets/uploads/' . $document['file_name'];
        if (file_exists($alternativePath)) {
            $filePath = $alternativePath;
        } else {
            http_response_code(404);
            exit('File not found on server: ' . $filePath);
        }
    }
    
    // Set appropriate headers
    $mimeType = 'application/octet-stream';
    
    // Detect MIME type based on file extension
    $extension = strtolower(pathinfo($document['file_name'], PATHINFO_EXTENSION));
    switch ($extension) {
        case 'jpg':
        case 'jpeg':
            $mimeType = 'image/jpeg';
            break;
        case 'png':
            $mimeType = 'image/png';
            break;
        case 'gif':
            $mimeType = 'image/gif';
            break;
        case 'pdf':
            $mimeType = 'application/pdf';
            break;
        case 'doc':
            $mimeType = 'application/msword';
            break;
        case 'docx':
            $mimeType = 'application/vnd.openxmlformats-officedocument.wordprocessingml.document';
            break;
        default:
            $mimeType = 'application/octet-stream';
    }
    
    $fileName = $document['file_name'];
    
    header('Content-Type: ' . $mimeType);
    header('Content-Disposition: inline; filename="' . $fileName . '"');
    header('Content-Length: ' . filesize($filePath));
    header('Cache-Control: private, max-age=0, must-revalidate');
    header('Pragma: public');
    
    // Output file
    readfile($filePath);
    
} catch (Exception $e) {
    error_log("View document error: " . $e->getMessage());
    http_response_code(500);
    exit('Internal server error');
}
?>
