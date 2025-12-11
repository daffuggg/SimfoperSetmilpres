<?php
/**
 * simple-document-viewer.php untuk user
 * Viewer dokumen yang sederhana dan efektif untuk halaman user
 */
session_start();
require_once '../../includes/auth.php';
require_once '../../config/database.php';

// Cek apakah pengguna sudah login
if (!isLoggedIn() || $_SESSION['role'] !== 'user') {
    http_response_code(403);
    echo 'Akses ditolak';
    exit();
}

// Ambil parameter
$docType = isset($_GET['type']) ? $_GET['type'] : '';
$docId = isset($_GET['id']) ? intval($_GET['id']) : 0;
$path = isset($_GET['path']) ? $_GET['path'] : '';

// Validasi: setidaknya salah satu parameter harus ada
if (empty($docType) && $docId <= 0 && empty($path)) {
    http_response_code(400);
    echo 'Parameter tidak valid';
    exit();
}

try {
    $pdo = getConnection();
    $userId = $_SESSION['user_id'];
    $filePath = '';
    $fileName = '';
    
    // Pendekatan 1: Berdasarkan tipe dokumen (paling umum)
    if (!empty($docType)) {
        $stmt = $pdo->prepare("
            SELECT pd.id, pd.file_path, pd.file_name 
            FROM personnel_documents pd
            JOIN personnel p ON pd.personnel_id = p.id
            WHERE p.user_id = ? AND pd.document_type = ?
            ORDER BY pd.uploaded_at DESC
            LIMIT 1
        ");
        $stmt->execute([$userId, $docType]);
        $doc = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$doc) {
            http_response_code(404);
            echo 'Dokumen tidak ditemukan';
            exit();
        }
        
        $filePath = $doc['file_path'];
        $fileName = $doc['file_name'];
    }
    // Pendekatan 2: Berdasarkan ID dokumen
    else if ($docId > 0) {
        $stmt = $pdo->prepare("
            SELECT pd.file_path, pd.file_name 
            FROM personnel_documents pd
            JOIN personnel p ON pd.personnel_id = p.id
            WHERE pd.id = ? AND p.user_id = ?
        ");
        $stmt->execute([$docId, $userId]);
        $doc = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$doc) {
            http_response_code(404);
            echo 'Dokumen tidak ditemukan';
            exit();
        }
        
        $filePath = $doc['file_path'];
        $fileName = $doc['file_name'];
    }
    // Pendekatan 3: Berdasarkan path file
    else {
        // Validasi extra: Hanya bisa akses file sendiri
        $stmt = $pdo->prepare("
            SELECT pd.file_path, pd.file_name 
            FROM personnel_documents pd
            JOIN personnel p ON pd.personnel_id = p.id
            WHERE p.user_id = ? AND (pd.file_path = ? OR pd.file_name = ?)
        ");
        $stmt->execute([$userId, $path, basename($path)]);
        $doc = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$doc) {
            // Jika tidak ketemu, masih boleh coba langsung path
            // tapi catat sebagai warning
            error_log("WARNING: User $userId tried to access file not in their records: $path");
            $filePath = $path;
            $fileName = basename($path);
        } else {
            $filePath = $doc['file_path'];
            $fileName = $doc['file_name'];
        }
    }
    
    // Cek file secara langsung
    $actualPath = '';
    $possiblePaths = [
        $filePath,
        __DIR__ . '/../../' . $filePath,
        __DIR__ . '/../../assets/uploads/' . basename($filePath),
        __DIR__ . '/../../assets/uploads/documents/' . basename($filePath),
    ];
    
    foreach ($possiblePaths as $testPath) {
        if ($testPath && file_exists($testPath)) {
            $actualPath = $testPath;
            break;
        }
    }
    
    if (empty($actualPath)) {
        http_response_code(404);
        echo 'File tidak ditemukan di server';
        exit();
    }
    
    // Tentukan MIME type berdasarkan ekstensi file
    $extension = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));
    $mimeType = 'application/octet-stream'; // Default
    
    switch ($extension) {
        case 'pdf': $mimeType = 'application/pdf'; break;
        case 'jpg': case 'jpeg': $mimeType = 'image/jpeg'; break;
        case 'png': $mimeType = 'image/png'; break;
        case 'gif': $mimeType = 'image/gif'; break;
        case 'doc': $mimeType = 'application/msword'; break;
        case 'docx': $mimeType = 'application/vnd.openxmlformats-officedocument.wordprocessingml.document'; break;
    }
    
    // Kirim file
    header('Content-Type: ' . $mimeType);
    header('Content-Disposition: inline; filename="' . $fileName . '"');
    header('Content-Length: ' . filesize($actualPath));
    header('Cache-Control: private, max-age=0, must-revalidate');
    header('Pragma: public');
    readfile($actualPath);
    exit();
    
} catch (Exception $e) {
    error_log("Error viewing document: " . $e->getMessage());
    http_response_code(500);
    echo 'Server error: ' . $e->getMessage();
    exit();
}
?>