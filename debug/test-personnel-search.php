<?php
require_once __DIR__ . '/../config/database.php';

try {
    // Initialize PDO connection
    initPDO();
    global $pdo;
    
    echo "Testing personnel search...\n\n";
    
    // Check if personnel table exists and has data
    $stmt = $pdo->query("SELECT COUNT(*) as total FROM personnel");
    $totalPersonnel = $stmt->fetch(PDO::FETCH_ASSOC)['total'];
    
    echo "Total personnel in database: " . $totalPersonnel . "\n";
    
    // Check approved personnel
    $stmt = $pdo->query("SELECT COUNT(*) as total FROM personnel WHERE status_data = 'approved'");
    $approvedPersonnel = $stmt->fetch(PDO::FETCH_ASSOC)['total'];
    
    echo "Approved personnel: " . $approvedPersonnel . "\n";
    
    // Show sample data
    $stmt = $pdo->query("SELECT id, nrp, nama, pangkat, matra, status_data FROM personnel LIMIT 5");
    $sampleData = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo "\nSample personnel data:\n";
    foreach ($sampleData as $person) {
        echo "ID: {$person['id']}, NRP: {$person['nrp']}, Nama: {$person['nama']}, Pangkat: {$person['pangkat']}, Matra: {$person['matra']}, Status: {$person['status_data']}\n";
    }
    
    // Test search query
    echo "\nTesting search with 'budi':\n";
    $stmt = $pdo->prepare("SELECT id, nrp, nama, pangkat, matra FROM personnel WHERE status_data = 'approved' AND nama LIKE ?");
    $stmt->execute(['%budi%']);
    $searchResults = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo "Found " . count($searchResults) . " results:\n";
    foreach ($searchResults as $person) {
        echo "- {$person['nama']} ({$person['nrp']})\n";
    }
    
} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
}
?>
