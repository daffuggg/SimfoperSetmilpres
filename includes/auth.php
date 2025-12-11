<?php
// includes/auth.php
// Authentication helper functions

/**
 * Check if user is logged in
 * @return bool
 */
function isLoggedIn() {
    return isset($_SESSION['user_id']) && !empty($_SESSION['user_id']);
}

/**
 * Get current user data
 * @return array|null
 */
function getCurrentUser() {
    if (!isLoggedIn()) {
        return null;
    }
    
    return [
        'id' => $_SESSION['user_id'],
        'username' => $_SESSION['username'],
        'full_name' => $_SESSION['full_name'],
        'role' => $_SESSION['role'],
        'login_time' => $_SESSION['login_time'] ?? time()
    ];
}

/**
 * Check if user has specific role
 * @param string $role
 * @return bool
 */
function hasRole($role) {
    return isLoggedIn() && $_SESSION['role'] === $role;
}

/**
 * Check if user is admin
 * @return bool
 */
function isAdmin() {
    return hasRole('admin');
}

/**
 * Verify admin access and send error response if not admin
 * @return void
 */
function verifyAdminAccess() {
    if (session_status() == PHP_SESSION_NONE) {
        session_start();
    }
    
    if (!isLoggedIn() || !isAdmin()) {
        header('Content-Type: application/json');
        http_response_code(403);
        echo json_encode([
            'success' => false,
            'message' => 'Unauthorized access. Admin privileges required.'
        ]);
        exit;
    }
}

/**
 * Check if user is regular user
 * @return bool
 */
function isUser() {
    return hasRole('user');
}

/**
 * Require login - redirect to login page if not logged in
 * @param string $redirect_to
 */
function requireLogin($redirect_to = '/auth/login.php') {
    if (!isLoggedIn()) {
        // Store the current page for redirect after login
        $_SESSION['redirect_after_login'] = $_SERVER['REQUEST_URI'];
        
        // Redirect to login page
        header("Location: $redirect_to");
        exit();
    }
}

/**
 * Require specific role - redirect if user doesn't have required role
 * @param string $required_role
 * @param string $redirect_to
 */
function requireRole($required_role, $redirect_to = '/auth/login.php') {
    requireLogin($redirect_to);
    
    if (!hasRole($required_role)) {
        // If user is logged in but doesn't have required role
        if ($required_role === 'admin' && isUser()) {
            // Regular user trying to access admin area - redirect to user dashboard
            header("Location: /pages/user/dashboard.php");
            exit();
        } else {
            // Unknown role or other issues - redirect to login
            header("Location: $redirect_to");
            exit();
        }
    }
}

/**
 * Require admin role
 * @param string $redirect_to
 */
function requireAdmin($redirect_to = '/auth/login.php') {
    requireRole('admin', $redirect_to);
}

/**
 * Logout user - destroy session and redirect
 * @param string $redirect_to
 */
function logout($redirect_to = '/auth/login.php') {
    // Unset all session variables
    $_SESSION = array();
    
    // Destroy the session cookie
    if (ini_get("session.use_cookies")) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000,
            $params["path"], $params["domain"],
            $params["secure"], $params["httponly"]
        );
    }
    
    // Destroy the session
    session_destroy();
    
    // Redirect to login page
    header("Location: $redirect_to");
    exit();
}

/**
 * Generate CSRF token
 * @return string
 */
function generateCSRFToken() {
    if (!isset($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/**
 * Verify CSRF token
 * @param string $token
 * @return bool
 */
function verifyCSRFToken($token) {
    return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
}

/**
 * Get user's display name
 * @return string
 */
function getUserDisplayName() {
    if (!isLoggedIn()) {
        return 'Guest';
    }
    
    return $_SESSION['full_name'] ?? $_SESSION['username'] ?? 'User';
}

/**
 * Check if session is expired (optional)
 * @param int $max_lifetime Maximum session lifetime in seconds (default: 30 minutes)
 * @return bool
 */
function isSessionExpired($max_lifetime = 1800) {
    if (!isLoggedIn()) {
        return true;
    }
    
    $login_time = $_SESSION['login_time'] ?? time();
    return (time() - $login_time) > $max_lifetime;
}

/**
 * Refresh session timestamp
 */
function refreshSession() {
    if (isLoggedIn()) {
        $_SESSION['login_time'] = time();
    }
}

/**
 * Redirect based on user role
 */
function redirectToDashboard() {
    if (isAdmin()) {
        header("Location: /pages/admin/dashboard.php");
    } elseif (isUser()) {
        header("Location: /pages/user/dashboard.php");
    } else {
        header("Location: /auth/login.php");
    }
    exit();
}
?>