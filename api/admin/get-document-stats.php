<?php
// File: api/admin/get-document-stats.php
// API untuk mendapatkan statistik dokumen real-time

session_start();
require_once '../../config/database.php';
require_once '../../config/functions.php';
require_once '../../includes/auth.php';

header('Content-Type: application/json');

// Check admin access
if (!isLoggedIn() || !isAdmin()) {
    sendResponse(false, null, 'Unauthorized access', 403);
}

try {
    $pdo = getConnection();
    
    // Get document statistics by type
    $stmt = $pdo->query("
        SELECT 
            document_type,
            COUNT(*) as count,
            SUM(file_size) as total_size,
            MAX(uploaded_at) as last_upload
        FROM personnel_documents 
        GROUP BY document_type
        ORDER BY count DESC
    ");
    $docStats = $stmt->fetchAll();
    
    // Get total statistics
    $stmt = $pdo->query("
        SELECT 
            COUNT(*) as total_documents,
            COUNT(DISTINCT personnel_id) as personnel_with_docs,
            SUM(file_size) as total_storage,
            MIN(uploaded_at) as first_upload,
            MAX(uploaded_at) as last_upload
        FROM personnel_documents
    ");
    $totalStats = $stmt->fetch();
    
    // Get recent uploads (last 10)
    $stmt = $pdo->query("
        SELECT 
            pd.*,
            p.nama as personnel_name,
            p.nrp as personnel_nrp
        FROM personnel_documents pd
        LEFT JOIN personnel p ON pd.personnel_id = p.id
        ORDER BY pd.uploaded_at DESC
        LIMIT 10
    ");
    $recentUploads = $stmt->fetchAll();
    
    // Document type mapping
    $docTypeMapping = [
        'KTP' => 'Identitas',
        'KK' => 'Identitas', 
        'AKTE_KELAHIRAN' => 'Identitas',
        'IJAZAH_MILITER' => 'Pendidikan',
        'IJAZAH_UMUM' => 'Pendidikan',
        'SERTIFIKAT_KURSUS' => 'Sertifikat',
        'SERTIFIKAT_KEAHLIAN' => 'Sertifikat',
        'SKEP_PANGKAT' => 'Kepangkatan',
        'SKEP_JABATAN' => 'Kepangkatan',
        'BUKU_NIKAH' => 'Keluarga',
        'RH' => 'Administrasi',
        'FOTO' => 'Identitas'
    ];
    
    // Group by category
    $categoryStats = [];
    foreach ($docStats as $stat) {
        $category = $docTypeMapping[$stat['document_type']] ?? 'Lainnya';
        
        if (!isset($categoryStats[$category])) {
            $categoryStats[$category] = [
                'category' => $category,
                'count' => 0,
                'total_size' => 0,
                'types' => []
            ];
        }
        
        $categoryStats[$category]['count'] += $stat['count'];
        $categoryStats[$category]['total_size'] += $stat['total_size'];
        $categoryStats[$category]['types'][] = [
            'type' => $stat['document_type'],
            'count' => $stat['count'],
            'size' => $stat['total_size'],
            'last_upload' => $stat['last_upload']
        ];
    }
    
    // Format file sizes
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
    
    // Format recent uploads
    $formattedRecentUploads = array_map(function($upload) {
        return [
            'id' => $upload['id'],
            'personnel_name' => $upload['personnel_name'],
            'personnel_nrp' => $upload['personnel_nrp'],
            'document_type' => $upload['document_type'],
            'file_name' => $upload['file_name'],
            'file_size' => formatFileSize($upload['file_size']),
            'uploaded_at' => $upload['uploaded_at'],
            'time_ago' => timeAgo($upload['uploaded_at'])
        ];
    }, $recentUploads);
    
    sendResponse(true, [
        'category_stats' => array_values($categoryStats),
        'total_stats' => [
            'total_documents' => $totalStats['total_documents'],
            'personnel_with_docs' => $totalStats['personnel_with_docs'],
            'total_storage' => formatFileSize($totalStats['total_storage']),
            'total_storage_bytes' => $totalStats['total_storage'],
            'first_upload' => $totalStats['first_upload'],
            'last_upload' => $totalStats['last_upload']
        ],
        'recent_uploads' => $formattedRecentUploads,
        'document_types' => $docStats
    ]);

} catch (Exception $e) {
    error_log("Get document stats error: " . $e->getMessage());
    sendResponse(false, null, 'Failed to load document statistics', 500);
}

// Helper function for time ago
function timeAgo($datetime) {
    $time = time() - strtotime($datetime);
    
    if ($time < 60) return 'Baru saja';
    if ($time < 3600) return floor($time/60) . ' menit lalu';
    if ($time < 86400) return floor($time/3600) . ' jam lalu';
    if ($time < 2592000) return floor($time/86400) . ' hari lalu';
    if ($time < 31536000) return floor($time/2592000) . ' bulan lalu';
    
    return floor($time/31536000) . ' tahun lalu';
}
?>
