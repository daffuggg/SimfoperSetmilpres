<?php
// api/auth/login.php
session_start();

header('Content-Type: application/json');

// Include required files
require_once '../../config/database.php';
require_once '../../config/network-security.php';
require_once '../../includes/auth.php';

// Check if request is POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit();
}

// Verify CSRF token
if (!isset($_POST['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) {
    echo json_encode(['success' => false, 'message' => 'Invalid CSRF token']);
    exit();
}

// Get form data
$username = trim($_POST['username'] ?? '');
$password = $_POST['password'] ?? '';

// Validation
if (empty($username) || empty($password)) {
    echo json_encode(['success' => false, 'message' => 'Username dan password harus diisi']);
    exit();
}

try {
    $conn = getDBConnection();
    
    // Get user from database
    $sql = "SELECT id, username, password, role, full_name, is_active FROM users WHERE username = ? AND is_active = 1 LIMIT 1";
    $user = getSingleRow($conn, $sql, [$username]);
    
    if ($user && password_verify($password, $user['password'])) {
        // Login successful
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['username'] = $user['username'];
        $_SESSION['full_name'] = $user['full_name'];
        $_SESSION['role'] = $user['role'];
        $_SESSION['login_time'] = time();
        
        // Update last login
        $updateSql = "UPDATE users SET last_login = NOW() WHERE id = ?";
        executeQuery($conn, $updateSql, [$user['id']]);
        
        // Log successful login
        $logSql = "INSERT INTO activity_log (user_id, action, description, ip_address, user_agent) VALUES (?, ?, ?, ?, ?)";
        executeQuery($conn, $logSql, [
            $user['id'], 
            'LOGIN', 
            'User logged in successfully',
            getClientIP(),
            $_SERVER['HTTP_USER_AGENT'] ?? 'Unknown'
        ]);
        
        // Determine redirect URL
        $redirect = ($user['role'] === 'admin') ? '../pages/admin/dashboard.php' : '../pages/user/dashboard.php';
        
        echo json_encode([
            'success' => true,
            'message' => 'Login berhasil',
            'redirect' => $redirect,
            'user' => [
                'id' => $user['id'],
                'username' => $user['username'],
                'full_name' => $user['full_name'],
                'role' => $user['role']
            ]
        ]);
        
    } else {
        // Login failed
        $logSql = "INSERT INTO activity_log (user_id, action, description, ip_address, user_agent) VALUES (?, ?, ?, ?, ?)";
        executeQuery($conn, $logSql, [
            null, 
            'LOGIN_FAILED', 
            "Failed login attempt for username: $username",
            getClientIP(),
            $_SERVER['HTTP_USER_AGENT'] ?? 'Unknown'
        ]);
        
        echo json_encode([
            'success' => false,
            'message' => 'Username atau password salah'
        ]);
    }
    
    closeDBConnection($conn);
    
} catch (Exception $e) {
    error_log("Login API error: " . $e->getMessage());
    echo json_encode([
        'success' => false,
        'message' => 'Terjadi kesalahan sistem. Silakan coba lagi.'
    ]);
}
?>