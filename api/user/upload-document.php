<?php
// File: api/user/upload-document.php
// API untuk upload dokumen pendukung

session_start();
require_once '../../config/database.php';
require_once '../../includes/auth.php';

// Helper function untuk send JSON response
function sendResponse($success, $data = null, $message = '', $httpCode = 200) {
    http_response_code($httpCode);
    header('Content-Type: application/json');
    echo json_encode([
        'success' => $success,
        'data' => $data,
        'message' => $message
    ]);
    exit;
}

// Helper function untuk check user session
function checkUserSession() {
    if (!isLoggedIn()) {
        sendResponse(false, null, 'Not authenticated', 401);
    }
    
    $user = getCurrentUser();
    return $user['id'];
}

// Helper function untuk log activity
function logActivity($conn, $userId, $action, $description, $personnelId = null) {
    try {
        $sql = "INSERT INTO activity_logs (user_id, action, description, personnel_id, created_at) VALUES (?, ?, ?, ?, NOW())";
        executeQuery($conn, $sql, [$userId, $action, $description, $personnelId]);
    } catch (Exception $e) {
        error_log("Log activity error: " . $e->getMessage());
    }
}

// Only accept POST requests
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    sendResponse(false, null, 'Method not allowed', 405);
}

// Check user session
$userId = checkUserSession();

try {
    // Get database connection
    $conn = getDBConnection();
    
    // Check if file was uploaded
    if (!isset($_FILES['document']) || $_FILES['document']['error'] !== UPLOAD_ERR_OK) {
        sendResponse(false, null, 'No file uploaded or upload error', 400);
    }

    // Get document type from POST
    $documentType = $_POST['document_type'] ?? null;
    if (!$documentType) {
        sendResponse(false, null, 'Document type is required', 400);
    }

    // Validate document type
    $allowedDocTypes = [
        'KTP', 'KK', 'AKTE_KELAHIRAN', 'RH', 'FOTO', 'SKEP_PANGKAT', 
        'SKEP_JABATAN', 'IJAZAH_MILITER', 'IJAZAH_UMUM', 'BUKU_NIKAH'
    ];
    
    if (!in_array($documentType, $allowedDocTypes)) {
        sendResponse(false, null, 'Invalid document type', 400);
    }

    $file = $_FILES['document'];
    
    // Validate file type
    $allowedTypes = ['application/pdf', 'image/jpeg', 'image/jpg', 'image/png'];
    if (!in_array($file['type'], $allowedTypes)) {
        sendResponse(false, null, 'Invalid file type. Only PDF, JPG, JPEG, PNG allowed', 400);
    }
    
    // Validate file size (max 5MB)
    $maxSize = 5 * 1024 * 1024; // 5MB in bytes
    if ($file['size'] > $maxSize) {
        sendResponse(false, null, 'File too large. Maximum 5MB allowed', 400);
    }

    // Get personnel ID
    $personnel = getSingleRow($conn, "SELECT id FROM personnel WHERE user_id = ?", [$userId]);
    
    if (!$personnel) {
        sendResponse(false, null, 'Personnel record not found. Please complete profile first', 404);
    }
    
    $personnelId = $personnel['id'];

    // Use existing uploads directory in assets
    $uploadDir = '../../assets/uploads/';
    if (!is_dir($uploadDir)) {
        mkdir($uploadDir, 0755, true);
    }

    // Generate unique filename: {user_id}_{document_type}_{timestamp}.{ext}
    $extension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    $fileName = $userId . '_' . $documentType . '_' . time() . '.' . $extension;
    $filePath = $uploadDir . $fileName;

    // Move uploaded file
    if (!move_uploaded_file($file['tmp_name'], $filePath)) {
        sendResponse(false, null, 'Failed to save uploaded file', 500);
    }

    // Start transaction
    beginTransaction($conn);

    try {
        // Check if document already exists (replace if exists)
        $existingDoc = getSingleRow($conn, "
            SELECT file_path FROM personnel_documents 
            WHERE personnel_id = ? AND document_type = ?
        ", [$personnelId, $documentType]);

        if ($existingDoc) {
            // Delete old file
            if (file_exists($existingDoc['file_path'])) {
                unlink($existingDoc['file_path']);
            }
            
            // Update existing record
            $affected = updateAndGetAffected($conn, "
                UPDATE personnel_documents 
                SET file_name = ?, file_path = ?, file_size = ?, uploaded_at = NOW()
                WHERE personnel_id = ? AND document_type = ?
            ", [$fileName, $filePath, $file['size'], $personnelId, $documentType]);
            
            $action = 'UPDATE';
            $description = "Dokumen $documentType diperbarui";
        } else {
            // Insert new record
            $insertId = insertAndGetId($conn, "
                INSERT INTO personnel_documents (personnel_id, document_type, file_name, file_path, file_size, uploaded_at)
                VALUES (?, ?, ?, ?, ?, NOW())
            ", [$personnelId, $documentType, $fileName, $filePath, $file['size']]);
            
            $action = 'UPLOAD';
            $description = "Dokumen $documentType diunggah";
        }

        // Commit transaction
        commitTransaction($conn);

        // Log activity
        logActivity($conn, $userId, $action, $description, $personnelId);

        // Document names for display
        $docNames = [
            'KTP' => 'Kartu Tanda Penduduk',
            'KK' => 'Kartu Keluarga', 
            'AKTE_KELAHIRAN' => 'Akte Kelahiran',
            'RH' => 'Riwayat Hidup',
            'FOTO' => 'Foto Resmi',
            'SKEP_PANGKAT' => 'SK Pangkat',
            'SKEP_JABATAN' => 'SK Jabatan', 
            'IJAZAH_MILITER' => 'Ijazah Pendidikan Militer',
            'IJAZAH_UMUM' => 'Ijazah Pendidikan Umum Tertinggi',
            'BUKU_NIKAH' => 'Buku Nikah'
        ];

        sendResponse(true, [
            'document_type' => $documentType,
            'document_name' => $docNames[$documentType],
            'file_name' => $fileName,
            'file_size' => $file['size'],
            'uploaded_at' => date('Y-m-d H:i:s')
        ], 'Document uploaded successfully');

    } catch (Exception $e) {
        // Rollback transaction
        rollbackTransaction($conn);
        throw $e;
    }

} catch (Exception $e) {
    // Delete uploaded file if exists
    if (isset($filePath) && file_exists($filePath)) {
        unlink($filePath);
    }
    
    error_log("Upload document error: " . $e->getMessage());
    sendResponse(false, null, 'Failed to upload document: ' . $e->getMessage(), 500);
} finally {
    // Close database connection
    if (isset($conn)) {
        closeDBConnection($conn);
    }
}
?>