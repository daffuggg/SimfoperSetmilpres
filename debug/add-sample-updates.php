<?php
// debug/add-sample-updates.php
require_once '../config/database.php';

try {
    $pdo = getConnection();
    
    // Get some personnel IDs
    $stmt = $pdo->query("SELECT id, nama FROM personnel LIMIT 3");
    $personnel = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    if (empty($personnel)) {
        echo "No personnel found. Please add some personnel first.\n";
        exit();
    }
    
    // Add sample update history
    $updateTypes = [
        ['field_name' => 'alamat', 'old_value' => 'Jl. Lama No. 123', 'new_value' => 'Jl. Baru No. 456'],
        ['field_name' => 'no_telp', 'old_value' => '08123456789', 'new_value' => '08987654321'],
        ['field_name' => 'pendidikan_terakhir', 'old_value' => 'SMA', 'new_value' => 'S1'],
        ['field_name' => 'status_perkawinan', 'old_value' => 'Belum Menikah', 'new_value' => 'Menikah'],
        ['field_name' => 'agama', 'old_value' => 'Islam', 'new_value' => 'Islam'],
    ];
    
    foreach ($personnel as $p) {
        // Add 2-3 random updates for each personnel
        $numUpdates = rand(1, 3);
        $selectedUpdates = array_rand($updateTypes, $numUpdates);
        
        if (!is_array($selectedUpdates)) {
            $selectedUpdates = [$selectedUpdates];
        }
        
        foreach ($selectedUpdates as $idx) {
            $update = $updateTypes[$idx];
            
            $stmt = $pdo->prepare("
                INSERT INTO update_history (
                    personnel_id, field_name, old_value, new_value, 
                    status, created_at, reason
                ) VALUES (?, ?, ?, ?, 'pending', NOW(), 'Update data personel')
            ");
            
            $stmt->execute([
                $p['id'],
                $update['field_name'],
                $update['old_value'],
                $update['new_value']
            ]);
            
            echo "Added update for {$p['nama']}: {$update['field_name']}\n";
        }
    }
    
    echo "\nSample update history created successfully!\n";
    
} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
}
?>
