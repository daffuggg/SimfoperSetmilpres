<?php
/**
 * Document Manager - Centralized document handling functions
 * This file handles upload, view, and download functionality for documents
 */

/**
 * Get document upload directory based on user type
 * 
 * @param int $userId The user ID
 * @param string $userRole The user role (admin/user)
 * @return string The upload directory path
 */
function getDocumentUploadDir($userId, $userRole = 'user') {
    // Base upload directory
    $baseDir = __DIR__ . '/../uploads/documents';
    
    // Create user-specific directory
    $userDir = $baseDir . '/user/' . $userId;
    
    error_log("Setting up document directories for user $userId");
    
    // Create directories if they don't exist
    if (!file_exists($baseDir)) {
        error_log("Creating base directory: $baseDir");
        $result = mkdir($baseDir, 0755, true);
        if (!$result) {
            error_log("Failed to create directory: $baseDir");
        }
    }
    
    if (!file_exists($baseDir . '/user')) {
        error_log("Creating user directory: $baseDir/user");
        $result = mkdir($baseDir . '/user', 0755, true);
        if (!$result) {
            error_log("Failed to create directory: $baseDir/user");
        }
    }
    
    if (!file_exists($userDir)) {
        error_log("Creating user-specific directory: $userDir");
        $result = mkdir($userDir, 0755, true);
        if (!$result) {
            error_log("Failed to create directory: $userDir");
        }
    }
    
    // Double check directory exists
    if (!is_dir($userDir)) {
        error_log("WARNING: Upload directory does not exist after creation attempts: $userDir");
    } else {
        error_log("Upload directory verified: $userDir");
    }
    
    return $userDir;
}

/**
 * Upload a document and save its metadata to database
 * 
 * @param array $file The uploaded file ($_FILES array element)
 * @param int $personnelId The personnel ID
 * @param string $documentType The document type
 * @param PDO $conn Database connection
 * @return array Result status and message
 */
