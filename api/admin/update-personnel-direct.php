<?php
// File: api/admin/update-personnel-direct.php
// API untuk admin melakukan direct edit personnel (bypass approval)

session_start();
require_once '../../config/database.php';
require_once '../../config/functions.php';
require_once '../../includes/auth.php';

header('Content-Type: application/json');

// Check admin access
if (!isLoggedIn() || !isAdmin()) {
    sendResponse(false, null, 'Unauthorized access', 403);
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    sendResponse(false, null, 'Method not allowed', 405);
}

// Get JSON input
$input = json_decode(file_get_contents('php://input'), true);

if (!isset($input['personnel_id']) || !is_numeric($input['personnel_id'])) {
    sendResponse(false, null, 'Personnel ID is required');
}

if (!isset($input['updates']) || !is_array($input['updates'])) {
    sendResponse(false, null, 'Updates data is required');
}

try {
    $pdo = getConnection();
    $personnel_id = (int)$input['personnel_id'];
    $updates = $input['updates'];
    $admin_notes = $input['admin_notes'] ?? 'Direct admin edit';
    $admin_id = $_SESSION['user_id'];
    
    // Start transaction
    $pdo->beginTransaction();
    
    // Verify personnel exists
    $stmt = $pdo->prepare("SELECT id, nama, nrp FROM personnel WHERE id = ?");
    $stmt->execute([$personnel_id]);
    $personnel = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$personnel) {
        $pdo->rollBack();
        sendResponse(false, null, 'Personnel not found');
    }
    
    // Define allowed fields for direct edit
    $allowedFields = [
        'nama', 'nrp', 'pangkat', 'matra', 'satuan', 'jabatan',
        'tempat_lahir', 'tanggal_lahir', 'jenis_kelamin', 'agama',
        'status_keluarga', 'alamat', 'telepon', 'email',
        'nama_pasangan', 'jumlah_anak', 'pendidikan_terakhir',
        'tanggal_masuk_dinas', 'status_kepegawaian', 'golongan_darah',
        'hobi', 'keahlian_khusus', 'penghargaan', 'status_data'
    ];
    
    $validUpdates = [];
    $updateQueries = [];
    $updateParams = [];
    
    // Validate and prepare updates
    foreach ($updates as $field => $newValue) {
        if (!in_array($field, $allowedFields)) {
            continue; // Skip invalid fields
        }
        
        // Get current value
        $stmt = $pdo->prepare("SELECT $field FROM personnel WHERE id = ?");
        $stmt->execute([$personnel_id]);
        $currentData = $stmt->fetch(PDO::FETCH_ASSOC);
        $oldValue = $currentData[$field];
        
        // Only update if value changed
        if ($oldValue !== $newValue) {
            $validUpdates[$field] = [
                'old_value' => $oldValue,
                'new_value' => $newValue
            ];
            
            $updateQueries[] = "$field = ?";
            $updateParams[] = $newValue;
        }
    }
    
    if (empty($validUpdates)) {
        $pdo->rollBack();
        sendResponse(false, null, 'No valid updates provided');
    }
    
    // Update personnel table directly
    $updateParams[] = $personnel_id;
    $updateSql = "UPDATE personnel SET " . implode(', ', $updateQueries) . ", updated_at = NOW() WHERE id = ?";
    
    $stmt = $pdo->prepare($updateSql);
    $stmt->execute($updateParams);
    
    // Log each change in update_history as approved
    foreach ($validUpdates as $field => $change) {
        $stmt = $pdo->prepare("
            INSERT INTO update_history 
            (personnel_id, field_name, old_value, new_value, status, admin_comment, processed_by, processed_at, created_at) 
            VALUES (?, ?, ?, ?, 'approved', ?, ?, NOW(), NOW())
        ");
        $stmt->execute([
            $personnel_id,
            $field,
            $change['old_value'],
            $change['new_value'],
            $admin_notes,
            $admin_id
        ]);
    }
    
    // Log activity
    $changesList = array_keys($validUpdates);
    $changesText = implode(', ', $changesList);
    
    $stmt = $pdo->prepare("
        INSERT INTO activity_log (user_id, action, details, created_at) 
        VALUES (?, 'direct_edit_personnel', ?, NOW())
    ");
    $stmt->execute([
        $admin_id,
        "Direct edit personnel {$personnel['nama']} (NRP: {$personnel['nrp']}) - Fields: $changesText"
    ]);
    
    $pdo->commit();
    
    sendResponse(true, [
        'personnel_id' => $personnel_id,
        'updated_fields' => array_keys($validUpdates),
        'total_changes' => count($validUpdates)
    ], 'Personnel updated successfully via direct admin edit');
    
} catch (Exception $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log("Direct Personnel Update API error: " . $e->getMessage());
    sendResponse(false, null, 'Error updating personnel data');
}
?>
