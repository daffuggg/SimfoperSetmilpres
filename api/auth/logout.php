<?php
// api/auth/logout.php
session_start();

// Log the logout attempt
if (isset($_SESSION['username'])) {
    $username = $_SESSION['username'];
    $logout_time = date('Y-m-d H:i:s');
    $ip_address = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
    
    error_log("LOGOUT - Username: $username, Time: $logout_time, IP: $ip_address");
}

// Clear all session variables
$_SESSION = array();

// If it's desired to kill the session, also delete the session cookie.
// Note: This will destroy the session, and not just the session data!
if (ini_get("session.use_cookies")) {
    $params = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000,
        $params["path"], $params["domain"],
        $params["secure"], $params["httponly"]
    );
}

// Finally, destroy the session
session_destroy();

// Check if this is an AJAX request
$accept_header = $_SERVER['HTTP_ACCEPT'] ?? '';
if (strpos($accept_header, 'application/json') !== false) {
    // Return JSON response for AJAX requests
    header('Content-Type: application/json');
    echo json_encode([
        'success' => true,
        'message' => 'Logout berhasil',
        'redirect' => '../../auth/login.php'
    ]);
} else {
    // Regular redirect for form submissions
    // Check if request came from admin or user section
    $referer = $_SERVER['HTTP_REFERER'] ?? '';
    if (strpos($referer, '/admin/') !== false) {
        header("Location: ../../auth/login.php?message=logout_success");
    } else {
        header("Location: ../auth/login.php?message=logout_success");
    }
}

exit();
?>