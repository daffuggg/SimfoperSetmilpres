<?php
// Test the search API directly
$_GET['nama'] = 'sari';

// Start session to simulate logged in user
session_start();
$_SESSION['user_id'] = 1;
$_SESSION['username'] = 'admin';
$_SESSION['role'] = 'admin';

// Include the API file
include __DIR__ . '/../api/user/search-personnel.php';
?>
