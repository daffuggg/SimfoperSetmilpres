<?php
/**
 * admin/view-document.php
 * Secure endpoint for viewing documents from admin panel with enhanced path resolution
 */

// Start session
session_start();

// Include required files
require_once '../../includes/auth.php';
require_once '../../config/database.php';

// Set error logging
ini_set('display_errors', 0);
error_reporting(E_ALL);
ini_set('log_errors', 1);

// Debug session data
error_log("ADMIN VIEW - SESSION DATA: " . print_r($_SESSION, true));
error_log("ADMIN VIEW - REQUEST DATA: " . print_r($_GET, true));

// Enhanced authentication check
$isAuthenticated = false;

// Method 1: Check session variables
if (isset($_SESSION['user_id']) && isset($_SESSION['role']) && $_SESSION['role'] === 'admin') {
    $isAuthenticated = true;
    error_log("Admin authentication successful via SESSION");
}

// Method 2: Try to restore session from sid parameter if provided
if (!$isAuthenticated && isset($_GET['sid']) && !empty($_GET['sid'])) {
    $sid = $_GET['sid'];
    error_log("Attempting to restore admin session from SID parameter: " . $sid);
    
    // Set the session cookie manually to try to restore session
    if (session_id() !== $sid) {
        // Close current session
        session_write_close();
        
        // Set the session ID and restart
        session_id($sid);
        session_start();
        
        // Check if session was restored successfully
        if (isset($_SESSION['user_id']) && isset($_SESSION['role']) && $_SESSION['role'] === 'admin') {
            $isAuthenticated = true;
            error_log("Admin authentication successful via SID parameter");
        } else {
            error_log("Failed to authenticate admin with provided SID");
        }
    }
}

// Method 3: Try to authenticate via token (most reliable across browsers/tabs)
if (!$isAuthenticated && isset($_GET['token']) && !empty($_GET['token'])) {
    $tokenData = validateDocumentViewToken($_GET['token']);
    if ($tokenData && isset($tokenData['user_id']) && isset($tokenData['role']) && $tokenData['role'] === 'admin') {
        // Set session variables from token
        $_SESSION['user_id'] = $tokenData['user_id'];
        $_SESSION['role'] = $tokenData['role'];
        
        $isAuthenticated = true;
        error_log("Admin authentication successful via token");
    } else {
        error_log("Invalid or expired token provided for admin");
    }
}

