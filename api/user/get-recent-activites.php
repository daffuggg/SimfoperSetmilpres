<?php
// File: api/user/get-recent-activities.php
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
    $userId = $_SESSION['user_id'];
    
    // Get user's recent activities
    $stmt = $pdo->prepare("
        SELECT 
            al.id,
            al.action,
            al.description,
            al.ip_address,
            al.created_at,
            p.nama as personnel_name,
            p.nrp as personnel_nrp
        FROM activity_log al
        LEFT JOIN personnel p ON al.personnel_id = p.id
        WHERE al.user_id = ?
        ORDER BY al.created_at DESC
        LIMIT 20
    ");
    $stmt->execute([$userId]);
    $activities = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Format activities for better display
    foreach ($activities as &$activity) {
        $activity['formatted_date'] = date('d M Y H:i', strtotime($activity['created_at']));
        $activity['time_ago'] = timeAgo($activity['created_at']);
    }
    
    echo json_encode([
        'success' => true,
        'data' => $activities
    ]);
    
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'message' => 'Error fetching activities: ' . $e->getMessage()
    ]);
}

// Helper function to calculate time ago
function timeAgo($datetime) {
    $time = time() - strtotime($datetime);
    
    if ($time < 60) return 'baru saja';
    if ($time < 3600) return floor($time/60) . ' menit yang lalu';
    if ($time < 86400) return floor($time/3600) . ' jam yang lalu';
    if ($time < 2592000) return floor($time/86400) . ' hari yang lalu';
    if ($time < 31104000) return floor($time/2592000) . ' bulan yang lalu';
    return floor($time/31104000) . ' tahun yang lalu';
}
?>