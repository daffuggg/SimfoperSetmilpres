<?php
// File: api/admin/get-documents.php
// API untuk mendapatkan daftar dokumen dengan filtering dan searching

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
    
    // Get query parameters
    $page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
    $limit = isset($_GET['limit']) ? (int)$_GET['limit'] : 20;
    $search = isset($_GET['search']) ? trim($_GET['search']) : '';
    $type = isset($_GET['type']) ? trim($_GET['type']) : '';
    $personnel_id = isset($_GET['personnel_id']) ? (int)$_GET['personnel_id'] : 0;
    $sort_by = isset($_GET['sort_by']) ? $_GET['sort_by'] : 'uploaded_at';
    $sort_order = isset($_GET['sort_order']) ? $_GET['sort_order'] : 'DESC';
    
    $offset = ($page - 1) * $limit;
    
    // Build WHERE clause
    $whereConditions = [];
    $whereParams = [];
    
    if (!empty($search)) {
        $whereConditions[] = "(p.nama LIKE ? OR p.nrp LIKE ? OR pd.file_name LIKE ?)";
        $whereParams[] = "%$search%";
        $whereParams[] = "%$search%";
        $whereParams[] = "%$search%";
    }
    
    if (!empty($type)) {
        $whereConditions[] = "pd.document_type = ?";
        $whereParams[] = $type;
    }
    
    if ($personnel_id > 0) {
        $whereConditions[] = "pd.personnel_id = ?";
        $whereParams[] = $personnel_id;
    }
    
    $whereClause = !empty($whereConditions) ? 'WHERE ' . implode(' AND ', $whereConditions) : '';
    
    // Valid sort columns
    $validSortColumns = ['uploaded_at', 'file_name', 'file_size', 'document_type', 'personnel_name'];
    if (!in_array($sort_by, $validSortColumns)) {
        $sort_by = 'uploaded_at';
    }
    
    if (!in_array(strtoupper($sort_order), ['ASC', 'DESC'])) {
        $sort_order = 'DESC';
    }
    
    // Get total count
    $countQuery = "
        SELECT COUNT(*) as total
        FROM personnel_documents pd
        LEFT JOIN personnel p ON pd.personnel_id = p.id
        $whereClause
    ";
    
    $stmt = $pdo->prepare($countQuery);
    $stmt->execute($whereParams);
    $totalRecords = $stmt->fetch()['total'];
    
    // Get documents
    $documentsQuery = "
        SELECT 
            pd.*,
            p.nama as personnel_name,
            p.nrp as personnel_nrp,
            p.pangkat as personnel_rank,
            p.matra as personnel_branch
        FROM personnel_documents pd
        LEFT JOIN personnel p ON pd.personnel_id = p.id
        $whereClause
        ORDER BY $sort_by $sort_order
        LIMIT $limit OFFSET $offset
    ";
    
    $stmt = $pdo->prepare($documentsQuery);
    $stmt->execute($whereParams);
    $documents = $stmt->fetchAll();
    
    // Format documents
    $formattedDocuments = array_map(function($doc) {
        return [
            'id' => $doc['id'],
            'personnel_id' => $doc['personnel_id'],
            'personnel_name' => $doc['personnel_name'],
            'personnel_nrp' => $doc['personnel_nrp'],
            'personnel_rank' => $doc['personnel_rank'],
            'personnel_branch' => $doc['personnel_branch'],
            'document_type' => $doc['document_type'],
            'document_type_label' => getDocumentTypeLabel($doc['document_type']),
            'file_name' => $doc['file_name'],
            'file_path' => $doc['file_path'],
            'file_size' => formatFileSize($doc['file_size']),
            'file_size_bytes' => $doc['file_size'],
            'uploaded_at' => $doc['uploaded_at'],
            'uploaded_at_formatted' => date('d M Y H:i', strtotime($doc['uploaded_at'])),
            'time_ago' => timeAgo($doc['uploaded_at']),
            'can_download' => file_exists('../../' . $doc['file_path']),
            'file_extension' => pathinfo($doc['file_name'], PATHINFO_EXTENSION)
        ];
    }, $documents);
    
    // Calculate pagination
    $totalPages = ceil($totalRecords / $limit);
    
    sendResponse(true, [
        'documents' => $formattedDocuments,
        'pagination' => [
            'current_page' => $page,
            'total_pages' => $totalPages,
            'total_records' => $totalRecords,
            'per_page' => $limit,
            'has_next' => $page < $totalPages,
            'has_prev' => $page > 1
        ],
        'filters' => [
            'search' => $search,
            'type' => $type,
            'personnel_id' => $personnel_id,
            'sort_by' => $sort_by,
            'sort_order' => $sort_order
        ]
    ]);

} catch (Exception $e) {
    error_log("Get documents error: " . $e->getMessage());
    sendResponse(false, null, 'Failed to load documents', 500);
}

// Helper functions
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

function timeAgo($datetime) {
    $time = time() - strtotime($datetime);
    
    if ($time < 60) return 'Baru saja';
    if ($time < 3600) return floor($time/60) . ' menit lalu';
    if ($time < 86400) return floor($time/3600) . ' jam lalu';
    if ($time < 2592000) return floor($time/86400) . ' hari lalu';
    if ($time < 31536000) return floor($time/2592000) . ' bulan lalu';
    
    return floor($time/31536000) . ' tahun lalu';
}

function getDocumentTypeLabel($type) {
    $labels = [
        'KTP' => 'Kartu Tanda Penduduk',
        'KK' => 'Kartu Keluarga',
        'AKTE_KELAHIRAN' => 'Akte Kelahiran',
        'RH' => 'Riwayat Hidup',
        'FOTO' => 'Foto Resmi',
        'SKEP_PANGKAT' => 'SK Pangkat',
        'SKEP_JABATAN' => 'SK Jabatan',
        'IJAZAH_MILITER' => 'Ijazah Pendidikan Militer',
        'IJAZAH_UMUM' => 'Ijazah Pendidikan Umum',
        'SERTIFIKAT_KURSUS' => 'Sertifikat Kursus',
        'SERTIFIKAT_KEAHLIAN' => 'Sertifikat Keahlian',
        'BUKU_NIKAH' => 'Buku Nikah'
    ];
    
    return $labels[$type] ?? $type;
}
?>
