<?php
// File: api/admin/get-dashboard-stats.php
// API untuk admin mendapatkan statistik dashboard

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
    
    // Get comprehensive statistics
    $stats = [];
    
    // Personnel statistics - Total personel (termasuk aktif dan nonaktif)
    $stmt = $pdo->query("
        SELECT 
            COUNT(*) as total_personnel,
            SUM(CASE WHEN status_kepegawaian = 'Aktif' THEN 1 ELSE 0 END) as total_active,
            SUM(CASE WHEN status_kepegawaian = 'Nonaktif' THEN 1 ELSE 0 END) as total_inactive,
            SUM(CASE WHEN status_data = 'approved' THEN 1 ELSE 0 END) as total_approved,
            SUM(CASE WHEN status_data = 'pending' THEN 1 ELSE 0 END) as total_pending,
            SUM(CASE WHEN status_data = 'rejected' THEN 1 ELSE 0 END) as total_rejected
        FROM personnel
    ");
    $stats['personnel_all'] = $stmt->fetch(PDO::FETCH_ASSOC);
    
    // Personnel statistics - Hanya yang aktif untuk distribusi matra
    $stmt = $pdo->query("
        SELECT 
            COUNT(*) as total_personnel,
            SUM(CASE WHEN matra = 'TNI AD' THEN 1 ELSE 0 END) as total_tni_ad,
            SUM(CASE WHEN matra = 'TNI AU' THEN 1 ELSE 0 END) as total_tni_au,
            SUM(CASE WHEN matra = 'TNI AL' THEN 1 ELSE 0 END) as total_tni_al,
            SUM(CASE WHEN matra = 'POLRI' THEN 1 ELSE 0 END) as total_polri
        FROM personnel
        WHERE status_kepegawaian = 'Aktif' AND status_data = 'approved'
    ");
    $stats['personnel'] = $stmt->fetch(PDO::FETCH_ASSOC);
    $stats['personnel']['total_tni'] = $stats['personnel']['total_tni_ad'] + 
                                      $stats['personnel']['total_tni_au'] + 
                                      $stats['personnel']['total_tni_al'];
    
    // Tambahkan informasi status kepegawaian dari all ke personnel untuk backward compatibility
    $stats['personnel']['total_active'] = $stats['personnel_all']['total_active'];
    $stats['personnel']['total_inactive'] = $stats['personnel_all']['total_inactive'];
    $stats['personnel']['total_approved'] = $stats['personnel_all']['total_approved'];
    $stats['personnel']['total_pending'] = $stats['personnel_all']['total_pending'];
    $stats['personnel']['total_rejected'] = $stats['personnel_all']['total_rejected'];
    
    // User statistics
    $stmt = $pdo->query("
        SELECT 
            COUNT(*) as total_users,
            SUM(CASE WHEN role = 'admin' THEN 1 ELSE 0 END) as total_admins,
            SUM(CASE WHEN role = 'user' THEN 1 ELSE 0 END) as total_regular_users,
            SUM(CASE WHEN is_active = 1 THEN 1 ELSE 0 END) as total_active_users,
            SUM(CASE WHEN last_login >= DATE_SUB(NOW(), INTERVAL 30 DAY) THEN 1 ELSE 0 END) as active_last_30_days
        FROM users
    ");
    $stats['users'] = $stmt->fetch(PDO::FETCH_ASSOC);
    
    // Activity statistics (last 30 days)
    $stmt = $pdo->query("
        SELECT 
            COUNT(*) as total_activities,
            COUNT(DISTINCT user_id) as unique_active_users,
            SUM(CASE WHEN action = 'LOGIN' THEN 1 ELSE 0 END) as total_logins,
            SUM(CASE WHEN action LIKE '%UPLOAD%' THEN 1 ELSE 0 END) as total_uploads,
            SUM(CASE WHEN action LIKE '%UPDATE%' THEN 1 ELSE 0 END) as total_updates
        FROM activity_log 
        WHERE created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)
    ");
    $stats['activities'] = $stmt->fetch(PDO::FETCH_ASSOC);
    
    // Pending approvals
    $stmt = $pdo->query("
        SELECT COUNT(*) as pending_personnel FROM personnel WHERE status_data = 'pending'
    ");
    $pendingPersonnel = $stmt->fetch(PDO::FETCH_ASSOC);
    
    $stmt = $pdo->query("
        SELECT COUNT(*) as pending_updates FROM update_history WHERE status = 'pending'
    ");
    $pendingUpdates = $stmt->fetch(PDO::FETCH_ASSOC);
    
    $stats['pending'] = [
        'personnel' => $pendingPersonnel['pending_personnel'],
        'updates' => $pendingUpdates['pending_updates'],
        'total' => $pendingPersonnel['pending_personnel'] + $pendingUpdates['pending_updates']
    ];
    
    // Recent activities (for admin dashboard)
    $stmt = $pdo->query("
        SELECT 
            al.action,
            al.description,
            al.created_at,
            u.full_name as user_name,
            p.nama as personnel_name
        FROM activity_log al
        LEFT JOIN users u ON al.user_id = u.id
        LEFT JOIN personnel p ON al.personnel_id = p.id
        ORDER BY al.created_at DESC
        LIMIT 15
    ");
    $stats['recent_activities'] = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Get pending updates from update_history
    $stmt = $pdo->query("
        SELECT 
            uh.*,
            p.nama,
            p.pangkat,
            p.nrp
        FROM update_history uh
        LEFT JOIN personnel p ON uh.personnel_id = p.id
        WHERE uh.status = 'pending'
        ORDER BY uh.created_at DESC
        LIMIT 20
    ");
    $stats['pending_updates'] = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Upcoming birthdays
    $stmt = $pdo->query("SELECT * FROM upcoming_birthdays LIMIT 10");
    $stats['upcoming_birthdays'] = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Monthly registration trend (last 12 months)
    $stmt = $pdo->query("
        SELECT 
            DATE_FORMAT(created_at, '%Y-%m') as month,
            COUNT(*) as count
        FROM personnel 
        WHERE created_at >= DATE_SUB(NOW(), INTERVAL 12 MONTH)
        GROUP BY DATE_FORMAT(created_at, '%Y-%m')
        ORDER BY month ASC
    ");
    $stats['monthly_trend'] = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    sendResponse(true, $stats);
    
} catch (Exception $e) {
    error_log("Admin dashboard stats error: " . $e->getMessage());
    sendResponse(false, null, 'Error fetching dashboard statistics');
}
?>
