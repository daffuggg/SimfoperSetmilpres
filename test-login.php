<?php
// Script untuk login otomatis sebagai user budisantoso dan test profile page
session_start();

// Set session sebagai user budisantoso yang memiliki data approved
$_SESSION['user_id'] = 15;
$_SESSION['username'] = 'budisantoso';
$_SESSION['role'] = 'user';
$_SESSION['full_name'] = 'Serda Budi Santoso';

echo "<!DOCTYPE html>";
echo "<html><head><title>Test Login - Auto Redirect</title></head><body>";
echo "<h2>Auto Login sebagai User: budisantoso</h2>";
echo "<p>Session berhasil di-set:</p>";
echo "<ul>";
echo "<li>User ID: " . $_SESSION['user_id'] . "</li>";
echo "<li>Username: " . $_SESSION['username'] . "</li>";
echo "<li>Role: " . $_SESSION['role'] . "</li>";
echo "<li>Full Name: " . $_SESSION['full_name'] . "</li>";
echo "</ul>";

echo "<p>Data approved tersedia untuk user ini. Silakan pilih halaman untuk di-test:</p>";
echo "<ul>";
echo '<li><a href="pages/user/dashboard.php">User Dashboard</a></li>';
echo '<li><a href="pages/user/profile.php">User Profile (Form akan terisi dengan data approved)</a></li>';
echo '<li><a href="api/user/get-user-profile.php">Test API Get User Profile</a></li>';
echo "</ul>";

echo "<script>";
echo "console.log('Auto login successful for user budisantoso');";
echo "console.log('User has approved data in database');";
echo "</script>";

echo "</body></html>";
?>
