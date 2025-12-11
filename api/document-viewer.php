<?php
/**
 * Unified Document Viewer and Manager
 * Handles document viewing, downloading, and access control for both admin and user roles
 */

session_start();
require_once '../includes/auth.php';
require_once '../config/database.php';
require_once '../config/functions.php';

// Set error handling
ini_set('display_errors', 0);
error_reporting(E_ALL);
ini_set('log_errors', 1);

// Verify authentication
if (!isLoggedIn()) {
    http_response_code(403);
    exit('Unauthorized access');
}

// Get parameters
$mode = isset($_GET['mode']) ? $_GET['mode'] : 'view';
$docId = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$docType = isset($_GET['type']) ? $_GET['type'] : '';
$personnelId = isset($_GET['personnel_id']) ? (int)$_GET['personnel_id'] : 0;
$path = isset($_GET['path']) ? $_GET['path'] : '';

try {
    $pdo = getConnection();
    $userId = $_SESSION['user_id'];
    $isAdmin = $_SESSION['role'] === 'admin';
    $filePath = '';
    $fileName = '';

    // Log request for debugging
    error_log("Document request: User: $userId, Role: {$_SESSION['role']}, Mode: $mode");

    // Different access methods based on parameters and user role
    if ($docId > 0) {
        // Method 1: Access by document ID
        $query = "
            SELECT pd.*, p.user_id 
            FROM personnel_documents pd
            JOIN personnel p ON pd.personnel_id = p.id
            WHERE pd.id = ?";
        $stmt = $pdo->prepare($query);
        $stmt->execute([$docId]);
        $document = $stmt->fetch();

        if (!$document) {
            throw new Exception('Document not found');
        }

        // Check access rights
        if (!$isAdmin && $document['user_id'] != $userId) {
            throw new Exception('Access denied');
        }

        $filePath = $document['file_path'];
        $fileName = $document['original_filename'];
    }
    elseif ($personnelId > 0 && !empty($docType)) {
        // Method 2: Access by personnel ID and document type (admin only)
        if (!$isAdmin) {
            throw new Exception('Access denied');
        }

        $query = "
            SELECT pd.* 
            FROM personnel_documents pd
            WHERE pd.personnel_id = ? AND pd.document_type = ?
            ORDER BY pd.uploaded_at DESC 
            LIMIT 1";
        $stmt = $pdo->prepare($query);
        $stmt->execute([$personnelId, $docType]);
        $document = $stmt->fetch();

        if (!$document) {
            throw new Exception('Document not found');
        }

        $filePath = $document['file_path'];
        $fileName = $document['original_filename'];
    }
    elseif (!empty($docType)) {
        // Method 3: Access by document type for current user
        $query = "
            SELECT pd.* 
            FROM personnel_documents pd
            JOIN personnel p ON pd.personnel_id = p.id
            WHERE p.user_id = ? AND pd.document_type = ?
            ORDER BY pd.uploaded_at DESC 
            LIMIT 1";
        $stmt = $pdo->prepare($query);
        $stmt->execute([$userId, $docType]);
        $document = $stmt->fetch();

        if (!$document) {
            throw new Exception('Document not found');
        }

        $filePath = $document['file_path'];
        $fileName = $document['original_filename'];
    }
    elseif (!empty($path)) {
        // Method 4: Direct path access (admin only)
        if (!$isAdmin) {
            throw new Exception('Access denied');
        }

        $filePath = $path;
        $fileName = basename($path);
    }
    else {
        throw new Exception('Invalid parameters');
    }

    // Normalize file path
    if (strpos($filePath, '../../') === 0) {
        $filePath = substr($filePath, 6);
    }
    $actualPath = __DIR__ . '/../' . $filePath;

    // Verify file exists
    if (!file_exists($actualPath)) {
        throw new Exception('File not found');
    }

    // Get MIME type
    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $mimeType = finfo_file($finfo, $actualPath);
    finfo_close($finfo);

    // Set response headers
    header('Content-Type: ' . $mimeType);
    if ($mode === 'download') {
        header('Content-Disposition: attachment; filename="' . $fileName . '"');
    } else {
        header('Content-Disposition: inline; filename="' . $fileName . '"');
    }
    header('Content-Length: ' . filesize($actualPath));
    header('Cache-Control: private, max-age=0, must-revalidate');
    header('Pragma: public');

    // Log access
    logActivity($pdo, $userId, 'DOCUMENT_ACCESS', 
        sprintf('%s document: %s', $mode === 'download' ? 'Downloaded' : 'Viewed', $fileName));

    // Output file
    readfile($actualPath);
    exit;

} catch (Exception $e) {
    error_log('Document viewer error: ' . $e->getMessage());
    http_response_code(400);
    exit($e->getMessage());
}