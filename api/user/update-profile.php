<?php
// File: api/user/update-profile.php  
// API untuk update data profil (dengan approval system)

require_once '../../config/database.php';
require_once '../../config/functions.php';
require_once '../../includes/auth.php';

// Only accept POST requests
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    sendResponse(false, null, 'Method not allowed', 405);
}

// Check user session
$userId = checkUserSession();

try {
    // Get PDO connection
    $pdo = getConnection();
    
    // Get POST data
    $input = json_decode(file_get_contents('php://input'), true);
    
    if (!$input) {
        sendResponse(false, null, 'Invalid JSON data', 400);
    }
    
    // Debug - log received matra value
    error_log("Received matra value: " . ($input['matra'] ?? 'not set'));
    
    // Pastikan format matra konsisten - konversi dari underscore ke spasi jika diperlukan
    if (isset($input['matra'])) {
        // Jika format masih menggunakan underscore, ubah ke format dengan spasi
        $input['matra'] = str_replace('_', ' ', $input['matra']);
        error_log("Normalized matra value: " . $input['matra']);
        
        // Validasi apakah nilai matra valid
        $validMatras = ['TNI AD', 'TNI AU', 'TNI AL', 'POLRI'];
        if (!in_array($input['matra'], $validMatras)) {
            error_log("Invalid matra value detected: " . $input['matra']);
        }
    }

    // Start transaction
    $pdo->beginTransaction();

    // Check if personnel record exists
    $stmt = $pdo->prepare("SELECT id FROM personnel WHERE user_id = ?");
    $stmt->execute([$userId]);
    $existingPersonnel = $stmt->fetch();

    $personnelId = null;
    $isNewRecord = !$existingPersonnel;

    if ($isNewRecord) {
        // Create new personnel record with pending status
        $stmt = $pdo->prepare("
            INSERT INTO personnel (
                user_id, nrp, nama, pangkat, korp, sumber_masuk_tni, 
                tmt_masuk_tni, jabatan_setneg, jabatan_satuan, matra,
                tmt_kep_tni, nomor_kep_tni, tmt_kep_men, nomor_kep_men,
                tanggal_lahir, tempat_lahir, jenis_kelamin, satker, riil_tempat_dinas,
                pendidikan_umum, jurusan, status_kawin, agama, alamat, no_telp, email,
                uk_topi, uk_kemeja_pdh, uk_celana_pdh, uk_kaos_olahraga, uk_pdl, uk_kaos_pdl, 
                uk_sepatu, status_kepegawaian, status_data
            ) VALUES (
                ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?,
                ?, ?, ?, ?, ?, ?, ?, ?, 'pending'
            )
        ");
        
        $stmt->execute([
            $userId,
            $input['nrp'] ?? null,
            $input['nama'] ?? null,
            $input['pangkat'] ?? null,
            $input['korp'] ?? null,
            $input['sumber_masuk_tni'] ?? null,
            $input['tmt_masuk_tni'] ?? null,
            $input['jabatan_setneg'] ?? null,
            $input['jabatan_satuan'] ?? null,
            $input['matra'] ?? null, // Nilai matra harus dalam format 'TNI AD', 'TNI AU', 'TNI AL', atau 'POLRI'
            $input['tmt_kep_tni'] ?? null,
            $input['nomor_kep_tni'] ?? null,
            $input['tmt_kep_men'] ?? null,
            $input['nomor_kep_men'] ?? null,
            $input['tanggal_lahir'] ?? null,
            $input['tempat_lahir'] ?? null,
            $input['jenis_kelamin'] ?? null,
            $input['satker'] ?? null,
            $input['riil_tempat_dinas'] ?? null,
            $input['pendidikan_umum'] ?? null,
            $input['jurusan'] ?? null,
            $input['status_kawin'] ?? null,
            $input['agama'] ?? null,
            $input['alamat'] ?? null,
            $input['no_telp'] ?? null,
            $input['email'] ?? null,
            $input['uk_topi'] ?? null,
            $input['uk_kemeja_pdh'] ?? null,
            $input['uk_celana_pdh'] ?? null,
            $input['uk_kaos_olahraga'] ?? null,
            $input['uk_pdl'] ?? null,
            $input['uk_kaos_pdl'] ?? null,
            $input['uk_sepatu'] ?? null,
            $input['status_kepegawaian'] ?? 'Aktif'
        ]);
        
        $personnelId = $pdo->lastInsertId();
        
        // Log new record creation
        logActivity($pdo, $userId, 'CREATE', 'Data personnel baru dibuat (menunggu approval)', $personnelId);
        
    } else {
        // Update existing record - track changes in update_history
        $personnelId = $existingPersonnel['id'];
        
        // Get current data for comparison
        $stmt = $pdo->prepare("SELECT * FROM personnel WHERE id = ?");
        $stmt->execute([$personnelId]);
        $currentData = $stmt->fetch();
        
        // Fields that can be updated
        $updatableFields = [
            'nrp', 'nama', 'pangkat', 'korp', 'sumber_masuk_tni', 'tmt_masuk_tni',
            'jabatan_setneg', 'jabatan_satuan', 'matra', 'tmt_kep_tni', 'nomor_kep_tni',
            'tmt_kep_men', 'nomor_kep_men', 'tanggal_lahir', 'tempat_lahir', 'jenis_kelamin', 'satker',
            'riil_tempat_dinas', 'pendidikan_umum', 'jurusan', 'status_kawin',
            'agama', 'alamat', 'no_telp', 'email',
            'uk_topi', 'uk_kemeja_pdh', 'uk_celana_pdh', 'uk_kaos_olahraga', 
            'uk_pdl', 'uk_kaos_pdl', 'uk_sepatu', 'status_kepegawaian'
        ];
        
        $changedFields = [];
        
        foreach ($updatableFields as $field) {
            $newValue = $input[$field] ?? null;
            $oldValue = $currentData[$field];
            
            if ($newValue != $oldValue) {
                $changedFields[] = [
                    'field' => $field,
                    'old' => $oldValue,
                    'new' => $newValue
                ];
                
                // Save to update_history
                $stmt = $pdo->prepare("
                    INSERT INTO update_history (personnel_id, field_name, old_value, new_value, updated_by) 
                    VALUES (?, ?, ?, ?, ?)
                ");
                $stmt->execute([$personnelId, $field, $oldValue, $newValue, $userId]);
            }
        }
        
        if (!empty($changedFields)) {
            logActivity($pdo, $userId, 'UPDATE', 
                count($changedFields) . ' field(s) diubah (menunggu approval)', $personnelId);
        }
    }

    // Commit transaction
    $pdo->commit();

    // Return success response
    sendResponse(true, [
        'personnel_id' => $personnelId,
        'is_new_record' => $isNewRecord,
        'changes_count' => $isNewRecord ? 0 : (isset($changedFields) ? count($changedFields) : 0)
    ], $isNewRecord ? 'Data baru berhasil dibuat dan menunggu approval admin' : 
        'Perubahan data berhasil disimpan dan menunggu approval admin');

} catch (Exception $e) {
    // Rollback transaction
    $pdo->rollback();
    
    error_log("Update profile error: " . $e->getMessage());
    sendResponse(false, null, 'Failed to update profile data', 500);
}
?>