function uploadDocument($file, $personnelId, $documentType, $conn) {
    // Validate file
    if ($file['error'] !== UPLOAD_ERR_OK) {
        return [
            'success' => false,
            'message' => 'Upload error: ' . getUploadErrorMessage($file['error'])
        ];
    }
    
    // Get user id from personnel id
    $stmt = $conn->prepare("SELECT user_id FROM personnel WHERE id = ?");
    $stmt->execute([$personnelId]);
    $userData = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$userData) {
        return [
            'success' => false,
            'message' => 'Personnel ID tidak valid'
        ];
    }
    
    $userId = $userData['user_id'];
    
    // Check file type
    $allowedTypes = ['image/jpeg', 'image/png', 'application/pdf', 
                    'application/msword', 
                    'application/vnd.openxmlformats-officedocument.wordprocessingml.document'];
    
    $fileInfo = finfo_open(FILEINFO_MIME_TYPE);
    $mimeType = finfo_file($fileInfo, $file['tmp_name']);
    finfo_close($fileInfo);
    
    if (!in_array($mimeType, $allowedTypes)) {
        return [
            'success' => false,
            'message' => 'Jenis file tidak diizinkan. Hanya file JPG, PNG, PDF, dan DOC/DOCX yang diperbolehkan.'
        ];
    }
    
    // Generate safe filename
    $originalName = $file['name'];
    $extension = pathinfo($originalName, PATHINFO_EXTENSION);
    $safeFilename = $documentType . '_' . $personnelId . '_' . time() . '.' . $extension;
    
    // Get upload directory
    $uploadDir = getDocumentUploadDir($userId);
    $uploadPath = $uploadDir . '/' . $safeFilename;
    
    // Check file size (limit to 5MB)
    if ($file['size'] > 5 * 1024 * 1024) {
        return [
            'success' => false,
            'message' => 'Ukuran file terlalu besar. Maksimum 5MB.'
        ];
    }
    
    // Move uploaded file
    if (!move_uploaded_file($file['tmp_name'], $uploadPath)) {
        return [
            'success' => false,
            'message' => 'Gagal menyimpan file. Silakan coba lagi.'
        ];
    }
    
    // Save file information to database
    try {
        // First, check if document type already exists for this personnel
        $stmt = $conn->prepare("
            SELECT id FROM personnel_documents 
            WHERE personnel_id = ? AND document_type = ?
        ");
        $stmt->execute([$personnelId, $documentType]);
        $existingDoc = $stmt->fetch(PDO::FETCH_ASSOC);
        
        // Get relative path for storage (for database)
        $relativePath = 'uploads/documents/user/' . $userId . '/' . $safeFilename;
        
        if ($existingDoc) {
            // Update existing document
            $stmt = $conn->prepare("
                UPDATE personnel_documents 
                SET file_name = ?, file_path = ?, file_size = ?, uploaded_at = NOW() 
                WHERE id = ?
            ");
            $stmt->execute([$originalName, $relativePath, $file['size'], $existingDoc['id']]);
        } else {
            // Insert new document
            $stmt = $conn->prepare("
                INSERT INTO personnel_documents 
                (personnel_id, document_type, file_name, file_path, file_size, uploaded_at) 
                VALUES (?, ?, ?, ?, ?, NOW())
            ");
            $stmt->execute([$personnelId, $documentType, $originalName, $relativePath, $file['size']]);
        }
        
        return [
            'success' => true,
            'message' => 'Dokumen berhasil diupload',
            'file_path' => $relativePath,
            'file_name' => $originalName
        ];
    } catch (PDOException $e) {
        // Delete the file if database operation fails
        if (file_exists($uploadPath)) {
            unlink($uploadPath);
        }
        
        return [
            'success' => false,
            'message' => 'Database error: ' . $e->getMessage()
        ];
    }
}

/**
 * Get document information from database
 * 
 * @param int $personnelId The personnel ID
 * @param string $documentType The document type
 * @param PDO $conn Database connection
 * @return array|null Document information or null if not found
 */
function getDocumentInfo($personnelId, $documentType, $conn) {
    error_log("Searching for document - Personnel ID: $personnelId, Type: $documentType");
    
    $stmt = $conn->prepare("
        SELECT * FROM personnel_documents 
        WHERE personnel_id = ? AND document_type = ? 
        ORDER BY uploaded_at DESC LIMIT 1
    ");
    $stmt->execute([$personnelId, $documentType]);
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($result) {
        error_log("Document found: " . json_encode($result));
    } else {
        error_log("No document found for Personnel ID: $personnelId, Type: $documentType");
        
        // Check if any documents exist for this personnel at all
        $stmt = $conn->prepare("
            SELECT COUNT(*) as count FROM personnel_documents 
            WHERE personnel_id = ?
        ");
        $stmt->execute([$personnelId]);
        $count = $stmt->fetch(PDO::FETCH_ASSOC);
        error_log("Total documents for personnel $personnelId: " . $count['count']);
        
        // List all document types for this personnel
        if ($count['count'] > 0) {
            $stmt = $conn->prepare("
                SELECT document_type, file_path FROM personnel_documents 
                WHERE personnel_id = ?
            ");
            $stmt->execute([$personnelId]);
            $docs = $stmt->fetchAll(PDO::FETCH_ASSOC);
            error_log("Available documents: " . json_encode($docs));
        }
    }
    
    return $result;
}

/**
 * Serve a document for viewing or downloading
 * 
 * @param string $filePath The file path
 * @param string $fileName The original file name
 * @param bool $forceDownload Force download instead of inline viewing
 */
function serveDocument($filePath, $fileName = null, $forceDownload = false) {
    // Log the request
    error_log('serveDocument called - filePath: ' . $filePath . ', fileName: ' . ($fileName ?? 'null') . ', forceDownload: ' . ($forceDownload ? 'true' : 'false'));
    
    // Debug path resolution
    $realPath = realpath($filePath);
    error_log('Resolved path: ' . ($realPath ?: 'NULL (could not resolve)'));
    
    // Check directory existence
    $dir = dirname($filePath);
    error_log('Directory: ' . $dir . ' - Exists: ' . (is_dir($dir) ? 'Yes' : 'No'));
    
    // Try different path formats
    $altPath1 = str_replace('\\', '/', $filePath);
    $altPath2 = str_replace('/', '\\', $filePath);
    
    error_log('Original path exists: ' . (file_exists($filePath) ? 'Yes' : 'No'));
    error_log('Alt path 1 exists: ' . (file_exists($altPath1) ? 'Yes' : 'No'));
    error_log('Alt path 2 exists: ' . (file_exists($altPath2) ? 'Yes' : 'No'));
    
    // Use the path that exists
    if (file_exists($altPath1)) {
        $filePath = $altPath1;
    } else if (file_exists($altPath2)) {
        $filePath = $altPath2;
    }
    
    // Check if file exists
    if (!file_exists($filePath)) {
        error_log('File not found: ' . $filePath);
        header("HTTP/1.0 404 Not Found");
        echo '<html><head><title>File Tidak Ditemukan</title>';
        echo '<style>body{font-family:Arial,sans-serif;text-align:center;margin-top:50px;}
              .error-container{max-width:500px;margin:0 auto;padding:20px;border:1px solid #e1e1e1;border-radius:5px;}
              h1{color:#e74c3c;}
              .btn{display:inline-block;padding:10px 20px;background:#3498db;color:#fff;text-decoration:none;border-radius:5px;margin-top:20px;}
              </style></head><body>';
        echo '<div class="error-container">';
        echo '<h1>File Tidak Ditemukan</h1>';
        echo '<p>File dokumen tidak ditemukan di server.</p>';
        echo '<p>Path: ' . htmlspecialchars($filePath) . '</p>';
        echo '<p>Silakan <a href="javascript:history.back()">kembali</a> dan coba lagi.</p>';
        echo '<p>Atau pastikan dokumen telah diupload dengan benar.</p>';
        echo '<a href="javascript:history.back()" class="btn">Kembali</a>';
        echo '</div></body></html>';
        exit;
    }
    
    // Check if file is readable
    if (!is_readable($filePath)) {
        error_log('File not readable: ' . $filePath);
        header("HTTP/1.0 403 Forbidden");
        echo "File not readable: " . htmlspecialchars($filePath);
        exit;
    }
    
    // Use basename if filename not provided
    if ($fileName === null) {
        $fileName = basename($filePath);
    }
    
    // Sanitize filename
    $fileName = preg_replace('/[^a-zA-Z0-9_\-\.\s]/', '', $fileName);
    
    // Get file extension and MIME type
    $extension = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));
    $mimeType = getMimeTypeByExtension($extension);
    
    error_log('File details - Extension: ' . $extension . ', MIME type: ' . $mimeType);
    
    // Set headers
    header("Pragma: public");
    header("Expires: 0");
    header("Cache-Control: must-revalidate, post-check=0, pre-check=0");
    header("Cache-Control: public");
    header("Content-Description: File Transfer");
    header("Content-Type: " . $mimeType);
    
    // Set content disposition based on view/download mode
    if ($forceDownload) {
        header("Content-Disposition: attachment; filename=\"" . $fileName . "\"");
    } else {
        header("Content-Disposition: inline; filename=\"" . $fileName . "\"");
    }
    
    header("Content-Transfer-Encoding: binary");
    $fileSize = filesize($filePath);
    header("Content-Length: " . $fileSize);
    
    error_log('Setting content length: ' . $fileSize . ' bytes');
    
    // Clean output buffer
    while (ob_get_level()) {
        ob_end_clean();
    }
    
    try {
        // Read file in chunks to handle large files
        $handle = fopen($filePath, 'rb');
        if ($handle) {
            error_log('File opened successfully for reading');
            $chunkSize = 8192; // 8KB chunks
            $totalBytesRead = 0;
            
            while (!feof($handle)) {
                $chunk = fread($handle, $chunkSize);
                if ($chunk === false) {
                    error_log('Error reading chunk from file');
                    break;
                }
                
                echo $chunk;
                if (connection_status() !== CONNECTION_NORMAL) {
                    error_log('Connection status abnormal');
                    break;
                }
                
                $totalBytesRead += strlen($chunk);
                flush();
            }
            
            fclose($handle);
            error_log('File served successfully. Total bytes read: ' . $totalBytesRead);
        } else {
            error_log('Failed to open file for reading: ' . $filePath);
            echo "Error: Cannot open file for reading.";
        }
    } catch (Exception $e) {
        error_log('Exception during file serving: ' . $e->getMessage());
        echo "Error during file serving: " . $e->getMessage();
    }
    
    exit;
}

/**
 * Get MIME type by file extension
 * 
 * @param string $extension File extension
 * @return string MIME type
 */
function getMimeTypeByExtension($extension) {
    switch (strtolower($extension)) {
        case 'pdf': return 'application/pdf';
        case 'jpg': 
        case 'jpeg': return 'image/jpeg';
        case 'png': return 'image/png';
        case 'doc': return 'application/msword';
        case 'docx': return 'application/vnd.openxmlformats-officedocument.wordprocessingml.document';
        case 'xls': return 'application/vnd.ms-excel';
        case 'xlsx': return 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet';
        default: return 'application/octet-stream';
    }
}

/**
 * Get upload error message
 * 
 * @param int $errorCode The error code from $_FILES['error']
 * @return string Error message
 */
function getUploadErrorMessage($errorCode) {
    switch ($errorCode) {
        case UPLOAD_ERR_INI_SIZE:
            return 'File melebihi ukuran maksimum yang diizinkan oleh server.';
        case UPLOAD_ERR_FORM_SIZE:
            return 'File melebihi ukuran maksimum yang ditentukan pada form.';
        case UPLOAD_ERR_PARTIAL:
            return 'File hanya sebagian terupload.';
        case UPLOAD_ERR_NO_FILE:
            return 'Tidak ada file yang diupload.';
        case UPLOAD_ERR_NO_TMP_DIR:
            return 'Folder sementara tidak tersedia.';
        case UPLOAD_ERR_CANT_WRITE:
            return 'Gagal menulis file ke disk.';
        case UPLOAD_ERR_EXTENSION:
            return 'Upload dihentikan oleh ekstensi PHP.';
        default:
            return 'Terjadi error tidak dikenal.';
    }
}