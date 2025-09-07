<?php
session_start();

// Check if user is already logged in
if (isset($_SESSION['user_id'])) {
    // Redirect based on role
    if ($_SESSION['role'] === 'admin') {
        header('Location: pages/admin/dashboard.php');
    } else {
        header('Location: pages/user/dashboard.php');
    }
    exit();
}

// If not logged in, redirect to login page
header('Location: auth/login.php');
exit();
?>
