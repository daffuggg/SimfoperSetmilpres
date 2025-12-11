<?php
session_start();
require_once '../config/database.php';
require_once '../includes/auth.php';

// Cek if user is logged in and is admin
if (!isLoggedIn() || $_SESSION['role'] !== 'admin') {
    http_response_code(403);
    echo json_encode(['error' => 'Unauthorized']);
    exit();
}

try {
    $pdo = getConnection();
    
    $query = "SELECT 
                matra,
                COUNT(*) as count
              FROM personnel
              WHERE status_data = 'approved' AND status_kepegawaian = 'Aktif'
              GROUP BY matra
              ORDER BY matra";

    $stmt = $pdo->query($query);
    $result = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Convert matra codes to readable names
    foreach ($result as &$row) {
        switch ($row['matra']) {
            case 'AD':
                $row['matra'] = 'TNI AD';
                break;
            case 'AU':
                $row['matra'] = 'TNI AU';
                break;
            case 'AL':
                $row['matra'] = 'TNI AL';
                break;
            case 'POLRI':
                $row['matra'] = 'POLRI';
                break;
        }
    }

    header('Content-Type: application/json');
    echo json_encode($result);

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Database error: ' . $e->getMessage()]);
}
?>