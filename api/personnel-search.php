<?php
/**
 * Unified Search Personnel API
 * Used for searching personnel data with enhanced features and security
 */

session_start();
require_once '../config/database.php';
require_once '../includes/auth.php';
require_once '../config/functions.php';

header('Content-Type: application/json');

// Check if user is logged in
if (!isLoggedIn()) {
    sendResponse(false, null, 'Unauthorized access', 401);
}

try {
    $pdo = getConnection();
    
    // Build the search query
    $conditions = [];
    $params = [];
    
    // Get search parameters
    $searchTerm = $_GET['term'] ?? '';
    $nama = $_GET['nama'] ?? '';
    $nrp = $_GET['nrp'] ?? '';
    $pangkat = $_GET['pangkat'] ?? '';
    $kesatuan = $_GET['kesatuan'] ?? '';
    $matra = $_GET['matra'] ?? '';
    $satker = $_GET['satker'] ?? '';
    $status = $_GET['status_kepegawaian'] ?? '';
    
    // Add conditions based on parameters
    if (!empty($searchTerm)) {
        $conditions[] = "(
            nama LIKE :term OR 
            nrp LIKE :term OR 
            pangkat LIKE :term OR 
            kesatuan LIKE :term OR
            matra LIKE :term
        )";
        $params[':term'] = "%$searchTerm%";
    }
    
    if (!empty($nama)) {
        $conditions[] = "nama LIKE :nama";
        $params[':nama'] = "%$nama%";
    }
    
    if (!empty($nrp)) {
        $conditions[] = "nrp LIKE :nrp";
        $params[':nrp'] = "%$nrp%";
    }
    
    if (!empty($pangkat)) {
        $conditions[] = "pangkat LIKE :pangkat";
        $params[':pangkat'] = "%$pangkat%";
    }
    
    if (!empty($kesatuan)) {
        $conditions[] = "kesatuan LIKE :kesatuan";
        $params[':kesatuan'] = "%$kesatuan%";
    }
    
    if (!empty($matra)) {
        $conditions[] = "matra = :matra";
        $params[':matra'] = $matra;
    }
    
    if (!empty($satker)) {
        $conditions[] = "satker LIKE :satker";
        $params[':satker'] = "%$satker%";
    }
    
    if (!empty($status)) {
        $conditions[] = "status_kepegawaian = :status";
        $params[':status'] = $status;
    }
    
    // Base query
    $query = "
        SELECT 
            p.id,
            p.nama,
            p.nrp,
            p.pangkat,
            p.kesatuan,
            p.matra,
            p.jabatan,
            p.status_kepegawaian,
            p.status_data
        FROM personnel p
        WHERE status_data = 'approved'
    ";
    
    // Add conditions if any
    if (!empty($conditions)) {
        $query .= " AND " . implode(" AND ", $conditions);
    }
    
    // Add pagination
    $page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
    $limit = isset($_GET['limit']) ? (int)$_GET['limit'] : 10;
    $offset = ($page - 1) * $limit;
    
    $query .= " ORDER BY nama ASC LIMIT :limit OFFSET :offset";
    $params[':limit'] = $limit;
    $params[':offset'] = $offset;
    
    // Execute query
    $stmt = $pdo->prepare($query);
    foreach ($params as $key => $value) {
        $stmt->bindValue($key, $value);
    }
    $stmt->execute();
    $results = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Get total count for pagination
    $countQuery = str_replace('SELECT p.id, p.nama', 'SELECT COUNT(*) as total', 
                            substr($query, 0, strpos($query, 'LIMIT')));
    $stmt = $pdo->prepare($countQuery);
    foreach ($params as $key => $value) {
        if ($key !== ':limit' && $key !== ':offset') {
            $stmt->bindValue($key, $value);
        }
    }
    $stmt->execute();
    $totalCount = $stmt->fetch(PDO::FETCH_ASSOC)['total'];
    
    sendResponse(true, [
        'data' => $results,
        'pagination' => [
            'current_page' => $page,
            'per_page' => $limit,
            'total_items' => $totalCount,
            'total_pages' => ceil($totalCount / $limit)
        ]
    ]);
    
} catch (Exception $e) {
    sendResponse(false, null, 'Error: ' . $e->getMessage(), 500);
}