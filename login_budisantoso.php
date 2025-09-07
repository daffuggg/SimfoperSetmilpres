<?php
// Script untuk login sebagai user budisantoso untuk testing
session_start();

// Set session untuk user budisantoso
$_SESSION['user_id'] = 15;
$_SESSION['username'] = 'budisantoso';
$_SESSION['role'] = 'user';
$_SESSION['full_name'] = 'Serda Budi Santoso';

echo "Session set untuk user budisantoso. Redirecting ke halaman profile...\n";

// Redirect ke halaman profile
header('Location: pages/user/profile.php');
exit();
?>
