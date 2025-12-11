<?php
/**
 * simple-document-viewer.php
 * Viewer dokumen yang sederhana dan efektif
 */
session_start();
require_once '../../includes/auth.php';
require_once '../../config/database.php';

// Cek apakah pengguna sudah login dan adalah admin
if (!isLoggedIn() || $_SESSION['role'] !== 'admin') {
    http_response_code(403);
    echo 'Akses ditolak';
    exit();
}

// Ambil parameter
$docId = isset($_GET['id']) ? intval($_GET['id']) : 0;
$path = isset($_GET['path']) ? $_GET['path'] : '';

// Validasi: setidaknya salah satu parameter harus ada
if ($docId <= 0 && empty($path)) {
    http_response_code(400);
    echo 'Parameter tidak valid';
    exit();
}

try {
    $pdo = getConnection();
    $filePath = '';
    $fileName = '';
    
    // Pendekatan 1: Berdasarkan ID dokumen
    if ($docId > 0) {
        $stmt = $pdo->prepare("
            SELECT file_path, file_name 
            FROM personnel_documents 
            WHERE id = ?
        ");
        $stmt->execute([$docId]);
        $doc = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$doc) {
            http_response_code(404);
            echo 'Dokumen tidak ditemukan';
            exit();
        }
        
        $filePath = $doc['file_path'];
        $fileName = $doc['file_name'];
    }
    // Pendekatan 2: Berdasarkan path file
    else {
        $filePath = $path;
        $fileName = basename($path);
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
        if (file_exists($testPath)) {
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
    http_response_code(500);
    echo 'Server error: ' . $e->getMessage();
    exit();
}
?>