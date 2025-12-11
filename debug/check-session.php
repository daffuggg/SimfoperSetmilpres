<?php
// debug/check-session.php
// Check current session state

session_start();
header('Content-Type: text/html; charset=utf-8');

echo "<h1>Session Debug</h1>";
echo "<pre>";

// Check if session exists
echo "<h2>Session Status</h2>";
echo "Session ID: " . session_id() . "\n";
echo "Session Started: " . (session_status() === PHP_SESSION_ACTIVE ? "Yes" : "No") . "\n";

// Display session data
echo "\n<h2>Session Data</h2>";
if (!empty($_SESSION)) {
    echo "User logged in: " . (isset($_SESSION['user_id']) ? "Yes" : "No") . "\n";
    if (isset($_SESSION['user_id'])) {
        echo "User ID: " . $_SESSION['user_id'] . "\n";
        echo "Username: " . ($_SESSION['username'] ?? "Not set") . "\n";
        echo "Role: " . ($_SESSION['role'] ?? "Not set") . "\n";
        echo "Login Time: " . (isset($_SESSION['login_time']) ? date('Y-m-d H:i:s', $_SESSION['login_time']) : "Not set") . "\n";
    }
    
    echo "\nAll Session Data:\n";
    print_r($_SESSION);
} else {
    echo "No session data available.\n";
}

// Check cookie status
echo "\n<h2>Session Cookies</h2>";
if (!empty($_COOKIE)) {
    echo "PHPSESSID: " . ($_COOKIE['PHPSESSID'] ?? "Not set") . "\n";
    echo "All Cookies:\n";
    print_r($_COOKIE);
} else {
    echo "No cookies available.\n";
}

// Check server variables
echo "\n<h2>Server Info</h2>";
echo "PHP Version: " . phpversion() . "\n";
echo "Session Save Path: " . session_save_path() . "\n";
echo "Session Name: " . session_name() . "\n";
echo "Session Cookie Parameters:\n";
print_r(session_get_cookie_params());

echo "</pre>";

echo "<h2>Authentication Test</h2>";
echo "<pre>";
require_once __DIR__ . '/../includes/auth.php';
echo "isLoggedIn(): " . (isLoggedIn() ? "Yes" : "No") . "\n";
if (function_exists('isAdmin')) {
    echo "isAdmin(): " . (isAdmin() ? "Yes" : "No") . "\n";
}
echo "</pre>";

// Add links to debug tools
echo "<h2>Debug Tools</h2>";
echo "<ul>";
echo "<li><a href='force-admin-login.php'>Force Admin Login</a></li>";
echo "<li><a href='force-user-login.php'>Force User Login</a></li>";
echo "<li><a href='../pages/admin/dashboard.php'>Go to Admin Dashboard</a></li>";
echo "</ul>";
?>