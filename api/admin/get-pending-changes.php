<?php
// api/admin/get-pending-changes.php
session_start();
header('Content-Type: application/json');
require_once '../../config/database.php';
require_once '../../includes/auth.php';

// Check if user is admin
if (!isLoggedIn() || $_SESSION['role'] !== 'admin') {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Access denied. Please login as admin.']);
    exit();
}

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit();
}

try {
    $personnel_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
    
    if (!$personnel_id) {
        echo json_encode(['success' => false, 'message' => 'Personnel ID is required']);
        exit();
    }
    
    // Get database connection
    $pdo = getConnection();
    
    // Get pending changes for this personnel
    $stmt = $pdo->prepare("
        SELECT 
            uh.id,
            uh.personnel_id,
            uh.field_name,
            uh.old_value,
            uh.new_value,
            CASE 
                WHEN uh.field_name LIKE '%tmt%' OR uh.field_name LIKE '%tanggal%' THEN 
                    DATE_FORMAT(STR_TO_DATE(uh.old_value, '%Y-%m-%d'), '%d-%m-%Y')
                ELSE uh.old_value 
            END AS old_value_formatted,
            CASE 
                WHEN uh.field_name LIKE '%tmt%' OR uh.field_name LIKE '%tanggal%' THEN 
                    DATE_FORMAT(STR_TO_DATE(uh.new_value, '%Y-%m-%d'), '%d-%m-%Y')
                ELSE uh.new_value 
            END AS new_value_formatted,
            uh.created_at,
            uh.updated_by,
            u.full_name as updated_by_name,
            DATE_FORMAT(uh.created_at, '%d-%m-%Y %H:%i') as created_at_formatted
        FROM update_history uh
        LEFT JOIN users u ON uh.updated_by = u.id
        WHERE uh.personnel_id = ? AND uh.status = 'pending'
        ORDER BY uh.created_at DESC
    ");
    
    $stmt->execute([$personnel_id]);
    $changes = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Create field name dictionary for better display
    $fieldDictionary = [
        'nama' => 'Nama',
        'nrp' => 'NRP',
        'pangkat' => 'Pangkat',
        'matra' => 'Matra',
        'jabatan_satuan' => 'Jabatan Satuan',
        'satker' => 'Satker',
        'tanggal_lahir' => 'Tanggal Lahir',
        'jenis_kelamin' => 'Jenis Kelamin',
        'agama' => 'Agama',
        'status_kawin' => 'Status Perkawinan',
        'alamat' => 'Alamat',
        'no_telp' => 'No. Telepon',
        'email' => 'Email',
        'korp' => 'Korp',
        'tmt_masuk_tni' => 'TMT Masuk TNI',
        'sumber_masuk_tni' => 'Sumber Masuk TNI',
        'pendidikan_umum' => 'Pendidikan Umum',
        'pendidikan_militer' => 'Pendidikan Militer',
        'jabatan_setneg' => 'Jabatan Setneg',
        'tmt_kep_tni' => 'TMT KEP TNI',
        'nomor_kep_tni' => 'Nomor KEP TNI',
        'tmt_kep_men' => 'TMT KEP MEN',
        'nomor_kep_men' => 'Nomor KEP MEN',
        'status_kepegawaian' => 'Status Kepegawaian'
    ];
    
    // Add display names to changes
    foreach ($changes as &$change) {
        $change['field_display_name'] = $fieldDictionary[$change['field_name']] ?? ucfirst(str_replace('_', ' ', $change['field_name']));
    }
    
    // Get personnel basic info
    $stmt = $pdo->prepare("
        SELECT id, nama, nrp, pangkat, matra, jabatan_satuan, status_data
        FROM personnel
        WHERE id = ?
    ");
    
    $stmt->execute([$personnel_id]);
    $personnel = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$personnel) {
        echo json_encode(['success' => false, 'message' => 'Personnel not found']);
        exit();
    }
    
    echo json_encode([
        'success' => true,
        'message' => 'Pending changes retrieved successfully',
        'data' => [
            'personnel' => $personnel,
            'changes' => $changes,
            'total_changes' => count($changes)
        ]
    ]);
    
} catch (Exception $e) {
    error_log("Error in get-pending-changes.php: " . $e->getMessage());
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Server error: ' . $e->getMessage()
    ]);
}
?>