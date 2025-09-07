<?php
// File: api/admin/get-enhanced-dashboard-stats.php
// Enhanced API untuk statistik dashboard admin yang lengkap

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
    
    $stats = [];
    
    // 1. Real-time Personnel Statistics
    $stmt = $pdo->query("
        SELECT 
            COUNT(*) as total_personnel,
            SUM(CASE WHEN matra = 'TNI AD' THEN 1 ELSE 0 END) as total_tni_ad,
            SUM(CASE WHEN matra = 'TNI AU' THEN 1 ELSE 0 END) as total_tni_au,
            SUM(CASE WHEN matra = 'TNI AL' THEN 1 ELSE 0 END) as total_tni_al,
            SUM(CASE WHEN matra = 'POLRI' THEN 1 ELSE 0 END) as total_polri,
            SUM(CASE WHEN status_kepegawaian = 'Aktif' THEN 1 ELSE 0 END) as total_active,
            SUM(CASE WHEN status_kepegawaian = 'Nonaktif' THEN 1 ELSE 0 END) as total_inactive,
            SUM(CASE WHEN status_data = 'approved' THEN 1 ELSE 0 END) as total_approved,
            SUM(CASE WHEN status_data = 'pending' THEN 1 ELSE 0 END) as total_pending
        FROM personnel
        WHERE status_data = 'approved'
    ");
    $personnel_stats = $stmt->fetch(PDO::FETCH_ASSOC);
    
    $stats['overview'] = [
        'total_personnel' => (int)$personnel_stats['total_personnel'],
        'total_tni' => (int)($personnel_stats['total_tni_ad'] + $personnel_stats['total_tni_au'] + $personnel_stats['total_tni_al']),
        'total_polri' => (int)$personnel_stats['total_polri'],
        'total_active' => (int)$personnel_stats['total_active'],
        'total_inactive' => (int)$personnel_stats['total_inactive']
    ];
    
    // 2. Matra Distribution (untuk pie chart)
    $stats['matra_distribution'] = [
        [
            'label' => 'TNI AD',
            'value' => (int)$personnel_stats['total_tni_ad'],
            'color' => '#2E7D32'
        ],
        [
            'label' => 'TNI AU',
            'value' => (int)$personnel_stats['total_tni_au'],
            'color' => '#1976D2'
        ],
        [
            'label' => 'TNI AL',
            'value' => (int)$personnel_stats['total_tni_al'],
            'color' => '#0288D1'
        ],
        [
            'label' => 'POLRI',
            'value' => (int)$personnel_stats['total_polri'],
            'color' => '#D32F2F'
        ]
    ];
    
    // 3. Pangkat Distribution (Top 10)
    $stmt = $pdo->query("
        SELECT 
            pangkat, 
            COUNT(*) as count,
            matra
        FROM personnel 
        WHERE status_data = 'approved'
        GROUP BY pangkat, matra
        ORDER BY count DESC
        LIMIT 10
    ");
    $pangkat_data = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    $stats['pangkat_distribution'] = array_map(function($item) {
        return [
            'label' => $item['pangkat'] . ' (' . $item['matra'] . ')',
            'value' => (int)$item['count'],
            'color' => '#' . substr(md5($item['pangkat']), 0, 6)
        ];
    }, $pangkat_data);
    
    // 4. Status Distribution
    $stats['status_distribution'] = [
        [
            'label' => 'Aktif',
            'value' => (int)$personnel_stats['total_active'],
            'color' => '#4CAF50'
        ],
        [
            'label' => 'Nonaktif',
            'value' => (int)$personnel_stats['total_inactive'],
            'color' => '#FF9800'
        ]
    ];
    
    // 5. Pending Approvals
    $stmt = $pdo->query("
        SELECT COUNT(*) as total FROM personnel WHERE status_data = 'pending'
        UNION ALL
        SELECT COUNT(*) as total FROM update_history WHERE status = 'pending'
    ");
    $pending_counts = $stmt->fetchAll(PDO::FETCH_COLUMN);
    $stats['pending_approvals'] = [
        'new_personnel' => (int)($pending_counts[0] ?? 0),
        'updates' => (int)($pending_counts[1] ?? 0),
        'total' => (int)(($pending_counts[0] ?? 0) + ($pending_counts[1] ?? 0))
    ];
    
    // 6. Recent Activities (Last 10)
    $stmt = $pdo->query("
        SELECT 
            'personnel_update' as type,
            CONCAT(p.pangkat, ' ', p.nama) as actor,
            CONCAT('memperbarui ', uh.field_name) as action,
            uh.created_at as activity_time,
            p.matra
        FROM update_history uh
        JOIN personnel p ON uh.personnel_id = p.id
        WHERE uh.created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)
        
        UNION ALL
        
        SELECT 
            'document_upload' as type,
            CONCAT(p.pangkat, ' ', p.nama) as actor,
            CONCAT('mengunggah dokumen ', pd.document_type) as action,
            pd.uploaded_at as activity_time,
            p.matra
        FROM personnel_documents pd
        JOIN personnel p ON pd.personnel_id = p.id
        WHERE pd.uploaded_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)
        
        ORDER BY activity_time DESC
        LIMIT 10
    ");
    $activities = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    $stats['recent_activities'] = array_map(function($activity) {
        $time_diff = time() - strtotime($activity['activity_time']);
        if ($time_diff < 60) {
            $time_ago = "Baru saja";
        } elseif ($time_diff < 3600) {
            $time_ago = floor($time_diff / 60) . " menit yang lalu";
        } elseif ($time_diff < 86400) {
            $time_ago = floor($time_diff / 3600) . " jam yang lalu";
        } else {
            $time_ago = floor($time_diff / 86400) . " hari yang lalu";
        }
        
        return [
            'type' => $activity['type'],
            'actor' => $activity['actor'],
            'action' => $activity['action'],
            'time_ago' => $time_ago,
            'matra' => $activity['matra'],
            'icon' => $activity['type'] === 'personnel_update' ? 'edit' : 'file-upload'
        ];
    }, $activities);
    
    // 7. System Statistics
    $stmt = $pdo->query("
        SELECT 
            (SELECT COUNT(*) FROM users WHERE role = 'user') as total_users,
            (SELECT COUNT(*) FROM users WHERE role = 'admin') as total_admins,
            (SELECT COUNT(*) FROM personnel_documents) as total_documents,
            (SELECT COUNT(*) FROM users WHERE last_login >= DATE_SUB(NOW(), INTERVAL 30 MINUTE)) as users_online
    ");
    $system_stats = $stmt->fetch(PDO::FETCH_ASSOC);
    
    $stats['system'] = [
        'total_users' => (int)$system_stats['total_users'],
        'total_admins' => (int)$system_stats['total_admins'],
        'total_documents' => (int)$system_stats['total_documents'],
        'users_online' => (int)$system_stats['users_online']
    ];
    
    // 8. Quick Actions Data
    $stats['quick_actions'] = [
        'pending_approvals_link' => '#!/approvals',
        'personnel_management_link' => '#!/personnel',
        'document_management_link' => '#!/documents',
        'reports_link' => '#!/reports'
    ];
    
    sendResponse(true, $stats, 'Enhanced dashboard statistics retrieved successfully');
    
} catch (Exception $e) {
    error_log("Enhanced Dashboard Stats API error: " . $e->getMessage());
    sendResponse(false, null, 'Error fetching enhanced dashboard statistics');
}
?>
