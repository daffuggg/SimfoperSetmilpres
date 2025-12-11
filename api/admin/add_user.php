<?php
// api/admin/add_user.php
session_start();
require_once '../../config/database.php';
require_once '../../config/functions.php';
require_once '../../includes/auth.php';

// Check if user is admin
if (!isLoggedIn() || !isAdmin()) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Unauthorized access']);
    exit();
}

// Handle POST request
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    // Validation
    if (empty($username) || empty($password)) {
        echo json_encode(['success' => false, 'message' => 'Username dan password harus diisi']);
        exit();
    }

    try {
        $pdo = getConnection();
        
        // Check if username exists
        $stmt = $pdo->prepare("SELECT id FROM users WHERE username = ?");
        $stmt->execute([$username]);
        if ($stmt->fetch()) {
            echo json_encode(['success' => false, 'message' => 'Username sudah digunakan']);
            exit();
        }

        // Create new user
        $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
        $stmt = $pdo->prepare("
            INSERT INTO users (username, password, role, full_name, is_active, created_at) 
            VALUES (?, ?, 'user', ?, 1, NOW())
        ");
        $stmt->execute([$username, $hashedPassword, $username]);

        // Log activity
        $admin_id = $_SESSION['user_id'];
        logActivity($pdo, $admin_id, 'CREATE_USER', "Admin membuat user baru: $username");

        echo json_encode([
            'success' => true, 
            'message' => 'Pengguna baru berhasil ditambahkan'
        ]);
        
    } catch (PDOException $e) {
        error_log("Error adding user: " . $e->getMessage());
        echo json_encode([
            'success' => false, 
            'message' => 'Terjadi kesalahan saat menambahkan pengguna'
        ]);
    }
    exit();
}

// If not POST request
http_response_code(405);
echo json_encode(['success' => false, 'message' => 'Method not allowed']);