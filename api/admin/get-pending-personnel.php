<?php
// File: api/admin/get-pending-personnel.php  
// API untuk admin mendapatkan data personnel yang menunggu approval secara real-time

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
    $pendingPersonnel = [];
    $hasRealData = false;
    
    // Try to get pending changes from update_history (like recent activities)
    try {
        $sql = "
            SELECT DISTINCT
                uh.personnel_id,
                uh.field_name,
                uh.old_value,
                uh.new_value,
                uh.created_at,
                uh.status,
                p.*,
                u.full_name as user_full_name,
                u.username,
                p.created_at as submission_date,
                p.updated_at as last_modified
            FROM update_history uh
            LEFT JOIN personnel p ON uh.personnel_id = p.id
            LEFT JOIN users u ON p.user_id = u.id
            WHERE uh.status = 'pending'
            ORDER BY uh.created_at DESC
        ";
        
        $stmt = $pdo->prepare($sql);
        $stmt->execute();
        $updateHistory = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        if (!empty($updateHistory)) {
            $hasRealData = true;
            
            // Group changes by user_id first, then by personnel_id
            $userGroups = [];
            foreach ($updateHistory as $change) {
                $userId = $change['user_id'] ?? 'unknown';
                $personnelId = $change['personnel_id'];
                
                // Initialize user group if not exists
                if (!isset($userGroups[$userId])) {
                    $userGroups[$userId] = [
                        'user_id' => $userId,
                        'user_full_name' => $change['user_full_name'] ?? 'Unknown User',
                        'username' => $change['username'] ?? 'unknown',
                        'personnel_list' => []
                    ];
                }
                
                // Initialize personnel within user group if not exists
                if (!isset($userGroups[$userId]['personnel_list'][$personnelId])) {
                    $userGroups[$userId]['personnel_list'][$personnelId] = [
                        'id' => $change['personnel_id'],
                        'nrp' => $change['nrp'] ?? 'N/A',
                        'nama' => $change['nama'] ?? 'Unknown',
                        'pangkat' => $change['pangkat'] ?? '',
                        'korp' => $change['korp'] ?? '',
                        'matra' => $change['matra'] ?? '',
                        'status_data' => 'pending',
                        'user_full_name' => $change['user_full_name'] ?? 'Unknown User',
                        'username' => $change['username'] ?? 'unknown',
                        'user_id' => $userId,
                        'submission_date' => $change['created_at'],
                        'last_modified' => $change['created_at'],
                        'pending_changes' => []
                    ];
                }
                
                $userGroups[$userId]['personnel_list'][$personnelId]['pending_changes'][] = [
                    'field_name' => $change['field_name'],
                    'old_value' => $change['old_value'],
                    'new_value' => $change['new_value'],
                    'created_at' => $change['created_at']
                ];
            }
            
            // Convert to flat array while maintaining user grouping info
            $pendingPersonnel = [];
            foreach ($userGroups as $userGroup) {
                foreach ($userGroup['personnel_list'] as $person) {
                    $person['pending_changes_count'] = count($person['pending_changes']);
                    $person['submission_date_formatted'] = date('d/m/Y H:i', strtotime($person['submission_date']));
                    $person['last_modified_formatted'] = date('d/m/Y H:i', strtotime($person['last_modified']));
                    $person['time_since_submission'] = getTimeSince($person['submission_date']);
                    $person['user_group_info'] = [
                        'user_id' => $userGroup['user_id'],
                        'user_full_name' => $userGroup['user_full_name'],
                        'username' => $userGroup['username']
                    ];
                    $pendingPersonnel[] = $person;
                }
            }
        }
    } catch (Exception $e) {
        error_log("Database query error: " . $e->getMessage());
    }
    
    // If no real data from update_history, try personnel table directly
    if (!$hasRealData) {
        try {
            $sql = "
                SELECT 
                    p.*,
                    u.full_name as user_full_name,
                    u.username,
                    p.created_at as submission_date,
                    p.updated_at as last_modified,
                    0 as pending_changes_count
                FROM personnel p
                LEFT JOIN users u ON p.user_id = u.id
                WHERE p.status_data = 'pending'
                ORDER BY p.created_at ASC
            ";
            
            $stmt = $pdo->prepare($sql);
            $stmt->execute();
            $pendingPersonnel = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            if (!empty($pendingPersonnel)) {
                $hasRealData = true;
                foreach ($pendingPersonnel as &$person) {
                    $person['pending_changes'] = [];
                    $person['submission_date_formatted'] = date('d/m/Y H:i', strtotime($person['submission_date']));
                    $person['last_modified_formatted'] = date('d/m/Y H:i', strtotime($person['last_modified']));
                    $person['time_since_submission'] = getTimeSince($person['submission_date']);
                }
            }
        } catch (Exception $e) {
            error_log("Personnel table query error: " . $e->getMessage());
        }
    }
    
    // No sample data - only show real pending personnel data
    // This ensures admin only sees actual submitted data, not demo content
    
    // Get summary statistics
    $stats = [
        'total_pending' => count($pendingPersonnel),
        'total_changes' => array_sum(array_column($pendingPersonnel, 'pending_changes_count')),
        'newest_submission' => !empty($pendingPersonnel) ? min(array_column($pendingPersonnel, 'submission_date')) : null,
        'oldest_submission' => !empty($pendingPersonnel) ? max(array_column($pendingPersonnel, 'submission_date')) : null,
        'has_real_data' => $hasRealData
    ];
    
    sendResponse(true, [
        'pending_personnel' => $pendingPersonnel,
        'statistics' => $stats,
        'last_updated' => date('Y-m-d H:i:s'),
        'refresh_interval' => 15 // seconds
    ]);
    
} catch (Exception $e) {
    error_log("Admin pending personnel API error: " . $e->getMessage());
    sendResponse(false, null, 'Error fetching pending personnel data');
}

// Helper function to calculate time since
function getTimeSince($datetime) {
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
