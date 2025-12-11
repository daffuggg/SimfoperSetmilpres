<?php
// api/admin/get-personnel-detail.php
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
    
    // Get personnel detail with user info
    $stmt = $pdo->prepare("
        SELECT 
            p.*,
            u.username,
            u.full_name as user_full_name,
            approved_admin.username as approved_by_username,
            approved_admin.full_name as approved_by_name,
            CASE WHEN p.tmt_masuk_tni = '0000-00-00' OR p.tmt_masuk_tni IS NULL THEN NULL 
                ELSE DATE_FORMAT(p.tmt_masuk_tni, '%d-%m-%Y') END as tmt_masuk_tni_formatted,
            CASE WHEN p.tmt_kep_tni = '0000-00-00' OR p.tmt_kep_tni IS NULL THEN NULL 
                ELSE DATE_FORMAT(p.tmt_kep_tni, '%d-%m-%Y') END as tmt_kep_tni_formatted,
            CASE WHEN p.tmt_kep_men = '0000-00-00' OR p.tmt_kep_men IS NULL THEN NULL 
                ELSE DATE_FORMAT(p.tmt_kep_men, '%d-%m-%Y') END as tmt_kep_men_formatted,
            CASE WHEN p.tanggal_lahir = '0000-00-00' OR p.tanggal_lahir IS NULL THEN NULL 
                ELSE DATE_FORMAT(p.tanggal_lahir, '%d-%m-%Y') END as tanggal_lahir_formatted
        FROM personnel p
        LEFT JOIN users u ON p.user_id = u.id
        LEFT JOIN users approved_admin ON p.approved_by = approved_admin.id
        WHERE p.id = ?
    ");
    
    $stmt->execute([$personnel_id]);
    $personnel = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$personnel) {
        echo json_encode(['success' => false, 'message' => 'Personnel not found']);
        exit();
    }
    
    // Get personnel documents
    $stmt = $pdo->prepare("
        SELECT 
            id,
            document_type,
            file_name,
            file_path,
            file_size,
            DATE_FORMAT(uploaded_at, '%d-%m-%Y %H:%i') as uploaded_at_formatted,
            uploaded_at
        FROM personnel_documents 
        WHERE personnel_id = ? 
        ORDER BY uploaded_at DESC
    ");
    $stmt->execute([$personnel_id]);
    $documents = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Get update history
    $stmt = $pdo->prepare("
        SELECT 
            uh.*,
            u.full_name as updated_by_name,
            ua.full_name as processed_by_name,
            DATE_FORMAT(uh.created_at, '%d-%m-%Y %H:%i') as created_at_formatted,
            DATE_FORMAT(uh.processed_at, '%d-%m-%Y %H:%i') as processed_at_formatted
        FROM update_history uh
        LEFT JOIN users u ON uh.updated_by = u.id
        LEFT JOIN users ua ON uh.processed_by = ua.id
        WHERE uh.personnel_id = ?
        ORDER BY uh.created_at DESC
        LIMIT 10
    ");
    $stmt->execute([$personnel_id]);
    $update_history = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Format dates for better display
    if ($personnel['tanggal_lahir']) {
        $personnel['tanggal_lahir_formatted'] = date('d-m-Y', strtotime($personnel['tanggal_lahir']));
        $personnel['tanggal_lahir_original'] = $personnel['tanggal_lahir'];
    } else {
        $personnel['tanggal_lahir_formatted'] = '-';
        $personnel['tanggal_lahir_original'] = null;
    }
    
    if ($personnel['tmt_masuk_tni']) {
        $personnel['tmt_masuk_tni_formatted'] = date('d-m-Y', strtotime($personnel['tmt_masuk_tni']));
        $personnel['tmt_masuk_tni_original'] = $personnel['tmt_masuk_tni'];
    } else {
        $personnel['tmt_masuk_tni_formatted'] = '-';
        $personnel['tmt_masuk_tni_original'] = null;
    }
    
    if ($personnel['tmt_kep_tni']) {
        $personnel['tmt_kep_tni_formatted'] = date('d-m-Y', strtotime($personnel['tmt_kep_tni']));
        $personnel['tmt_kep_tni_original'] = $personnel['tmt_kep_tni'];
    } else {
        $personnel['tmt_kep_tni_formatted'] = '-';
        $personnel['tmt_kep_tni_original'] = null;
    }
    
    if ($personnel['tmt_kep_men']) {
        $personnel['tmt_kep_men_formatted'] = date('d-m-Y', strtotime($personnel['tmt_kep_men']));
        $personnel['tmt_kep_men_original'] = $personnel['tmt_kep_men'];
    } else {
        $personnel['tmt_kep_men_formatted'] = '-';
        $personnel['tmt_kep_men_original'] = null;
    }
    
    if ($personnel['created_at']) {
        $personnel['created_at_formatted'] = date('d-m-Y H:i', strtotime($personnel['created_at']));
    }
    
    if ($personnel['updated_at']) {
        $personnel['updated_at_formatted'] = date('d-m-Y H:i', strtotime($personnel['updated_at']));
    }
    
    if ($personnel['approved_at']) {
        $personnel['approved_at_formatted'] = date('d-m-Y H:i', strtotime($personnel['approved_at']));
    }
    
    // Handle null values and set proper defaults
    $personnel['korp'] = $personnel['korp'] ?: '-';
    $personnel['sumber_masuk_tni'] = $personnel['sumber_masuk_tni'] ?: '-';
    $personnel['jabatan_setneg'] = $personnel['jabatan_setneg'] ?: '-';
    $personnel['jabatan_satuan'] = $personnel['jabatan_satuan'] ?: '-';
    $personnel['nomor_kep_tni'] = $personnel['nomor_kep_tni'] ?: '-';
    $personnel['nomor_kep_men'] = $personnel['nomor_kep_men'] ?: '-';
    $personnel['satker'] = $personnel['satker'] ?: '-';
    $personnel['riil_tempat_dinas'] = $personnel['riil_tempat_dinas'] ?: '-';
    $personnel['jurusan'] = $personnel['jurusan'] ?: '-';
    $personnel['admin_comment'] = $personnel['admin_comment'] ?: '-';
    
    // Add document count
    $personnel['document_count'] = count($documents);
    
    echo json_encode([
        'success' => true,
        'data' => [
            'personnel' => $personnel,
            'documents' => $documents,
            'update_history' => $update_history
        ]
    ]);
    
} catch (Exception $e) {
    error_log("Error in get-personnel-detail.php: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Internal server error: ' . $e->getMessage()]);
}
?>
