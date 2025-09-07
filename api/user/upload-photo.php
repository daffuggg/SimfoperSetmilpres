<?php
// File: api/user/upload-photo.php
// API untuk upload foto profil

require_once '../../config/database.php';
require_once '../../config/functions.php';
require_once '../../includes/auth.php';

// Only accept POST requests
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    sendResponse(false, null, 'Method not allowed', 405);
}

// Check user session
$userId = checkUserSession();

try {
    // Get PDO connection
    $pdo = getConnection();
    
    // Check if file was uploaded
    if (!isset($_FILES['photo']) || $_FILES['photo']['error'] !== UPLOAD_ERR_OK) {
        sendResponse(false, null, 'No file uploaded or upload error', 400);
    }

    $file = $_FILES['photo'];
    
    // Validate file type
    $allowedTypes = ['image/jpeg', 'image/jpg', 'image/png'];
    if (!in_array($file['type'], $allowedTypes)) {
        sendResponse(false, null, 'Invalid file type. Only JPG, JPEG, PNG allowed', 400);
    }
    
    // Validate file size (max 2MB)
    $maxSize = 2 * 1024 * 1024; // 2MB in bytes
    if ($file['size'] > $maxSize) {
        sendResponse(false, null, 'File too large. Maximum 2MB allowed', 400);
    }

    // Get personnel ID
    $stmt = $pdo->prepare("SELECT id FROM personnel WHERE user_id = ?");
    $stmt->execute([$userId]);
    $personnel = $stmt->fetch();
    
    if (!$personnel) {
        sendResponse(false, null, 'Personnel record not found. Please complete profile first', 404);
    }
    
    $personnelId = $personnel['id'];

    // Use existing uploads directory in assets
    $uploadDir = '../../assets/uploads/';
    if (!is_dir($uploadDir)) {
        mkdir($uploadDir, 0755, true);
    }

    // Generate unique filename: {user_id}_photo_{timestamp}.{ext}
    $extension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    $fileName = $userId . '_photo_' . time() . '.' . $extension;
    $filePath = $uploadDir . $fileName;

    // Move uploaded file
    if (!move_uploaded_file($file['tmp_name'], $filePath)) {
        sendResponse(false, null, 'Failed to save uploaded file', 500);
    }

    // Get old photo path for deletion
    $stmt = $pdo->prepare("SELECT foto FROM personnel WHERE id = ?");
    $stmt->execute([$personnelId]);
    $oldPhoto = $stmt->fetchColumn();

    // Update database with new photo path
    $stmt = $pdo->prepare("UPDATE personnel SET foto = ? WHERE id = ?");
    $stmt->execute([$fileName, $personnelId]);

    // Delete old photo file if exists
    if ($oldPhoto && file_exists($uploadDir . $oldPhoto)) {
        unlink($uploadDir . $oldPhoto);
    }

    // Log activity
    logActivity($pdo, $userId, 'UPLOAD', 'Foto profil diperbarui', $personnelId);

    // Generate photo URL for response
    $photoUrl = '../../assets/uploads/' . $fileName;

    sendResponse(true, [
        'file_name' => $fileName,
        'file_size' => $file['size'],
        'photo_url' => $photoUrl
    ], 'Photo uploaded successfully');

} catch (Exception $e) {
    error_log("Upload photo error: " . $e->getMessage());
    sendResponse(false, null, 'Failed to upload photo', 500);
}
?>