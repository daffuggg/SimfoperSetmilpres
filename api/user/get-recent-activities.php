<?php
// api/user/get-recent-activities.php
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
    $pdo = getConnection();
    $user_id = $_SESSION['user_id'];
    
    // Get recent activities for current user
    $query = "SELECT al.*, p.nama as personnel_name 
              FROM activity_log al 
              LEFT JOIN personnel p ON al.personnel_id = p.id 
              WHERE al.user_id = ? 
              ORDER BY al.created_at DESC 
              LIMIT 10";
    
    $stmt = $pdo->prepare($query);
    $stmt->execute([$user_id]);
    $activities = $stmt->fetchAll();
    
    // Format the response
    $formatted_activities = [];
    foreach ($activities as $activity) {
        $formatted_activities[] = [
            'id' => $activity['id'],
            'action' => $activity['action'],
            'description' => $activity['description'],
            'personnel_name' => $activity['personnel_name'],
            'created_at' => $activity['created_at'],
            'formatted_date' => date('d/m/Y H:i', strtotime($activity['created_at']))
        ];
    }
    
    echo json_encode([
        'success' => true,
        'activities' => $formatted_activities
    ]);
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Database error: ' . $e->getMessage()]);
}
?>
