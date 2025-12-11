<?php
// Debug file untuk memeriksa nilai matra dalam database

require_once 'config/database.php';

try {
    $pdo = getConnection();
    
    // Tampilkan semua nilai matra yang ada di database
    $stmt = $pdo->query('SELECT matra, COUNT(*) as count FROM personnel GROUP BY matra');
    
    echo "=== NILAI MATRA DALAM DATABASE ===\n";
    while ($row = $stmt->fetch()) {
        echo $row['matra'] . ': ' . $row['count'] . " records\n";
    }
    echo "\n";
    
    // Periksa data TNI dengan query yang sama seperti di export
    $stmtTni = $pdo->query("SELECT matra, COUNT(*) as count FROM personnel WHERE matra IN ('AD', 'AU', 'AL') GROUP BY matra");
    
    echo "=== QUERY UNTUK TNI ===\n";
    $tniCount = 0;
    while ($row = $stmtTni->fetch()) {
        echo $row['matra'] . ': ' . $row['count'] . " records\n";
        $tniCount += $row['count'];
    }
    echo "Total TNI: " . $tniCount . " records\n\n";
    
    // Periksa juga dengan format TNI AD, TNI AU, TNI AL
    $stmtTni2 = $pdo->query("SELECT matra, COUNT(*) as count FROM personnel WHERE matra IN ('TNI AD', 'TNI AU', 'TNI AL') GROUP BY matra");
    
    echo "=== QUERY UNTUK TNI DENGAN FORMAT BERBEDA ===\n";
    $tniCount2 = 0;
    while ($row = $stmtTni2->fetch()) {
        echo $row['matra'] . ': ' . $row['count'] . " records\n";
        $tniCount2 += $row['count'];
    }
    echo "Total TNI (format 2): " . $tniCount2 . " records\n\n";
    
    // Periksa data POLRI
    $stmtPolri = $pdo->query("SELECT matra, COUNT(*) as count FROM personnel WHERE matra = 'POLRI' GROUP BY matra");
    
    echo "=== QUERY UNTUK POLRI ===\n";
    $polriCount = 0;
    while ($row = $stmtPolri->fetch()) {
        echo $row['matra'] . ': ' . $row['count'] . " records\n";
        $polriCount += $row['count'];
    }
    echo "Total POLRI: " . $polriCount . " records\n\n";
    
    // Periksa semua personel
    $stmtAll = $pdo->query("SELECT COUNT(*) as count FROM personnel WHERE status_data = 'approved'");
    $allCount = $stmtAll->fetch()['count'];
    
    echo "=== TOTAL PERSONEL ===\n";
    echo "Total semua personel approved: " . $allCount . " records\n";
    
} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
}
?>