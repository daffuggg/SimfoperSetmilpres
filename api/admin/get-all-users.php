<?php
// api/admin/get-all-users.php
session_start();
require_once '../../config/database.php';
require_once '../../includes/auth.php';

// Enable error reporting for debugging
ini_set('display_errors', 1);
error_reporting(E_ALL);

// Set JSON header
header('Content-Type: application/json');

// Check authentication and admin role
if (!isLoggedIn() || $_SESSION['role'] !== 'admin') {
    http_response_code(401);
    echo json_encode([
        'success' => false,
        'message' => 'Akses tidak diizinkan. Silakan login sebagai administrator.'
    ]);
    exit();
}

try {
    // Log untuk membantu debug
    error_log("Attempting to connect to database in get-all-users.php");
    
    $pdo = getConnection();
    
    // Check if database connection is working
    if (!$pdo) {
        error_log("Database connection is null in get-all-users.php");
        throw new Exception("Failed to connect to database");
    }
    
    error_log("Database connection successful in get-all-users.php");
    
    // Check if users table exists
    $stmt = $pdo->query("SHOW TABLES LIKE 'users'");
    if ($stmt->rowCount() == 0) {
        throw new Exception("Users table does not exist");
    }
    
    // Set default values for pagination and search
    $page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
    $limit = isset($_GET['limit']) ? (int)$_GET['limit'] : 10;
    $search = isset($_GET['search']) ? trim($_GET['search']) : '';
    
    // Log untuk debug
    error_log("Page: $page, Limit: $limit, Search: $search");
    
    // Validasi input
    if ($page < 1) $page = 1;
    if ($limit < 1) $limit = 10;
    if ($limit > 100) $limit = 100; // Prevent too large queries
    
    // Calculate offset
    $offset = ($page - 1) * $limit;
    
    // Prepare base query
    $countQuery = "SELECT COUNT(*) as total FROM users u";
    $userQuery = "
        SELECT 
            u.id,
            u.username,
            u.full_name,
            u.role,
            u.created_at,
            u.last_login,
            u.is_active
        FROM users u";
    
    // Add search condition if provided
    $countParams = [];
    $userParams = [];
    if (!empty($search)) {
        $whereClause = " WHERE (u.username LIKE ? OR u.full_name LIKE ?)";
        $countQuery .= $whereClause;
        $userQuery .= $whereClause;
        $countParams[] = "%$search%";
        $countParams[] = "%$search%";
        $userParams[] = "%$search%";
        $userParams[] = "%$search%";
    }
    
    // Add sorting
    $userQuery .= " ORDER BY u.created_at DESC";
    
    // Add pagination - using direct values instead of parameters for LIMIT and OFFSET
    $userQuery .= " LIMIT $limit OFFSET $offset";
    // No need to add these to $userParams anymore since we're using direct values
    
    // Log queries for debug
    error_log("Count query: $countQuery");
    error_log("User query: $userQuery");
    error_log("Count params: " . json_encode($countParams));
    error_log("User params: " . json_encode($userParams));
    
    // Get total count - use try-catch untuk menangkap error
    try {
        $countStmt = $pdo->prepare($countQuery);
        $countStmt->execute($countParams);
        $totalResult = $countStmt->fetch(PDO::FETCH_ASSOC);
        $totalCount = $totalResult ? (int)$totalResult['total'] : 0;
        
        error_log("Total count: $totalCount");
    } catch (PDOException $e) {
        error_log("Error executing count query: " . $e->getMessage());
        error_log("Query: $countQuery");
        error_log("Params: " . json_encode($countParams));
        throw $e; // Re-throw the exception after logging
    }
    
    // Get paginated users - use try-catch untuk menangkap error
    try {
        $stmt = $pdo->prepare($userQuery);
        $stmt->execute($userParams);
    } catch (PDOException $e) {
        error_log("Error executing user query: " . $e->getMessage());
        error_log("Query: $userQuery");
        error_log("Params: " . json_encode($userParams));
        throw $e; // Re-throw the exception after logging
    }
    
    if (!$stmt) {
        throw new Exception("Failed to execute users query");
    }
    
    $users = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Get personnel count for each user separately
    foreach ($users as &$user) {
        try {
            $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM personnel WHERE user_id = ?");
            $stmt->execute([$user['id']]);
            $result = $stmt->fetch(PDO::FETCH_ASSOC);
            $user['personnel_count'] = $result ? (int)$result['count'] : 0;
        } catch (PDOException $e) {
            error_log("Error getting personnel count: " . $e->getMessage());
            // If personnel table doesn't exist or query fails, set count to 0
            $user['personnel_count'] = 0;
        } catch (Exception $e) {
            error_log("General error getting personnel count: " . $e->getMessage());
            $user['personnel_count'] = 0;
        }
        
        $user['is_active'] = (bool)$user['is_active'];
        
        // Format dates
        if ($user['created_at']) {
            $user['created_at_formatted'] = date('d M Y H:i', strtotime($user['created_at']));
        } else {
            $user['created_at_formatted'] = 'N/A';
        }
        
        if ($user['last_login']) {
            $user['last_login_formatted'] = date('d M Y H:i', strtotime($user['last_login']));
            
            // Calculate time since last login
            $time_diff = time() - strtotime($user['last_login']);
            if ($time_diff < 300) { // 5 minutes
                $user['status'] = 'online';
            } elseif ($time_diff < 3600) { // 1 hour
                $user['status'] = 'recently_active';
            } else {
                $user['status'] = 'offline';
            }
        } else {
            $user['last_login_formatted'] = 'Belum pernah login';
            $user['status'] = 'never_logged_in';
        }
    }
    
    // Calculate pagination info
    $totalPages = ceil($totalCount / $limit);
    
    echo json_encode([
        'success' => true,
        'message' => 'Users data retrieved successfully',
        'data' => $users,
        'pagination' => [
            'totalItems' => $totalCount,
            'totalPages' => $totalPages,
            'currentPage' => $page,
            'limit' => $limit
        ]
    ]);
    
} catch (PDOException $e) {
    error_log("Database error in get-all-users.php: " . $e->getMessage());
    error_log("Stack trace: " . $e->getTraceAsString());
    http_response_code(500);
    
    // Detailed error for development environment
    if (APP_DEBUG) {
        $errorDetails = [
            'success' => false,
            'message' => 'Terjadi kesalahan database. Silakan coba lagi.',
            'error' => $e->getMessage(),
            'query' => isset($userQuery) ? $userQuery : 'Unknown',
            'userParams' => isset($userParams) ? $userParams : 'None',
            'file' => $e->getFile(),
            'line' => $e->getLine()
        ];
    } else {
        $errorDetails = [
            'success' => false,
            'message' => 'Terjadi kesalahan database. Silakan coba lagi.'
        ];
    }
    
    echo json_encode($errorDetails);
} catch (Exception $e) {
    error_log("General error in get-all-users.php: " . $e->getMessage());
    error_log("Stack trace: " . $e->getTraceAsString());
    http_response_code(500);
    
    if (APP_DEBUG) {
        echo json_encode([
            'success' => false,
            'message' => 'Terjadi kesalahan sistem. Silakan coba lagi.',
            'error' => $e->getMessage(),
            'file' => $e->getFile(),
            'line' => $e->getLine()
        ]);
    } else {
        echo json_encode([
            'success' => false,
            'message' => 'Terjadi kesalahan sistem. Silakan coba lagi.'
        ]);
    }
}
?>
