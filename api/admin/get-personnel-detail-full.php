<?php
// File: api/admin/get-personnel-detail-full.php
// API untuk mendapatkan detail lengkap personnel dengan dokumen dan history

session_start();
require_once '../../config/database.php';
require_once '../../config/functions.php';
require_once '../../includes/auth.php';

header('Content-Type: application/json');

// Check admin access
if (!isLoggedIn() || !isAdmin()) {
    sendResponse(false, null, 'Unauthorized access', 403);
}

if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    sendResponse(false, null, 'Personnel ID is required');
}

try {
    $pdo = getConnection();
    $personnel_id = (int)$_GET['id'];
    
    // 1. Get basic personnel data with calculated fields
    $stmt = $pdo->prepare("
        SELECT 
            p.*,
            u.full_name as user_full_name,
            u.username,
            u.email,
            ua.full_name as approved_by_name,
            TIMESTAMPDIFF(YEAR, p.tanggal_lahir, CURDATE()) as usia,
            TIMESTAMPDIFF(YEAR, p.tanggal_masuk_dinas, CURDATE()) as masa_dinas,
            DATE_FORMAT(p.tanggal_lahir, '%d %M %Y') as tanggal_lahir_formatted,
            DATE_FORMAT(p.tanggal_masuk_dinas, '%d %M %Y') as tanggal_masuk_dinas_formatted,
            DATE_FORMAT(p.created_at, '%d %M %Y %H:%i') as created_at_formatted,
            DATE_FORMAT(p.updated_at, '%d %M %Y %H:%i') as updated_at_formatted
        FROM personnel p
        LEFT JOIN users u ON p.user_id = u.id
        LEFT JOIN users ua ON p.approved_by = ua.id
        WHERE p.id = ?
    ");
    $stmt->execute([$personnel_id]);
    $personnel = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$personnel) {
        sendResponse(false, null, 'Personnel not found');
    }
    
    // 2. Get documents
    $stmt = $pdo->prepare("
        SELECT 
            id,
            document_type,
            file_name,
            file_path,
            file_size,
            uploaded_at,
            DATE_FORMAT(uploaded_at, '%d %M %Y %H:%i') as uploaded_at_formatted,
            CASE 
                WHEN document_type = 'KTP' THEN 'Kartu Tanda Penduduk'
                WHEN document_type = 'KK' THEN 'Kartu Keluarga'
                WHEN document_type = 'AKTE_KELAHIRAN' THEN 'Akte Kelahiran'
                WHEN document_type = 'FOTO' THEN 'Foto Profil'
                WHEN document_type = 'IJAZAH_UMUM' THEN 'Ijazah Umum'
                WHEN document_type = 'IJAZAH_MILITER' THEN 'Ijazah Militer'
                WHEN document_type = 'SERTIFIKAT_KURSUS' THEN 'Sertifikat Kursus'
                WHEN document_type = 'SERTIFIKAT_KEAHLIAN' THEN 'Sertifikat Keahlian'
                WHEN document_type = 'SKEP_PANGKAT' THEN 'SK Kenaikan Pangkat'
                WHEN document_type = 'SKEP_JABATAN' THEN 'SK Jabatan'
                WHEN document_type = 'BUKU_NIKAH' THEN 'Buku Nikah'
                WHEN document_type = 'RH' THEN 'Riwayat Hidup'
                ELSE document_type
            END as document_type_label
        FROM personnel_documents
        WHERE personnel_id = ?
        ORDER BY uploaded_at DESC
    ");
    $stmt->execute([$personnel_id]);
    $documents = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Format file sizes
    foreach ($documents as &$doc) {
        $doc['file_size_formatted'] = formatFileSize($doc['file_size']);
        $doc['file_extension'] = strtolower(pathinfo($doc['file_name'], PATHINFO_EXTENSION));
    }
    
    // 3. Get update history/timeline
    $stmt = $pdo->prepare("
        SELECT 
            id,
            field_name,
            old_value,
            new_value,
            status,
            admin_comment,
            created_at,
            processed_at,
            processed_by,
            DATE_FORMAT(created_at, '%d %M %Y %H:%i') as created_at_formatted,
            DATE_FORMAT(processed_at, '%d %M %Y %H:%i') as processed_at_formatted,
            ua.full_name as processed_by_name,
            CASE 
                WHEN status = 'pending' THEN 'Menunggu Persetujuan'
                WHEN status = 'approved' THEN 'Disetujui'
                WHEN status = 'rejected' THEN 'Ditolak'
                ELSE status
            END as status_label
        FROM update_history uh
        LEFT JOIN users ua ON uh.processed_by = ua.id
        WHERE uh.personnel_id = ?
        ORDER BY uh.created_at DESC
        LIMIT 20
    ");
    $stmt->execute([$personnel_id]);
    $update_history = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // 4. Get family members if any
    $family_members = [];
    if (!empty($personnel['nama_pasangan'])) {
        $family_members[] = [
            'relationship' => 'Pasangan',
            'name' => $personnel['nama_pasangan'],
            'info' => 'Status: ' . ($personnel['status_keluarga'] ?? 'Tidak diketahui')
        ];
    }
    
    // Format children data if exists
    if (!empty($personnel['jumlah_anak']) && $personnel['jumlah_anak'] > 0) {
        $family_members[] = [
            'relationship' => 'Anak',
            'name' => $personnel['jumlah_anak'] . ' orang anak',
            'info' => 'Jumlah anak yang tercatat'
        ];
    }
    
    // 5. Calculate career progression
    $career_info = [
        'current_rank' => $personnel['pangkat'],
        'service_years' => $personnel['masa_dinas'],
        'branch' => $personnel['matra'],
        'unit' => $personnel['satuan'] ?? 'Tidak diketahui',
        'position' => $personnel['jabatan'] ?? 'Tidak diketahui'
    ];
    
    // 6. Create response
    $response = [
        'personnel' => $personnel,
        'documents' => $documents,
        'update_history' => $update_history,
        'family_members' => $family_members,
        'career_info' => $career_info,
        'statistics' => [
            'total_documents' => count($documents),
            'pending_updates' => count(array_filter($update_history, function($h) { return $h['status'] === 'pending'; })),
            'total_updates' => count($update_history),
            'account_age_days' => round((time() - strtotime($personnel['created_at'])) / 86400)
        ]
    ];
    
    sendResponse(true, $response, 'Personnel detail retrieved successfully');
    
} catch (Exception $e) {
    error_log("Personnel Detail API error: " . $e->getMessage());
    sendResponse(false, null, 'Error fetching personnel detail');
}

// Helper function to format file size
function formatFileSize($bytes) {
    if ($bytes >= 1073741824) {
        return number_format($bytes / 1073741824, 2) . ' GB';
    } elseif ($bytes >= 1048576) {
        return number_format($bytes / 1048576, 2) . ' MB';
    } elseif ($bytes >= 1024) {
        return number_format($bytes / 1024, 2) . ' KB';
    } else {
        return $bytes . ' bytes';
    }
}
?>
