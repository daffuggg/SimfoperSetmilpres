<?php
// api/user/search-personnel.php
session_start();
header('Content-Type: application/json');
require_once '../../includes/auth.php';
require_once '../../config/database.php';

// Check if user is logged in
if (!isLoggedIn()) {
    http_response_code(401);
    echo json_encode(['error' => 'Unauthorized']);
    exit;
}

try {
    // Initialize PDO connection
    initPDO();
    global $pdo;
    
    // Build the search query
    $conditions = [];
    $params = [];
    
    // Search by name
    if (!empty($_GET['nama'])) {
        $conditions[] = "p.nama LIKE ?";
        $params[] = '%' . $_GET['nama'] . '%';
    }
    
    // Search by NRP
    if (!empty($_GET['nrp'])) {
        $conditions[] = "p.nrp LIKE ?";
        $params[] = '%' . $_GET['nrp'] . '%';
    }
    
    // Search by rank
    if (!empty($_GET['pangkat'])) {
        $conditions[] = "p.pangkat LIKE ?";
        $params[] = '%' . $_GET['pangkat'] . '%';
    }
    
    // Search by kesatuan/matra
    if (!empty($_GET['kesatuan'])) {
        $conditions[] = "p.matra = ?";
        $params[] = $_GET['kesatuan'];
    }
    
    // Search by matra (backward compatibility)
    if (!empty($_GET['matra'])) {
        $conditions[] = "p.matra = ?";
        $params[] = $_GET['matra'];
    }
    
    // Search by satker
    if (!empty($_GET['satker'])) {
        $conditions[] = "p.satker LIKE ?";
        $params[] = '%' . $_GET['satker'] . '%';
    }
    
    // Search by status
    if (!empty($_GET['status_kepegawaian'])) {
        $conditions[] = "p.status_kepegawaian = ?";
        $params[] = $_GET['status_kepegawaian'];
    }
    
    // Search by agama
    if (!empty($_GET['agama'])) {
        $conditions[] = "p.agama = ?";
        $params[] = $_GET['agama'];
    }
    
    // Search by email
    if (!empty($_GET['email'])) {
        $conditions[] = "p.email LIKE ?";
        $params[] = '%' . $_GET['email'] . '%';
    }
    
    // Search by no_telp
    if (!empty($_GET['no_telp'])) {
        $conditions[] = "p.no_telp LIKE ?";
        $params[] = '%' . $_GET['no_telp'] . '%';
    }
    
    // Search by alamat
    if (!empty($_GET['alamat'])) {
        $conditions[] = "p.alamat LIKE ?";
        $params[] = '%' . $_GET['alamat'] . '%';
    }
    
    // Base query - only show approved personnel
    $query = "SELECT p.id, p.nrp, p.nama, p.pangkat, p.korp, p.matra, p.satker, 
                     p.jabatan_setneg, p.jabatan_satuan, p.status_kepegawaian, 
                     p.tanggal_lahir, p.umur, p.jenis_kelamin, p.pendidikan_umum,
                     p.foto, p.status_data, p.created_at, p.updated_at,
                     p.agama, p.alamat, p.no_telp, p.email, 
                     CASE WHEN p.status_kepegawaian = 'Aktif' THEN 1 ELSE 0 END as status_aktif
              FROM personnel p 
              WHERE p.status_data = 'approved'";
    
    // Add search conditions
    if (!empty($conditions)) {
        $query .= " AND " . implode(" AND ", $conditions);
    }
    
    // Add ordering and limit
    $query .= " ORDER BY p.nama ASC LIMIT 50";
    
    // Debug logging
    error_log("Search query: " . $query);
    error_log("Search params: " . json_encode($params));
    
    $stmt = $pdo->prepare($query);
    $stmt->execute($params);
    $personnel = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Debug response
    error_log("Found " . count($personnel) . " personnel records");
    
    echo json_encode([
        'success' => true,
        'data' => $personnel,
        'personnel' => $personnel, // Keep for backward compatibility
        'count' => count($personnel),
        'query_info' => [
            'conditions_count' => count($conditions),
            'params_count' => count($params)
        ]
    ]);
    
} catch (Exception $e) {
    error_log("Error in search-personnel.php: " . $e->getMessage());
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Database error occurred',
        'error' => 'Database error: ' . $e->getMessage()
    ]);
}
?>
