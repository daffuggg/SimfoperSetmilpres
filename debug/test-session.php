<?php
session_start();
require_once '../includes/auth.php';

echo "Session Data:\n";
print_r($_SESSION);

echo "\nIs Logged In: " . (isLoggedIn() ? 'Yes' : 'No') . "\n";

if (isLoggedIn()) {
    echo "User ID: " . $_SESSION['user_id'] . "\n";
    echo "Username: " . $_SESSION['username'] . "\n";
    echo "Role: " . $_SESSION['role'] . "\n";
}
?>