// If still not authenticated, deny access
if (!$isAuthenticated) {
    error_log("Admin authentication failed - User ID: " . ($_SESSION['user_id'] ?? 'not set') . 
              ", Role: " . ($_SESSION['role'] ?? 'not set'));
    http_response_code(403);
    
    echo "<html><head><title>Akses Ditolak</title>";
    echo "<style>body{font-family:Arial,sans-serif;margin:40px;line-height:1.6}
          .error-container{text-align:center;max-width:600px;margin:0 auto;padding:20px;border:1px solid #f5c6cb;background-color:#f8d7da;border-radius:4px;color:#721c24;}
          h1{color:#721c24}</style></head>";
    echo "<body><div class='error-container'>";
    echo "<h1>Akses Ditolak</h1>";
    echo "<p>Sesi Anda mungkin telah kedaluwarsa atau Anda tidak memiliki izin yang tepat.</p>";
    echo "<p>Silakan <a href='../../auth/login.php' target='_top'>login kembali</a> dan coba lagi.</p>";
    echo "</div></body></html>";
    exit();
}

// Check parameters
// Support both document ID and file path for backward compatibility
try {
    // Get database connection
    $pdo = getConnection();
    
    if (isset($_GET['doc_id']) && is_numeric($_GET['doc_id'])) {
        // Method 1: Get document by ID (preferred)
        $docId = intval($_GET['doc_id']);
        
        // Get document information
        $stmt = $pdo->prepare("
            SELECT pd.*, p.id as personnel_id, p.user_id, p.nama
            FROM personnel_documents pd
            JOIN personnel p ON pd.personnel_id = p.id
            WHERE pd.id = ?
        ");
        $stmt->execute([$docId]);
        $document = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$document) {
            http_response_code(404);
            exit('Document not found');
        }
        
        $filePath = $document['file_path'];
        $fileName = $document['file_name'];
        
    } else if (isset($_GET['path'])) {
        // Method 2: Legacy path method (backward compatibility)
        $filePath = $_GET['path'];
        $fileName = basename($filePath);
        
        // For security, verify this document exists in database
        $stmt = $pdo->prepare("
            SELECT pd.* 
            FROM personnel_documents pd
            WHERE pd.file_path = ? OR pd.file_path LIKE ? OR pd.file_name = ?
        ");
        $stmt->execute([$filePath, '%' . basename($filePath), basename($filePath)]);
        $document = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$document) {
            // Log suspicious activity - trying to access file not in database
            error_log("WARNING: Admin {$_SESSION['username']} attempted to access file not in database: $filePath");
        }
    } else {
        http_response_code(400);
        exit('Missing required parameters (doc_id or path)');
    }

    // Log the request
    error_log("Admin {$_SESSION['username']} viewing document: $filePath");

    // CRITICAL: Completely rewritten path handling logic
    // Remove any URL encoding
    $filePath = urldecode($filePath);
    error_log("After URL decode: " . $filePath);
    
    // Try multiple path combinations to find the file
    $possiblePaths = [
        $filePath, // As stored in database
        __DIR__ . '/../../' . $filePath, // Relative to this script
        __DIR__ . '/../../assets/uploads/' . basename($filePath), // Just the filename in uploads
    ];
    
    $actualPath = null;
    foreach ($possiblePaths as $path) {
        error_log("Trying path: " . $path);
        if (file_exists($path)) {
            $actualPath = $path;
            error_log("File found at: " . $path);
            break;
        }
    }
    
    if (!$actualPath) {
        error_log("Document not found at any of the tried paths: " . json_encode($possiblePaths));
        http_response_code(404);
        echo "<html><head><title>File Not Found</title>";
        echo "<style>body{font-family:Arial,sans-serif;margin:40px;line-height:1.6}
              .error-container{text-align:center;max-width:600px;margin:0 auto;padding:20px;border:1px solid #f5c6cb;background-color:#f8d7da;border-radius:4px;color:#721c24;}
              h1{color:#721c24}</style></head>";
        echo "<body><div class='error-container'>";
        echo "<h1>File Tidak Ditemukan</h1>";
        echo "<p>File dokumen yang Anda cari tidak ditemukan di server.</p>";
        echo "<p><a href='javascript:history.back()'>Kembali</a></p>";
        echo "</div></body></html>";
        exit;
    }
    
    // Determine MIME type based on file extension
    $extension = strtolower(pathinfo($fileName ?? basename($actualPath), PATHINFO_EXTENSION));
    $mimeType = 'application/octet-stream'; // Default
    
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
    }
    
    // Set appropriate headers for viewing
    header('Content-Type: ' . $mimeType);
    header('Content-Disposition: inline; filename="' . ($fileName ?? basename($actualPath)) . '"');
    header('Content-Length: ' . filesize($actualPath));
    header('Cache-Control: private, max-age=0, must-revalidate');
    header('Pragma: public');
    
    // Output file contents
    readfile($actualPath);
    exit;
    
} catch (Exception $e) {
    error_log('Error in view-document.php: ' . $e->getMessage());
    http_response_code(500);
    echo "<html><head><title>Server Error</title>";
    echo "<style>body{font-family:Arial,sans-serif;margin:40px;line-height:1.6}
          .error-container{text-align:center;max-width:600px;margin:0 auto;padding:20px;border:1px solid #f5c6cb;background-color:#f8d7da;border-radius:4px;color:#721c24;}
          h1{color:#721c24}</style></head>";
    echo "<body><div class='error-container'>";
    echo "<h1>Server Error</h1>";
    echo "<p>Terjadi kesalahan saat memproses dokumen. Silakan coba lagi nanti.</p>";
    echo "<p><a href='javascript:history.back()'>Kembali</a></p>";
    echo "</div></body></html>";
}


error_log("Starting file access process...");

// SIMPLE DIRECT APPROACH: First check if file exists
if (!file_exists($fullPath)) {
    error_log("File not found at: " . $fullPath);
    
    // Try one alternative location if not found (just the filename in uploads)
    $altPath = '../../assets/uploads/' . basename($filePath);
    error_log("Trying alternative path: " . $altPath);
    
    if (file_exists($altPath)) {
        $fullPath = $altPath;
        error_log("File found at alternative path: " . $fullPath);
    } else {
        error_log("File not found at alternative path");
        echo "<html><head><title>Document Not Found</title>";
        echo "<style>body{font-family:Arial,sans-serif;margin:20px;line-height:1.6;color:#333;}</style></head>";
        echo "<body><h1>Dokumen Tidak Ditemukan</h1>";
        echo "<p>Maaf, dokumen yang Anda cari tidak dapat ditemukan.</p>";
        echo "<p>Detail:</p><ul>";
        echo "<li>Path yang diminta: " . htmlspecialchars($filePath) . "</li>";
        echo "<li>Path lengkap yang dicoba: " . htmlspecialchars($fullPath) . "</li>";
        echo "<li>Path alternatif yang dicoba: " . htmlspecialchars($altPath) . "</li>";
        echo "</ul>";
        echo "<p><a href='javascript:history.back()'>« Kembali</a></p></body></html>";
        exit();
    }
}

try {
    error_log("File exists, preparing to send");
    
    // Get file info
    $fileSize = filesize($fullPath);
    $fileName = basename($fullPath);
    
    // Detect MIME type based on file extension
    $extension = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));
    $mimeType = 'application/octet-stream';
    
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
    
    error_log("File info - Size: $fileSize bytes, Name: $fileName, MIME: $mimeType");
    
    // Clear any previous output that might interfere
    if (ob_get_level()) ob_end_clean();
    
    // Set headers - CRUCIAL to send these before any content
    header('Content-Type: ' . $mimeType);
    
    // Decide on inline viewing vs download based on file type
    if ($mimeType === 'application/octet-stream') {
        // Force download for non-viewable files
        header('Content-Disposition: attachment; filename="' . $fileName . '"');
    } else {
        // Display inline for viewable files
        header('Content-Disposition: inline; filename="' . $fileName . '"');
    }
    
    // Set remaining headers
    header('Content-Length: ' . $fileSize);
    header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
    header('Cache-Control: post-check=0, pre-check=0', false);
    header('Pragma: no-cache');
    header('Expires: 0');
    
    error_log("Headers sent, preparing to send file contents");

    // CRITICAL: Simple file reading with proper error handling
    $fp = @fopen($fullPath, 'rb');
    if ($fp) {
        error_log("File opened successfully, sending content");
        
        // Send the file in chunks to avoid memory issues with large files
        while (!feof($fp)) {
            echo fread($fp, 8192); // 8KB chunks
            flush(); // Flush output buffer
        }
        
        fclose($fp);
        error_log("File sent successfully");
        exit(); // Important: exit after successful file send
    } else {
        error_log("Failed to open file for reading");
        echo "<h1>Error Opening File</h1>";
        echo "<p>The system couldn't read the file contents.</p>";
        echo "<p><a href='javascript:history.back()'>« Kembali</a></p>";
    }
    
} catch (Exception $e) {
    error_log("View document error: " . $e->getMessage());
    
    // Display user-friendly error message
    echo "<html><head><title>Error Viewing Document</title>";
    echo "<style>body{font-family:Arial,sans-serif;margin:20px;line-height:1.6;color:#333;}</style></head>";
    echo "<body><h1>Error Viewing Document</h1>";
    echo "<p>Maaf, terjadi kesalahan saat mencoba menampilkan dokumen.</p>";
    echo "<p>Error: " . htmlspecialchars($e->getMessage()) . "</p>";
    echo "<p><a href='javascript:history.back()'>« Kembali</a></p></body></html>";
    exit();
}
?>