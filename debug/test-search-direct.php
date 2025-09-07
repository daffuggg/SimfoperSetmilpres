<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Direct database test for search functionality
require_once __DIR__ . '/../config/database.php';

$pdo = getConnection();

// Test search for 'sari' - should find "Kopda Sari Dewi"
$searchTerm = 'sari';

echo "=== Testing Search for: '$searchTerm' ===\n";

try {
    $sql = "SELECT p.*, 
               CASE 
                   WHEN p.matra = 'TNI AD' THEN 'TNI Angkatan Darat'
                   WHEN p.matra = 'TNI AU' THEN 'TNI Angkatan Udara'
                   WHEN p.matra = 'TNI AL' THEN 'TNI Angkatan Laut'
                   WHEN p.matra = 'POLRI' THEN 'Kepolisian RI'
                   ELSE p.matra
               END as matra_display
            FROM personnel p 
            WHERE p.status_data = 'approved' 
              AND (p.nama LIKE :search 
                   OR p.nrp LIKE :search 
                   OR p.pangkat LIKE :search 
                   OR p.jabatan_setneg LIKE :search 
                   OR p.jabatan_satuan LIKE :search 
                   OR p.matra LIKE :search)
            ORDER BY p.nama ASC";

    $stmt = $pdo->prepare($sql);
    $searchParam = '%' . $searchTerm . '%';
    $stmt->bindParam(':search', $searchParam, PDO::PARAM_STR);
    $stmt->execute();
    
    $results = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo "Query executed successfully.\n";
    echo "Number of results: " . count($results) . "\n\n";
    
    if (count($results) > 0) {
        foreach ($results as $person) {
            echo "Found Personnel:\n";
            echo "- ID: " . $person['id'] . "\n";
            echo "- Nama: " . $person['nama'] . "\n";
            echo "- NRP: " . $person['nrp'] . "\n";
            echo "- Pangkat: " . $person['pangkat'] . "\n";
            echo "- Jabatan Setneg: " . $person['jabatan_setneg'] . "\n";
            echo "- Jabatan Satuan: " . $person['jabatan_satuan'] . "\n";
            echo "- Matra: " . $person['matra'] . " (" . $person['matra_display'] . ")\n";
            echo "- Status: " . $person['status_data'] . "\n";
            echo "---\n";
        }
    } else {
        echo "No personnel found matching search term '$searchTerm'\n";
    }
    
    // Show all approved personnel for reference
    echo "\n=== All Approved Personnel ===\n";
    $allSql = "SELECT nama, nrp, pangkat FROM personnel WHERE status_data = 'approved' ORDER BY nama";
    $allStmt = $pdo->prepare($allSql);
    $allStmt->execute();
    $allResults = $allStmt->fetchAll(PDO::FETCH_ASSOC);
    
    foreach ($allResults as $person) {
        echo "- " . $person['nama'] . " (NRP: " . $person['nrp'] . ", " . $person['pangkat'] . ")\n";
    }
    
} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
}
?>
