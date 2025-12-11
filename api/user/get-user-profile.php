<?php
// File: api/user/get-user-profile.php
// API untuk mendapatkan data profil user lengkap

session_start();
require_once '../../config/database.php';
require_once '../../config/functions.php';
require_once '../../includes/auth.php';

header('Content-Type: application/json');

// Check user session
if (!isLoggedIn()) {
    sendResponse(false, null, 'Unauthorized', 401);
    exit;
}

$userId = $_SESSION['user_id'];

try {
    // Get PDO connection
    $pdo = getConnection();
    
    // Get complete user profile data (only approved data)
    $stmt = $pdo->prepare("
        SELECT 
            p.*,
            u.username,
            u.full_name as user_full_name,
            u.role,
            ua.full_name as approved_by_name
        FROM personnel p
        LEFT JOIN users u ON p.user_id = u.id
        LEFT JOIN users ua ON p.approved_by = ua.id
        WHERE p.user_id = ? AND p.status_data = 'approved'
        ORDER BY p.approved_at DESC
        LIMIT 1
    ");
    $stmt->execute([$userId]);
    $personnel = $stmt->fetch();

    if (!$personnel) {
        // User belum punya data personnel, return empty structure
        sendResponse(true, [
            'profile' => null,
            'has_data' => false,
            'pending_changes' => [],
            'documents' => [],
            'calculated_fields' => []
        ], 'No personnel data found');
    }

    // Calculate auto fields
    $calculatedFields = [
        'umur' => $personnel['tanggal_lahir'] ? 
            (new DateTime())->diff(new DateTime($personnel['tanggal_lahir']))->y : null,
        'lama_jabat_tni' => calculateDuration($personnel['tmt_kep_tni']),
        'lama_jabat_setneg' => calculateDuration($personnel['tmt_kep_men']),
        'masa_kerja' => calculateDuration($personnel['tmt_masuk_tni'])
    ];

    // Get pending changes
    $stmt = $pdo->prepare("
        SELECT 
            field_name,
            old_value,
            new_value,
            created_at,
            admin_comment
        FROM update_history 
        WHERE personnel_id = ? AND status = 'pending'
        ORDER BY created_at DESC
    ");
    $stmt->execute([$personnel['id']]);
    $pendingChanges = $stmt->fetchAll();

    // Get uploaded documents
    $stmt = $pdo->prepare("
        SELECT 
            document_type,
            file_name,
            file_size,
            uploaded_at
        FROM personnel_documents 
        WHERE personnel_id = ?
        ORDER BY document_type, uploaded_at DESC
    ");
    $stmt->execute([$personnel['id']]);
    $documents = $stmt->fetchAll();

    // Group documents by type (keep latest per type)
    $groupedDocs = [];
    foreach ($documents as $doc) {
        if (!isset($groupedDocs[$doc['document_type']])) {
            $groupedDocs[$doc['document_type']] = $doc;
        }
    }

    // Format status kawin options
    $statusKawinOptions = [
        'K-0' => 'Kawin 0 anak',
        'K-1' => 'Kawin 1 anak', 
        'K-2' => 'Kawin 2 anak',
        'K-3' => 'Kawin 3 anak',
        'TK' => 'Tidak Kawin',
        'JANDA/DUDA-0' => 'Janda/Duda 0 anak',
        'JANDA/DUDA-1' => 'Janda/Duda 1 anak',
        'JANDA/DUDA-2' => 'Janda/Duda 2 anak',
        'JANDA/DUDA-3' => 'Janda/Duda 3 anak'
    ];

    // Document types yang harus diupload
    $requiredDocs = [
        'KTP' => 'Kartu Tanda Penduduk',
        'KK' => 'Kartu Keluarga',
        'AKTE_KELAHIRAN' => 'Akte Kelahiran',
        'RH' => 'Riwayat Hidup',
        'FOTO' => 'Foto Resmi',
        'SKEP_PANGKAT' => 'SK Pangkat',
        'SKEP_JABATAN' => 'SK Jabatan',
        'IJAZAH_MILITER' => 'Ijazah Pendidikan Militer',
        'IJAZAH_UMUM' => 'Ijazah Pendidikan Umum Tertinggi',
        'BUKU_NIKAH' => 'Buku Nikah (Optional)'
    ];

    // Check document completeness
    $docStatus = [];
    foreach ($requiredDocs as $type => $name) {
        $docStatus[$type] = [
            'name' => $name,
            'required' => $type !== 'BUKU_NIKAH',
            'uploaded' => isset($groupedDocs[$type]),
            'file_info' => $groupedDocs[$type] ?? null
        ];
    }

    sendResponse(true, [
        'profile' => $personnel,
        'has_data' => true,
        'calculated_fields' => $calculatedFields,
        'pending_changes' => $pendingChanges,
        'documents' => $docStatus,
        'status_kawin_options' => $statusKawinOptions,
        'form_options' => [
            'matra' => ['TNI AD', 'TNI AU', 'TNI AL', 'POLRI'],
            'jenis_kelamin' => ['Laki-laki', 'Perempuan'],
            'status_kepegawaian' => ['Aktif', 'Nonaktif'],
            'pendidikan_umum' => [
                'SD', 'SMP', 'SMA/SMK', 'D1', 'D2', 'D3', 'S1', 'S2', 'S3'
            ],
            'agama' => [
                'Islam', 'Kristen', 'Katolik', 'Hindu', 'Buddha', 'Konghucu', 'Lainnya'
            ]
        ]
    ]);

} catch (Exception $e) {
    error_log("Get user profile error: " . $e->getMessage());
    sendResponse(false, null, 'Failed to load profile data', 500);
}
?>