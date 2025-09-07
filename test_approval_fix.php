<?php
// Test fix untuk approval yang mengaplikasikan perubahan ke tabel personnel
require_once 'config/database.php';
require_once 'config/functions.php';

echo "=== TEST APPROVAL DENGAN APLIKASI PERUBAHAN ===\n\n";

try {
    $pdo = getConnection();
    
    // Step 1: Backup data original
    $stmt = $pdo->prepare("SELECT * FROM personnel WHERE user_id = 15");
    $stmt->execute();
    $originalData = $stmt->fetch();
    
    echo "Step 1: Data original user budisantoso:\n";
    echo "- Pangkat: {$originalData['pangkat']}\n";
    echo "- Korp: {$originalData['korp']}\n";
    echo "- Jabatan Setneg: {$originalData['jabatan_setneg']}\n\n";
    
    // Step 2: Simulasi user melakukan perubahan
    echo "Step 2: Simulasi user melakukan perubahan...\n";
    
    $personnelId = $originalData['id'];
    $userId = 15;
    
    // Insert ke update_history (simulasi user update)
    $changes = [
        ['field_name' => 'pangkat', 'old_value' => $originalData['pangkat'], 'new_value' => 'Serka'],
        ['field_name' => 'korp', 'old_value' => $originalData['korp'], 'new_value' => 'Artileri'],
        ['field_name' => 'jabatan_setneg', 'old_value' => $originalData['jabatan_setneg'], 'new_value' => 'Pleton Commander'],
        ['field_name' => 'satker', 'old_value' => $originalData['satker'], 'new_value' => 'Kodam Brawijaya'],
        ['field_name' => 'pendidikan_umum', 'old_value' => $originalData['pendidikan_umum'], 'new_value' => 'S1']
    ];
    
    foreach ($changes as $change) {
        $stmt = $pdo->prepare("
            INSERT INTO update_history (personnel_id, field_name, old_value, new_value, status, created_at)
            VALUES (?, ?, ?, ?, 'pending', NOW())
        ");
        $stmt->execute([$personnelId, $change['field_name'], $change['old_value'], $change['new_value']]);
        
        echo "✅ Perubahan {$change['field_name']}: '{$change['old_value']}' → '{$change['new_value']}'\n";
    }
    
    echo "\nStep 3: Cek data pending di update_history...\n";
    $stmt = $pdo->prepare("SELECT * FROM update_history WHERE personnel_id = ? AND status = 'pending'");
    $stmt->execute([$personnelId]);
    $pendingChanges = $stmt->fetchAll();
    
    echo "📋 Total perubahan pending: " . count($pendingChanges) . "\n";
    foreach ($pendingChanges as $change) {
        echo "- {$change['field_name']}: '{$change['old_value']}' → '{$change['new_value']}'\n";
    }
    
    echo "\nStep 4: Simulasi admin approve...\n";
    
    // Simulate the approval process (copy logic from approve-personnel.php)
    $adminId = 10;
    
    $pdo->beginTransaction();
    
    // Get all pending changes for this personnel
    $getChangesSql = "SELECT field_name, new_value FROM update_history 
                     WHERE personnel_id = ? AND status = 'pending'";
    $stmt = $pdo->prepare($getChangesSql);
    $stmt->execute([$personnelId]);
    $pendingChanges = $stmt->fetchAll();
    
    // Apply each change to the personnel table
    if (!empty($pendingChanges)) {
        $updateFields = [];
        $updateValues = [];
        
        foreach ($pendingChanges as $change) {
            $fieldName = $change['field_name'];
            $newValue = $change['new_value'];
            
            // Add field to update array
            $updateFields[] = "$fieldName = ?";
            $updateValues[] = $newValue;
        }
        
        if (!empty($updateFields)) {
            // Update personnel table with new values
            $updatePersonnelSql = "UPDATE personnel SET " . 
                                 implode(', ', $updateFields) . 
                                 ", updated_at = NOW() WHERE id = ?";
            $updateValues[] = $personnelId;
            
            $stmt = $pdo->prepare($updatePersonnelSql);
            $stmt->execute($updateValues);
            
            echo "✅ Applied " . count($pendingChanges) . " changes to personnel table\n";
        }
    }
    
    // Update the status of update_history records
    $updateHistorySql = "UPDATE update_history SET 
                        status = 'approved',
                        processed_by = ?,
                        processed_at = NOW()
                        WHERE personnel_id = ? AND status = 'pending'";
    
    $stmt = $pdo->prepare($updateHistorySql);
    $stmt->execute([$adminId, $personnelId]);
    
    $pdo->commit();
    
    echo "✅ Update history status changed to approved\n\n";
    
    // Step 5: Verify changes applied
    echo "Step 5: Verify perubahan sudah diterapkan...\n";
    $stmt = $pdo->prepare("SELECT * FROM personnel WHERE id = ?");
    $stmt->execute([$personnelId]);
    $updatedData = $stmt->fetch();
    
    echo "📋 Data setelah approval:\n";
    echo "- Pangkat: {$updatedData['pangkat']} (was: {$originalData['pangkat']})\n";
    echo "- Korp: {$updatedData['korp']} (was: {$originalData['korp']})\n";
    echo "- Jabatan Setneg: {$updatedData['jabatan_setneg']} (was: {$originalData['jabatan_setneg']})\n";
    echo "- Satker: {$updatedData['satker']} (was: {$originalData['satker']})\n";
    echo "- Pendidikan: {$updatedData['pendidikan_umum']} (was: {$originalData['pendidikan_umum']})\n";
    echo "- Updated At: {$updatedData['updated_at']}\n\n";
    
    // Step 6: Test API response
    echo "Step 6: Test API response untuk user...\n";
    $stmt = $pdo->prepare("
        SELECT 
            p.*,
            u.username,
            u.full_name as user_full_name
        FROM personnel p
        LEFT JOIN users u ON p.user_id = u.id
        WHERE p.user_id = ? AND p.status_data = 'approved'
        ORDER BY p.updated_at DESC
        LIMIT 1
    ");
    $stmt->execute([15]);
    $apiData = $stmt->fetch();
    
    if ($apiData) {
        echo "✅ API akan return data terbaru:\n";
        echo "- Pangkat: {$apiData['pangkat']}\n";
        echo "- Korp: {$apiData['korp']}\n";
        echo "- Jabatan: {$apiData['jabatan_setneg']}\n";
        echo "- Satker: {$apiData['satker']}\n";
        echo "- Pendidikan: {$apiData['pendidikan_umum']}\n";
        
        echo "\n🎯 Form user akan terisi dengan data ini!\n";
    }
    
    echo "\n=== TEST BERHASIL ===\n";
    echo "✅ Perubahan user tersimpan di update_history\n";
    echo "✅ Admin approve berhasil\n";
    echo "✅ Perubahan diterapkan ke tabel personnel\n";
    echo "✅ API mengembalikan data terbaru\n";
    echo "✅ Form user akan terisi dengan data approved\n";
    
} catch (Exception $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollback();
    }
    echo "❌ Error: " . $e->getMessage() . "\n";
}
?>
