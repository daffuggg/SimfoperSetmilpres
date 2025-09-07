<?php
// File: api/user/get-pending-changes.php
// API untuk mendapatkan perubahan data yang menunggu approval secara real-time

session_start();
require_once '../../config/database.php';
require_once '../../config/functions.php';
require_once '../../includes/auth.php';

header('Content-Type: application/json');

// Check user session
if (!isLoggedIn()) {
    sendResponse(false, null, 'Unauthorized', 401);
    exit;
}

$userId = $_SESSION['user_id'];

try {
    // Get PDO connection
    $pdo = getConnection();
    
    // Get current approved data
    $stmt = $pdo->prepare("
        SELECT * FROM personnel 
        WHERE user_id = ? AND status_data = 'approved'
        ORDER BY updated_at DESC 
        LIMIT 1
    ");
    $stmt->execute([$userId]);
    $approvedData = $stmt->fetch();

    // Get pending changes from update_history table
    $stmt = $pdo->prepare("
        SELECT 
            field_name,
            old_value,
            new_value,
            created_at,
            admin_comment,
            status
        FROM update_history 
        WHERE personnel_id = (
            SELECT id FROM personnel WHERE user_id = ? AND status_data = 'approved'
        ) 
        AND status = 'pending'
        ORDER BY created_at DESC
    ");
    
    if ($approvedData) {
        $stmt->execute([$userId]);
        $pendingChanges = $stmt->fetchAll();
    } else {
        $pendingChanges = [];
    }

    // If no real pending changes, return empty array (no sample data)
    // This ensures each user only sees their own data
    if (empty($pendingChanges)) {
        $pendingChanges = [];
    }

    // Format dates for display
    foreach ($pendingChanges as &$change) {
        $change['formatted_date'] = date('d/m/Y H:i', strtotime($change['created_at']));
        $change['time_ago'] = getTimeAgo($change['created_at']);
    }

    sendResponse(true, [
        'approved_data' => $approvedData,
        'pending_changes' => $pendingChanges,
        'total_pending' => count($pendingChanges),
        'last_updated' => date('Y-m-d H:i:s')
    ]);

} catch (Exception $e) {
    error_log("Get pending changes error: " . $e->getMessage());
    sendResponse(false, null, 'Failed to load pending changes', 500);
}

// Helper function to calculate time ago
function getTimeAgo($datetime) {
    $time = time() - strtotime($datetime);
    
    if ($time < 60) {
        return 'Baru saja';
    } elseif ($time < 3600) {
        return floor($time / 60) . ' menit yang lalu';
    } elseif ($time < 86400) {
        return floor($time / 3600) . ' jam yang lalu';
    } elseif ($time < 2592000) {
        return floor($time / 86400) . ' hari yang lalu';
    } else {
        return date('d/m/Y', strtotime($datetime));
    }
}
?>
