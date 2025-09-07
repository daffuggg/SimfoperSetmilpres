<?php
// File: api/user/get-statistics.php
session_start();
require_once '../../config/database.php';
require_once '../../includes/auth.php';

header('Content-Type: application/json');

if (!isLoggedIn()) {
    echo json_encode(['success' => false, 'message' => 'Not authenticated']);
    exit;
}

try {
    $pdo = getConnection();
    
    // Get statistics
    $stmt = $pdo->query("
        SELECT 
            COUNT(*) as total_personnel,
            SUM(CASE WHEN matra IN ('TNI AD', 'TNI AU', 'TNI AL') THEN 1 ELSE 0 END) as total_tni,
            SUM(CASE WHEN matra = 'TNI AD' THEN 1 ELSE 0 END) as total_tni_ad,
            SUM(CASE WHEN matra = 'TNI AU' THEN 1 ELSE 0 END) as total_tni_au,
            SUM(CASE WHEN matra = 'TNI AL' THEN 1 ELSE 0 END) as total_tni_al,
            SUM(CASE WHEN matra = 'POLRI' THEN 1 ELSE 0 END) as total_polri,
            SUM(CASE WHEN status_kepegawaian = 'Aktif' THEN 1 ELSE 0 END) as total_active,
            SUM(CASE WHEN status_kepegawaian = 'Nonaktif' THEN 1 ELSE 0 END) as total_inactive
        FROM personnel 
        WHERE status_data = 'approved'
    ");
    
    $stats = $stmt->fetch(PDO::FETCH_ASSOC);
    
    // Get recent activities
    $stmt = $pdo->prepare("
        SELECT 
            al.action,
            al.description,
            al.created_at,
            u.full_name as user_name
        FROM activity_log al
        LEFT JOIN users u ON al.user_id = u.id
        ORDER BY al.created_at DESC
        LIMIT 10
    ");
    $stmt->execute();
    $activities = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Get upcoming birthdays
    $stmt = $pdo->query("
        SELECT * FROM upcoming_birthdays 
        ORDER BY days_until_birthday ASC
        LIMIT 5
    ");
    $birthdays = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo json_encode([
        'success' => true,
        'data' => [
            'stats' => $stats,
            'recent_activities' => $activities,
            'upcoming_birthdays' => $birthdays
        ]
    ]);
    
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'message' => 'Error fetching statistics: ' . $e->getMessage()
    ]);
}
?>