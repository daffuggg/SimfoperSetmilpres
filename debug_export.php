<?php
// File: debug_export.php
// File khusus untuk membantu debug proses ekspor data personel

require_once 'config/database.php';
require_once 'includes/auth.php';

// Cek jika user adalah admin
if (!isLoggedIn() || $_SESSION['role'] !== 'admin') {
    echo "ERROR: Hanya admin yang dapat mengakses halaman ini!";
    exit;
}

echo "<h1>Debug Data Personel untuk Ekspor</h1>";

try {
    $pdo = getConnection();
    
    // Tampilkan semua nilai matra yang ada di database
    echo "<h2>1. Semua Nilai Matra dalam Database</h2>";
    echo "<table border='1' cellpadding='5'>";
    echo "<tr><th>Matra</th><th>Jumlah Personel</th></tr>";
    
    $stmt = $pdo->query('SELECT matra, COUNT(*) as count FROM personnel GROUP BY matra');
    while ($row = $stmt->fetch()) {
        echo "<tr>";
        echo "<td>" . htmlspecialchars($row['matra']) . "</td>";
        echo "<td>" . $row['count'] . "</td>";
        echo "</tr>";
    }
    echo "</table>";
    
    // Tampilkan data personel TNI (dengan filter LIKE 'TNI%')
    echo "<h2>2. Data Personel TNI (Filter LIKE 'TNI%')</h2>";
    echo "<table border='1' cellpadding='5'>";
    echo "<tr><th>NRP</th><th>Nama</th><th>Pangkat</th><th>Matra</th><th>Status</th></tr>";
    
    $stmtTni = $pdo->query("SELECT nrp, nama, pangkat, matra, status_data FROM personnel WHERE matra LIKE 'TNI%'");
    $tniCount = 0;
    while ($row = $stmtTni->fetch()) {
        echo "<tr>";
        echo "<td>" . htmlspecialchars($row['nrp']) . "</td>";
        echo "<td>" . htmlspecialchars($row['nama']) . "</td>";
        echo "<td>" . htmlspecialchars($row['pangkat']) . "</td>";
        echo "<td>" . htmlspecialchars($row['matra']) . "</td>";
        echo "<td>" . htmlspecialchars($row['status_data']) . "</td>";
        echo "</tr>";
        $tniCount++;
    }
    if ($tniCount == 0) {
        echo "<tr><td colspan='5'>Tidak ada data personel TNI</td></tr>";
    }
    echo "</table>";
    
    // Tampilkan data personel POLRI
    echo "<h2>3. Data Personel POLRI</h2>";
    echo "<table border='1' cellpadding='5'>";
    echo "<tr><th>NRP</th><th>Nama</th><th>Pangkat</th><th>Matra</th><th>Status</th></tr>";
    
    $stmtPolri = $pdo->query("SELECT nrp, nama, pangkat, matra, status_data FROM personnel WHERE matra = 'POLRI'");
    $polriCount = 0;
    while ($row = $stmtPolri->fetch()) {
        echo "<tr>";
        echo "<td>" . htmlspecialchars($row['nrp']) . "</td>";
        echo "<td>" . htmlspecialchars($row['nama']) . "</td>";
        echo "<td>" . htmlspecialchars($row['pangkat']) . "</td>";
        echo "<td>" . htmlspecialchars($row['matra']) . "</td>";
        echo "<td>" . htmlspecialchars($row['status_data']) . "</td>";
        echo "</tr>";
        $polriCount++;
    }
    if ($polriCount == 0) {
        echo "<tr><td colspan='5'>Tidak ada data personel POLRI</td></tr>";
    }
    echo "</table>";
    
    // Tampilkan query yang digunakan di export
    echo "<h2>4. Query yang Digunakan dalam Export</h2>";
    echo "<pre>";
    echo "-- Untuk TNI:\n";
    echo "SELECT pangkat, matra, COUNT(*) as jumlah \n";
    echo "FROM personnel \n";
    echo "WHERE status_data = 'approved' AND matra LIKE 'TNI%' \n";
    echo "GROUP BY pangkat, matra \n";
    echo "ORDER BY FIELD(matra, 'TNI AD', 'TNI AU', 'TNI AL', 'POLRI'), pangkat;\n\n";
    
    echo "-- Untuk POLRI:\n";
    echo "SELECT pangkat, matra, COUNT(*) as jumlah \n";
    echo "FROM personnel \n";
    echo "WHERE status_data = 'approved' AND matra = 'POLRI' \n";
    echo "GROUP BY pangkat, matra \n";
    echo "ORDER BY FIELD(matra, 'TNI AD', 'TNI AU', 'TNI AL', 'POLRI'), pangkat;\n\n";
    
    echo "-- Untuk Semua:\n";
    echo "SELECT pangkat, matra, COUNT(*) as jumlah \n";
    echo "FROM personnel \n";
    echo "WHERE status_data = 'approved' \n";
    echo "GROUP BY pangkat, matra \n";
    echo "ORDER BY FIELD(matra, 'TNI AD', 'TNI AU', 'TNI AL', 'POLRI'), pangkat;";
    echo "</pre>";
    
} catch (Exception $e) {
    echo "<h2>Error:</h2>";
    echo "<p>" . $e->getMessage() . "</p>";
}
?>