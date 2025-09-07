<?php
// Set session settings before starting session
ini_set('session.cookie_lifetime', 0);
ini_set('session.gc_maxlifetime', 3600);

session_start();

// Set session with proper values
$_SESSION['user_id'] = 12;
$_SESSION['username'] = 'user';
$_SESSION['full_name'] = 'User Test';
$_SESSION['role'] = 'user';
$_SESSION['login_time'] = time();

echo "Session set successfully!<br>";
echo "User ID: " . $_SESSION['user_id'] . "<br>";
echo "Username: " . $_SESSION['username'] . "<br>";
echo "Role: " . $_SESSION['role'] . "<br>";
echo "Session ID: " . session_id() . "<br><br>";

echo '<a href="../pages/user/document.php" style="display: inline-block; padding: 10px 20px; background: #ffd700; color: #000; text-decoration: none; border-radius: 5px; margin-right: 10px;">Go to Document Page</a>';
echo '<a href="../pages/user/profile.php" style="display: inline-block; padding: 10px 20px; background: #007bff; color: #fff; text-decoration: none; border-radius: 5px;">Go to Profile Page</a>';
?>
