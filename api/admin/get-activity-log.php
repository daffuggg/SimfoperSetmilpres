<?php
// api/admin/get-activity-log.php
session_start();
require_once '../../config/database.php';
require_once '../../includes/auth.php';

// Set JSON header
header('Content-Type: application/json');

// Check authentication and admin role
if (!isLoggedIn() || $_SESSION['role'] !== 'admin') {
    http_response_code(401);
    echo json_encode([
        'success' => false,
        'message' => 'Unauthorized access'
    ]);
    exit();
}

try {
    $pdo = getConnection();
    
    // Get request parameters with validation
    $limit = isset($_GET['limit']) ? max(1, min(100, (int)$_GET['limit'])) : 20;
    $offset = isset($_GET['offset']) ? max(0, (int)$_GET['offset']) : 0;
    
    // Ensure we have valid integers
    $limit = (int)$limit;
    $offset = (int)$offset;
    
    // Check if activity_log table exists
    $checkTable = $pdo->query("SHOW TABLES LIKE 'activity_log'");
    if ($checkTable->rowCount() == 0) {
        // Create default response if table doesn't exist
        echo json_encode([
            'success' => true,
            'data' => [],
            'meta' => [
                'total' => 0,
                'limit' => $limit,
                'offset' => $offset,
                'today_activities' => 0
            ],
            'message' => 'Activity log table not found - showing empty results'
        ]);
        exit();
    }
    
    // Get activity log data from activity_log table
    try {
        $sql = "
            SELECT 
                al.*,
                u.username,
                u.full_name,
                p.nama as personnel_name
            FROM activity_log al
            LEFT JOIN users u ON al.user_id = u.id
            LEFT JOIN personnel p ON al.personnel_id = p.id
            ORDER BY al.created_at DESC
            LIMIT " . (int)$limit . " OFFSET " . (int)$offset;
        
        $stmt = $pdo->prepare($sql);
        $stmt->execute();
        $activities = $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $sqlError) {
        error_log("SQL Error in activity log: " . $sqlError->getMessage());
        
        // Return empty result on SQL error
        echo json_encode([
            'success' => true,
            'data' => [],
            'meta' => [
                'total' => 0,
                'limit' => $limit,
                'offset' => $offset,
                'today_activities' => 0
            ],
            'message' => 'Unable to load activity log'
        ]);
        exit();
    }
    
    // Format the activities
    foreach ($activities as &$activity) {
        $activity['created_at_formatted'] = date('d M Y H:i:s', strtotime($activity['created_at']));
        
        // Add time ago calculation
        $time_diff = time() - strtotime($activity['created_at']);
        if ($time_diff < 60) {
            $activity['time_ago'] = 'Baru saja';
        } elseif ($time_diff < 3600) {
            $activity['time_ago'] = floor($time_diff / 60) . ' menit yang lalu';
        } elseif ($time_diff < 86400) {
            $activity['time_ago'] = floor($time_diff / 3600) . ' jam yang lalu';
        } else {
            $activity['time_ago'] = floor($time_diff / 86400) . ' hari yang lalu';
        }
        
        // Clean up display
        $activity['username'] = $activity['username'] ?: 'System';
        $activity['full_name'] = $activity['full_name'] ?: 'Unknown User';
    }
    
    // Get total count and today's activities
    try {
        $stmt = $pdo->query("SELECT COUNT(*) as total FROM activity_log");
        $total_count = $stmt->fetch(PDO::FETCH_ASSOC)['total'];
        
        // Get today's activity count
        $stmt = $pdo->query("SELECT COUNT(*) as today FROM activity_log WHERE DATE(created_at) = CURDATE()");
        $today_activities = $stmt->fetch(PDO::FETCH_ASSOC)['today'];
    } catch (PDOException $e) {
        $total_count = 0;
        $today_activities = 0;
    }
    
    echo json_encode([
        'success' => true,
        'message' => 'Activity log retrieved successfully',
        'data' => $activities,
        'meta' => [
            'total' => (int)$total_count,
            'shown' => count($activities),
            'limit' => $limit,
            'offset' => $offset,
            'today_activities' => (int)$today_activities
        ]
    ]);
    
} catch (PDOException $e) {
    error_log("Database error in get-activity-log.php: " . $e->getMessage());
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Database error occurred: ' . $e->getMessage()
    ]);
} catch (Exception $e) {
    error_log("General error in get-activity-log.php: " . $e->getMessage());
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'An error occurred: ' . $e->getMessage()
    ]);
}
?>
