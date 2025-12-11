<?php
/**
 * File untuk memeriksa apakah file dokumen ada
 */
session_start();
require_once '../../includes/auth.php';

// Cek apakah pengguna sudah login dan adalah admin
if (!isLoggedIn() || $_SESSION['role'] !== 'admin') {
    header('Content-Type: application/json');
    echo json_encode(['error' => 'Akses ditolak']);
    exit();
}

// Ambil parameter path
$path = isset($_GET['path']) ? $_GET['path'] : '';

if (empty($path)) {
    header('Content-Type: application/json');
    echo json_encode(['error' => 'Path tidak boleh kosong']);
    exit();
}

// Coba beberapa variasi path untuk menemukan file
$possiblePaths = [
    $path, // Path asli dari database
    __DIR__ . '/../../' . $path, // Relatif ke script ini
    __DIR__ . '/../../assets/uploads/' . basename($path), // Hanya nama file di folder uploads
    realpath(__DIR__ . '/../../assets/uploads/' . basename($path)), // Path yang sudah diresolve
    __DIR__ . '/../../assets/uploads/documents/' . basename($path), // Subfolder documents
];

$fileFound = false;
$foundPath = '';

foreach ($possiblePaths as $testPath) {
    if ($testPath && file_exists($testPath)) {
        $fileFound = true;
        $foundPath = $testPath;
        break;
    }
}

header('Content-Type: application/json');
echo json_encode([
    'exists' => $fileFound,
    'path' => $foundPath,
    'original' => $path,
    'paths' => $possiblePaths
]);
?>