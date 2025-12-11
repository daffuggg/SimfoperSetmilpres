<?php
// File: api/admin/get-all-personnel.php
// API untuk admin mendapatkan semua data personnel

session_start();
require_once '../../config/database.php';
require_once '../../config/functions.php';
require_once '../../includes/auth.php';

header('Content-Type: application/json');

// Check admin access
if (!isLoggedIn() || !isAdmin()) {
    sendResponse(false, null, 'Unauthorized access', 403);
}

try {
    $pdo = getConnection();
    
    // Get parameters for pagination and filtering
    $page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
    $limit = isset($_GET['limit']) ? (int)$_GET['limit'] : 20;
    $search = isset($_GET['search']) ? trim($_GET['search']) : '';
    $matra = isset($_GET['matra']) ? trim($_GET['matra']) : '';
    $status = isset($_GET['status']) ? trim($_GET['status']) : '';
    
    $offset = ($page - 1) * $limit;
    
    // Build WHERE clause
    $whereConditions = [];
    $params = [];
    
    // Filter berdasarkan status_kepegawaian, defaultnya hanya ambil yang aktif
    $showStatus = isset($_GET['show_status']) ? trim($_GET['show_status']) : 'active';
    if ($showStatus === 'active') {
        $whereConditions[] = "p.status_kepegawaian = 'Aktif'";
    } elseif ($showStatus === 'inactive') {
        $whereConditions[] = "p.status_kepegawaian = 'Nonaktif'";
    }
    // Jika 'all', tidak perlu filter status_kepegawaian
    
    if (!empty($search)) {
        $whereConditions[] = "(p.nama LIKE ? OR p.nrp LIKE ? OR p.pangkat LIKE ?)";
        $params[] = "%$search%";
        $params[] = "%$search%";
        $params[] = "%$search%";
    }
    
    if (!empty($matra)) {
        $whereConditions[] = "p.matra = ?";
        $params[] = $matra;
    }
    
    if (!empty($status)) {
        $whereConditions[] = "p.status_data = ?";
        $params[] = $status;
    }
    
    $whereClause = !empty($whereConditions) ? 'WHERE ' . implode(' AND ', $whereConditions) : '';
    
    // Get total count
    $countSql = "SELECT COUNT(*) as total FROM personnel p $whereClause";
    $stmt = $pdo->prepare($countSql);
    $stmt->execute($params);
    $totalRecords = $stmt->fetch()['total'];
    
    // Get personnel data
    $sql = "
        SELECT 
            p.*,
            u.full_name as user_full_name,
            u.username,
            ua.full_name as approved_by_name
        FROM personnel p
        LEFT JOIN users u ON p.user_id = u.id
        LEFT JOIN users ua ON p.approved_by = ua.id
        $whereClause
        ORDER BY p.created_at DESC
        LIMIT $limit OFFSET $offset
    ";
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $personnel = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Calculate pagination info
    $totalPages = ceil($totalRecords / $limit);
    
    sendResponse(true, [
        'personnel' => $personnel,
        'pagination' => [
            'current_page' => $page,
            'total_pages' => $totalPages,
            'total_records' => $totalRecords,
            'limit' => $limit
        ]
    ]);
    
} catch (Exception $e) {
    error_log("Admin API error: " . $e->getMessage());
    sendResponse(false, null, 'Error fetching personnel data');
}
?>
