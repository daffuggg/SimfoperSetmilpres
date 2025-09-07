<?php
// File: api/user/get-update-history.php
// API untuk mendapatkan riwayat perubahan data user

session_start();
require_once '../../config/database.php';
require_once '../../config/functions.php';
require_once '../../includes/auth.php';

header('Content-Type: application/json');

// Check user session
$userId = checkUserSession();

try {
    // Get PDO connection
    $pdo = getConnection();
    
    // Get personnel ID
    $stmt = $pdo->prepare("SELECT id FROM personnel WHERE user_id = ?");
    $stmt->execute([$userId]);
    $personnel = $stmt->fetch();
    
    if (!$personnel) {
        sendResponse(true, [
            'history' => [],
            'pending_count' => 0,
            'approved_count' => 0,
            'rejected_count' => 0
        ], 'No personnel data found');
    }
    
    $personnelId = $personnel['id'];

    // Get update history with admin info
    $stmt = $pdo->prepare("
        SELECT 
            uh.*,
            u.full_name as updated_by_name,
            ua.full_name as processed_by_name
        FROM update_history uh
        LEFT JOIN users u ON uh.updated_by = u.id
        LEFT JOIN users ua ON uh.processed_by = ua.id
        WHERE uh.personnel_id = ?
        ORDER BY uh.created_at DESC
        LIMIT 50
    ");
    $stmt->execute([$personnelId]);
    $history = $stmt->fetchAll();

    // Get status counts
    $stmt = $pdo->prepare("
        SELECT 
            status,
            COUNT(*) as count
        FROM update_history 
        WHERE personnel_id = ?
        GROUP BY status
    ");
    $stmt->execute([$personnelId]);
    $statusCounts = $stmt->fetchAll(PDO::FETCH_KEY_PAIR);

    // Format field names untuk display
    $fieldLabels = [
        'nrp' => 'NRP',
        'nama' => 'Nama',
        'pangkat' => 'Pangkat',
        'korp' => 'Korp',
        'sumber_masuk_tni' => 'Sumber Masuk TNI/POLRI',
        'tmt_masuk_tni' => 'TMT Masuk',
        'jabatan_setneg' => 'Jabatan Setneg',
        'jabatan_satuan' => 'Jabatan Satuan',
        'matra' => 'Matra',
        'tmt_kep_tni' => 'TMT KEP TNI/POLRI',
        'nomor_kep_tni' => 'Nomor KEP TNI/POLRI',
        'tmt_kep_men' => 'TMT KEP MEN',
        'nomor_kep_men' => 'Nomor KEPMEN',
        'tanggal_lahir' => 'Tanggal Lahir',
        'jenis_kelamin' => 'Jenis Kelamin',
        'satker' => 'Satker',
        'riil_tempat_dinas' => 'Riil Tempat Dinas',
        'pendidikan_umum' => 'Pendidikan Umum',
        'jurusan' => 'Jurusan',
        'status_kawin' => 'Status Kawin',
        'uk_topi' => 'Ukuran Topi',
        'uk_kemeja_pdh' => 'Ukuran Kemeja PDH',
        'uk_celana_pdh' => 'Ukuran Celana PDH',
        'uk_kaos_olahraga' => 'Ukuran Kaos Olahraga',
        'uk_pdl' => 'Ukuran PDL',
        'uk_kaos_pdl' => 'Ukuran Kaos PDL',
        'uk_sepatu' => 'Ukuran Sepatu',
        'status_kepegawaian' => 'Status Kepegawaian'
    ];

    // Format history data
    $formattedHistory = array_map(function($item) use ($fieldLabels) {
        return [
            'id' => $item['id'],
            'field_name' => $item['field_name'],
            'field_label' => $fieldLabels[$item['field_name']] ?? $item['field_name'],
            'old_value' => $item['old_value'],
            'new_value' => $item['new_value'],
            'status' => $item['status'],
            'admin_comment' => $item['admin_comment'],
            'created_at' => $item['created_at'],
            'processed_at' => $item['processed_at'],
            'updated_by_name' => $item['updated_by_name'],
            'processed_by_name' => $item['processed_by_name'],
            'time_ago' => formatTimeAgo($item['created_at'])
        ];
    }, $history);

    // Get recent activity for this user
    $stmt = $pdo->prepare("
        SELECT 
            action,
            description,
            created_at
        FROM activity_log 
        WHERE user_id = ? 
        ORDER BY created_at DESC 
        LIMIT 10
    ");
    $stmt->execute([$userId]);
    $recentActivity = $stmt->fetchAll();

    $formattedActivity = array_map(function($item) {
        return [
            'action' => $item['action'],
            'description' => $item['description'],
            'created_at' => $item['created_at'],
            'time_ago' => formatTimeAgo($item['created_at'])
        ];
    }, $recentActivity);

    sendResponse(true, [
        'history' => $formattedHistory,
        'recent_activity' => $formattedActivity,
        'status_counts' => [
            'pending' => $statusCounts['pending'] ?? 0,
            'approved' => $statusCounts['approved'] ?? 0,
            'rejected' => $statusCounts['rejected'] ?? 0,
            'total' => array_sum($statusCounts)
        ]
    ]);

} catch (Exception $e) {
    error_log("Get update history error: " . $e->getMessage());
    sendResponse(false, null, 'Failed to load update history', 500);
}

// Helper function to format time ago
function formatTimeAgo($dateString) {
    $now = new DateTime();
    $date = new DateTime($dateString);
    $interval = $now->diff($date);
    
    if ($interval->days > 0) {
        return $interval->days . ' hari yang lalu';
    } elseif ($interval->h > 0) {
        return $interval->h . ' jam yang lalu';  
    } elseif ($interval->i > 0) {
        return $interval->i . ' menit yang lalu';
    } else {
        return 'Baru saja';
    }
}
?>