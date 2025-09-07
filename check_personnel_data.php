<?php
require_once 'config/database.php';

try {
    $pdo = getConnection();

    // Cek user yang ada
    echo "Users yang tersedia:\n";
    $stmt = $pdo->query('SELECT id, username, full_name, role FROM users');
    $users = $stmt->fetchAll(PDO::FETCH_ASSOC);
    foreach($users as $user) {
        echo "ID: {$user['id']}, Username: {$user['username']}, Full Name: {$user['full_name']}, Role: {$user['role']}\n";
    }

    echo "\nData personnel dengan status approved:\n";
    $stmt = $pdo->query('SELECT id, user_id, nama, nrp, status_data, approved_at FROM personnel WHERE status_data = "approved"');
    $personnel = $stmt->fetchAll(PDO::FETCH_ASSOC);
    if (empty($personnel)) {
        echo "Tidak ada data personnel yang approved\n";
    } else {
        foreach($personnel as $p) {
            echo "ID: {$p['id']}, User ID: {$p['user_id']}, Nama: {$p['nama']}, NRP: {$p['nrp']}, Status: {$p['status_data']}, Approved: {$p['approved_at']}\n";
        }
    }

    echo "\nData personnel dengan status pending:\n";
    $stmt = $pdo->query('SELECT id, user_id, nama, nrp, status_data, created_at FROM personnel WHERE status_data = "pending"');
    $personnel = $stmt->fetchAll(PDO::FETCH_ASSOC);
    if (empty($personnel)) {
        echo "Tidak ada data personnel yang pending\n";
    } else {
        foreach($personnel as $p) {
            echo "ID: {$p['id']}, User ID: {$p['user_id']}, Nama: {$p['nama']}, NRP: {$p['nrp']}, Status: {$p['status_data']}, Created: {$p['created_at']}\n";
        }
    }

} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
}
?>
