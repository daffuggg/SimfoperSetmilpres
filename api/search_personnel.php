<?php
/**
 * Search Personnel API
 * Used for searching personnel by name, NRP, NIP, etc.
 */

// Start session and set up error handling
session_start();
ini_set('display_errors', 0);
error_reporting(E_ALL);
ini_set('log_errors', 1);

// Include required files
require_once '../config/database.php';
require_once '../includes/auth.php';

// Check if user is logged in and has proper permissions
if (!isLoggedIn() || ($_SESSION['role'] !== 'admin' && $_SESSION['role'] !== 'user')) {
    echo json_encode([
        'success' => false,
        'message' => 'Unauthorized access'
    ]);
    exit;
}

// Check if search term is provided
if (!isset($_GET['term']) || empty($_GET['term'])) {
    echo json_encode([
        'success' => false,
        'message' => 'Search term is required'
    ]);
    exit;
}

$searchTerm = $_GET['term'];

try {
    $db = new Database();
    $conn = $db->getConnection();
    
    // Search in personnel table (hanya personel aktif)
    $stmt = $conn->prepare("
        SELECT id, nama_lengkap, nrp_nip, pangkat, matra, satker
        FROM personnel 
        WHERE 
            status_kepegawaian = 'Aktif' AND
            (nama_lengkap LIKE :term OR 
             nrp_nip LIKE :term OR 
             pangkat LIKE :term OR 
             matra LIKE :term OR 
             satker LIKE :term)
        ORDER BY nama_lengkap ASC
        LIMIT 10
    ");
    $stmt->execute(['term' => "%$searchTerm%"]);
    $personnel = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo json_encode([
        'success' => true,
        'personnel' => $personnel
    ]);
    exit;
}
catch (Exception $e) {
    error_log('Search personnel error: ' . $e->getMessage());
    
    echo json_encode([
        'success' => false,
        'message' => 'Error searching personnel',
        'error' => $e->getMessage()
    ]);
    exit;
}