<?php
session_start();

// Force login as user test
$_SESSION['user_id'] = 12;
$_SESSION['username'] = 'user';
$_SESSION['full_name'] = 'User Test';
$_SESSION['role'] = 'user';
$_SESSION['login_time'] = time();

echo "Session set for user test. <a href='../pages/user/profile.php'>Go to Profile</a>";
?>
