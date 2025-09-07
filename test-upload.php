<?php
// File: api/user/test-upload.php
// Simple test untuk debug

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, GET, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

// Log request info
error_log("REQUEST_METHOD: " . $_SERVER['REQUEST_METHOD']);
error_log("POST data: " . print_r($_POST, true));
error_log("FILES data: " . print_r($_FILES, true));

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    echo json_encode([
        'success' => true,
        'data' => [
            'message' => 'Test endpoint is working',
            'method' => $_SERVER['REQUEST_METHOD'],
            'timestamp' => date('Y-m-d H:i:s')
        ]
    ]);
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        // Basic validation
        if (!isset($_FILES['document'])) {
            throw new Exception('No file uploaded');
        }
        
        if (!isset($_POST['document_type'])) {
            throw new Exception('No document type specified');
        }
        
        $file = $_FILES['document'];
        $document_type = $_POST['document_type'];
        
        // Check upload errors
        if ($file['error'] !== UPLOAD_ERR_OK) {
            throw new Exception('Upload error code: ' . $file['error']);
        }
        
        // Create upload directory
        $upload_dir = __DIR__ . '/../../assets/uploads/test/';
        if (!file_exists($upload_dir)) {
            if (!mkdir($upload_dir, 0755, true)) {
                throw new Exception('Cannot create upload directory');
            }
        }
        
        // Generate filename
        $extension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        $filename = 'test_' . $document_type . '_' . time() . '.' . $extension;
        $file_path = $upload_dir . $filename;
        
        // Move file
        if (!move_uploaded_file($file['tmp_name'], $file_path)) {
            throw new Exception('Failed to move uploaded file');
        }
        
        echo json_encode([
            'success' => true,
            'data' => [
                'document_type' => $document_type,
                'original_name' => $file['name'],
                'saved_name' => $filename,
                'file_size' => $file['size'],
                'file_path' => $file_path,
                'upload_dir_writable' => is_writable($upload_dir)
            ],
            'message' => 'Test upload successful'
        ]);
        
    } catch (Exception $e) {
        echo json_encode([
            'success' => false,
            'data' => null,
            'message' => 'Error: ' . $e->getMessage()
        ]);
    }
    exit();
}

// Other methods
echo json_encode([
    'success' => false,
    'data' => null,
    'message' => 'Method not allowed: ' . $_SERVER['REQUEST_METHOD']
]);
?>