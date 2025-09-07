<?php
require_once 'config/database.php';

try {
    $conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
    
    echo "Adding sample personnel data...\n";
    
    // Add personnel data for existing users
    $personnel_sql = "INSERT INTO `personnel` 
    (`user_id`, `nrp`, `nama`, `pangkat`, `korp`, `matra`, `tanggal_lahir`, `jenis_kelamin`, `status_kepegawaian`, `status_data`, `satker`, `jabatan_setneg`, `pendidikan_umum`, `status_kawin`)
    VALUES
    (15, '123456789', 'Serda Budi Santoso', 'Serda', 'Infanteri', 'TNI AD', '1990-05-15', 'Laki-laki', 'Aktif', 'approved', 'Kodam Jaya', 'Anggota Staff', 'SMA', 'Menikah'),
    (16, '987654321', 'Kopda Sari Dewi', 'Kopda', 'Polwan', 'POLRI', '1992-08-22', 'Perempuan', 'Aktif', 'approved', 'Polda Metro Jaya', 'Anggota Polwan', 'D3', 'Belum Menikah'),
    (12, '456789123', 'User Test', 'Letda', 'Kavaleri', 'TNI AD', '1988-12-03', 'Laki-laki', 'Aktif', 'pending', 'Kodam Brawijaya', 'Pleton Commander', 'S1', 'Menikah')";
    
    if ($conn->query($personnel_sql)) {
        echo "✓ Personnel data added for existing users\n";
    } else {
        echo "Error adding personnel: " . $conn->error . "\n";
    }
    
    // Update dashboard stats
    $stats_sql = "INSERT INTO `dashboard_stats` 
    (`stat_date`, `total_personnel`, `total_tni`, `total_tni_ad`, `total_tni_au`, `total_tni_al`, `total_polri`, `total_active`, `total_inactive`)
    VALUES
    (CURDATE(), 3, 2, 2, 0, 0, 1, 3, 0)";
    
    if ($conn->query($stats_sql)) {
        echo "✓ Dashboard statistics updated\n";
    } else {
        echo "Note: Dashboard stats may already exist\n";
    }
    
    echo "\n=== SYSTEM READY FOR TESTING ===\n";
    echo "Database now contains:\n";
    
    // Show current data counts
    $result = $conn->query("SELECT COUNT(*) as count FROM users");
    $count = $result->fetch_assoc()['count'];
    echo "- Users: $count\n";
    
    $result = $conn->query("SELECT COUNT(*) as count FROM personnel");
    $count = $result->fetch_assoc()['count'];
    echo "- Personnel: $count\n";
    
    $result = $conn->query("SELECT COUNT(*) as count FROM activity_log");
    $count = $result->fetch_assoc()['count'];
    echo "- Activity logs: $count\n";
    
    echo "\nTest credentials:\n";
    echo "- admin / admin123 (Administrator)\n";
    echo "- budisantoso / budi123 (TNI AD Personnel)\n";
    echo "- saridewi / sari123 (POLRI Personnel)\n";
    echo "- user / user123 (General User)\n";
    
} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
}
?>
