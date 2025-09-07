<?php
// Debug script untuk melihat data yang dikirim ke update-profile.php
require_once 'config/database.php';
require_once 'config/functions.php';

echo "=== DEBUG UPDATE PROFILE DATA IDENTITAS ===\n\n";

try {
    $pdo = getConnection();
    
    // Simulate user login
    session_start();
    $_SESSION['user_id'] = 15;
    $_SESSION['username'] = 'budisantoso';
    $_SESSION['role'] = 'user';
    
    // Get current data untuk user budisantoso
    $stmt = $pdo->prepare("SELECT * FROM personnel WHERE user_id = 15");
    $stmt->execute();
    $currentData = $stmt->fetch();
    
    echo "Step 1: Data saat ini di database:\n";
    echo "- NRP: {$currentData['nrp']}\n";
    echo "- Nama: {$currentData['nama']}\n";
    echo "- Tanggal Lahir: {$currentData['tanggal_lahir']}\n";
    echo "- Jenis Kelamin: {$currentData['jenis_kelamin']}\n";
    echo "- Status Kawin: {$currentData['status_kawin']}\n";
    echo "- UK Kemeja PDH: {$currentData['uk_kemeja_pdh']}\n\n";
    
    echo "Step 2: Simulasi perubahan Data Identitas...\n";
    
    // Simulate data yang akan dikirim user (seperti dari form)
    $newData = [
        'nrp' => '456789123',  // Same as before
        'nama' => 'User Test Updated',  // Changed
        'tanggal_lahir' => '1988-12-05',  // Changed from 03 to 05
        'jenis_kelamin' => 'Perempuan',  // Changed from Laki-laki
        'status_kawin' => 'K-1',  // Same as in the screenshot
        'uk_kemeja_pdh' => 'M',  // Same as in the screenshot
        // Keep other fields same
        'pangkat' => $currentData['pangkat'],
        'matra' => $currentData['matra'],
        'korp' => $currentData['korp'],
        'jabatan_setneg' => $currentData['jabatan_setneg'],
        'satker' => $currentData['satker'],
        'pendidikan_umum' => $currentData['pendidikan_umum']
    ];
    
    echo "Data baru yang akan dikirim:\n";
    echo "- NRP: {$newData['nrp']} (no change)\n";
    echo "- Nama: {$newData['nama']} (CHANGED)\n";
    echo "- Tanggal Lahir: {$newData['tanggal_lahir']} (CHANGED)\n";
    echo "- Jenis Kelamin: {$newData['jenis_kelamin']} (CHANGED)\n\n";
    
    echo "Step 3: Simulasi proses update...\n";
    
    $personnelId = $currentData['id'];
    $userId = 15;
    
    // Fields that can be updated (from API)
    $updatableFields = [
        'nrp', 'nama', 'pangkat', 'korp', 'sumber_masuk_tni', 'tmt_masuk_tni',
        'jabatan_setneg', 'jabatan_satuan', 'matra', 'tmt_kep_tni', 'nomor_kep_tni',
        'tmt_kep_men', 'nomor_kep_men', 'tanggal_lahir', 'jenis_kelamin', 'satker',
        'riil_tempat_dinas', 'pendidikan_umum', 'jurusan', 'status_kawin',
        'uk_topi', 'uk_kemeja_pdh', 'uk_celana_pdh', 'uk_kaos_olahraga', 
        'uk_pdl', 'uk_kaos_pdl', 'uk_sepatu', 'status_kepegawaian'
    ];
    
    $changedFields = [];
    
    foreach ($updatableFields as $field) {
        $newValue = $newData[$field] ?? null;
        $oldValue = $currentData[$field];
        
        if ($newValue != $oldValue) {
            $changedFields[] = [
                'field' => $field,
                'old' => $oldValue,
                'new' => $newValue
            ];
            
            echo "DETECTED CHANGE: $field\n";
            echo "  Old: '$oldValue'\n";
            echo "  New: '$newValue'\n\n";
            
            // Save to update_history
            $stmt = $pdo->prepare("
                INSERT INTO update_history (personnel_id, field_name, old_value, new_value, updated_by, status) 
                VALUES (?, ?, ?, ?, ?, 'pending')
            ");
            $stmt->execute([$personnelId, $field, $oldValue, $newValue, $userId]);
        }
    }
    
    echo "Step 4: Hasil deteksi perubahan:\n";
    echo "Total fields yang berubah: " . count($changedFields) . "\n";
    
    if (!empty($changedFields)) {
        foreach ($changedFields as $change) {
            echo "- {$change['field']}: '{$change['old']}' → '{$change['new']}'\n";
        }
    }
    
    echo "\nStep 5: Cek data di update_history:\n";
    $stmt = $pdo->prepare("
        SELECT field_name, old_value, new_value, status, created_at 
        FROM update_history 
        WHERE personnel_id = ? AND status = 'pending'
        ORDER BY created_at DESC
        LIMIT 10
    ");
    $stmt->execute([$personnelId]);
    $history = $stmt->fetchAll();
    
    if (!empty($history)) {
        foreach ($history as $h) {
            echo "- {$h['field_name']}: '{$h['old_value']}' → '{$h['new_value']}' ({$h['created_at']})\n";
        }
    } else {
        echo "Tidak ada data di update_history\n";
    }
    
    echo "\n=== KESIMPULAN ===\n";
    if (count($changedFields) > 0) {
        echo "✅ Sistem DAPAT mendeteksi perubahan Data Identitas\n";
        echo "✅ Data tersimpan di update_history\n";
        echo "✅ Akan muncul di riwayat perubahan\n";
    } else {
        echo "❌ Tidak ada perubahan terdeteksi\n";
        echo "❌ Kemungkinan data yang dikirim sama dengan data di database\n";
    }
    
} catch (Exception $e) {
    echo "❌ Error: " . $e->getMessage() . "\n";
}
?>
