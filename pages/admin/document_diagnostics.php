<?php
/**
 * Document Diagnostics Tool
 * Tests document integrity and validates file formats
 */
session_start();
ini_set('display_errors', 0);
error_reporting(E_ALL);
ini_set('log_errors', 1);

// Include required files
require_once '../config/database.php';
require_once '../includes/auth.php';

// Check if user is logged in and is admin
if (!isLoggedIn() || $_SESSION['role'] !== 'admin') {
    header('Location: ../auth/login.php?error=unauthorized');
    exit;
}

// Initialize results arrays
$results = [];
$issueCount = 0;
$checkedFiles = 0;

// If personnel ID is specified, run diagnostics for that personnel
if (isset($_GET['personnel_id']) && is_numeric($_GET['personnel_id'])) {
    $personnelId = intval($_GET['personnel_id']);
    runDiagnostics($personnelId);
}
elseif (isset($_POST['run_all'])) {
    // Run diagnostics for all personnel
    $db = new Database();
    $conn = $db->getConnection();
    $stmt = $conn->prepare("SELECT id FROM personnel");
    $stmt->execute();
    
    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        runDiagnostics($row['id']);
    }
}

/**
 * Run document diagnostics for a specific personnel
 */
function runDiagnostics($personnelId) {
    global $results, $issueCount, $checkedFiles;
    
    $db = new Database();
    $conn = $db->getConnection();
    
    // Get personnel information
    $stmt = $conn->prepare("
        SELECT id, nama_lengkap, nrp_nip 
        FROM personnel 
        WHERE id = ?
    ");
    $stmt->execute([$personnelId]);
    $personnel = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$personnel) {
        return;
    }
    
    // Get all documents for this personnel
    $stmt = $conn->prepare("
        SELECT * FROM personnel_documents 
        WHERE personnel_id = ?
    ");
    $stmt->execute([$personnelId]);
    $documents = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    $personnelResult = [
        'personnel' => $personnel,
        'issues' => []
    ];
    
    foreach ($documents as $doc) {
        $checkedFiles++;
        $filePath = '../' . $doc['file_path'];
        
        // Check if file exists
        if (!file_exists($filePath)) {
            $issueCount++;
            $personnelResult['issues'][] = [
                'document_id' => $doc['id'],
                'document_type' => $doc['document_type'],
                'issue' => 'File not found',
                'severity' => 'high'
            ];
            continue;
        }
        
        // Get file extension
        $fileExtension = pathinfo($filePath, PATHINFO_EXTENSION);
        $declaredType = $doc['mime_type'];
        
        // Check file size
        $fileSize = filesize($filePath);
        if ($fileSize === 0) {
            $issueCount++;
            $personnelResult['issues'][] = [
                'document_id' => $doc['id'],
                'document_type' => $doc['document_type'],
                'issue' => 'Empty file (0 bytes)',
                'severity' => 'high'
            ];
        }
        
        // Check mime type consistency
        $actualMimeType = mime_content_type($filePath);
        if ($actualMimeType !== $declaredType) {
            $issueCount++;
            $personnelResult['issues'][] = [
                'document_id' => $doc['id'],
                'document_type' => $doc['document_type'],
                'issue' => "MIME type mismatch (declared: {$declaredType}, actual: {$actualMimeType})",
                'severity' => 'medium'
            ];
        }
        
        // Check if image files are valid (for images)
        if (strpos($actualMimeType, 'image/') === 0) {
            $imageInfo = getimagesize($filePath);
            if ($imageInfo === false) {
                $issueCount++;
                $personnelResult['issues'][] = [
                    'document_id' => $doc['id'],
                    'document_type' => $doc['document_type'],
                    'issue' => 'Invalid image file',
                    'severity' => 'high'
                ];
            }
            else if ($imageInfo[0] < 100 || $imageInfo[1] < 100) {
                $issueCount++;
                $personnelResult['issues'][] = [
                    'document_id' => $doc['id'],
                    'document_type' => $doc['document_type'],
                    'issue' => "Image resolution too low ({$imageInfo[0]}x{$imageInfo[1]})",
                    'severity' => 'low'
                ];
            }
        }
        
        // Check PDF validity
        if ($actualMimeType === 'application/pdf') {
            $pdfContent = file_get_contents($filePath);
            // Basic check for PDF header
            if (substr($pdfContent, 0, 4) !== '%PDF') {
                $issueCount++;
                $personnelResult['issues'][] = [
                    'document_id' => $doc['id'],
                    'document_type' => $doc['document_type'],
                    'issue' => 'Invalid PDF file',
                    'severity' => 'high'
                ];
            }
        }
    }
    
    if (!empty($personnelResult['issues'])) {
        $results[] = $personnelResult;
    }
}

// Log the test execution
function logTest() {
    global $results, $issueCount, $checkedFiles;
    
    $db = new Database();
    $conn = $db->getConnection();
    
    $stmt = $conn->prepare("
        INSERT INTO system_logs (
            user_id, action, description, ip_address, status
        ) VALUES (?, ?, ?, ?, ?)
    ");
    
    $stmt->execute([
        $_SESSION['user_id'],
        'document_diagnostics',
        "Document diagnostics test run. Checked {$checkedFiles} files, found {$issueCount} issues.",
        $_SERVER['REMOTE_ADDR'],
        'success'
    ]);
}

if ($checkedFiles > 0) {
    logTest();
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Diagnostik Dokumen - Sistem Personel TNI/POLRI</title>
    <link rel="stylesheet" href="../assets/css/bootstrap.min.css">
    <link rel="stylesheet" href="../assets/css/style.css">
    <style>
        .diagnostic-header {
            background-color: #f8f9fa;
            padding: 15px;
            border-radius: 5px;
            margin-bottom: 20px;
        }
        
        .issue-card {
            border-left: 4px solid #dc3545;
            margin-bottom: 10px;
        }
        
        .severity-high {
            border-left-color: #dc3545;
        }
        
        .severity-medium {
            border-left-color: #ffc107;
        }
        
        .severity-low {
            border-left-color: #17a2b8;
        }
        
        .summary-box {
            background-color: #e9ecef;
            border-radius: 5px;
            padding: 15px;
            margin-bottom: 20px;
        }
        
        .personnel-section {
            border: 1px solid #dee2e6;
            border-radius: 5px;
            padding: 15px;
            margin-bottom: 20px;
        }
    </style>
</head>
<body>
    <?php include '../templates/header.php'; ?>
    
    <div class="container mt-4">
        <div class="diagnostic-header">
            <h2><i class="fas fa-clipboard-check"></i> Diagnostik Dokumen</h2>
            <p class="text-muted">Alat ini mendiagnosis integritas dan validitas dokumen dalam sistem</p>
        </div>
        
        <div class="row mb-4">
            <div class="col-md-6">
                <div class="card">
                    <div class="card-header bg-primary text-white">
                        <h5>Jalankan Diagnostik</h5>
                    </div>
                    <div class="card-body">
                        <form method="get">
                            <div class="form-group">
                                <label for="personnel_id">ID Personel Spesifik:</label>
                                <input type="number" id="personnel_id" name="personnel_id" class="form-control mb-2">
                            </div>
                            <button type="submit" class="btn btn-primary">Periksa Dokumen Personel</button>
                        </form>
                        
                        <hr>
                        
                        <form method="post">
                            <input type="hidden" name="run_all" value="1">
                            <button type="submit" class="btn btn-danger">Periksa Semua Dokumen</button>
                            <small class="form-text text-muted">Peringatan: Proses ini mungkin memakan waktu lama</small>
                        </form>
                    </div>
                </div>
            </div>
            
            <div class="col-md-6">
                <div class="card">
                    <div class="card-header bg-info text-white">
                        <h5>Pencarian Personel</h5>
                    </div>
                    <div class="card-body">
                        <div class="form-group">
                            <label for="search_personnel">Cari berdasarkan Nama/NRP/NIP:</label>
                            <input type="text" id="search_personnel" class="form-control mb-2">
                        </div>
                        <button type="button" id="search_btn" class="btn btn-info">Cari</button>
                        
                        <div id="search_results" class="mt-3">
                            <!-- Search results will appear here -->
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <?php if ($checkedFiles > 0): ?>
        <div class="summary-box">
            <div class="row">
                <div class="col-md-4">
                    <h5>Total Dokumen Diperiksa</h5>
                    <h2><?php echo $checkedFiles; ?></h2>
                </div>
                <div class="col-md-4">
                    <h5>Total Masalah Ditemukan</h5>
                    <h2><?php echo $issueCount; ?></h2>
                </div>
                <div class="col-md-4">
                    <h5>Personel dengan Masalah</h5>
                    <h2><?php echo count($results); ?></h2>
                </div>
            </div>
        </div>
        
        <?php foreach ($results as $result): ?>
        <div class="personnel-section">
            <h4>
                <?php echo htmlspecialchars($result['personnel']['nama_lengkap']); ?> 
                <small class="text-muted">(NRP/NIP: <?php echo htmlspecialchars($result['personnel']['nrp_nip']); ?>)</small>
            </h4>
            
            <p><strong>ID Personel:</strong> <?php echo $result['personnel']['id']; ?></p>
            
            <h5 class="mt-3">Masalah Dokumen:</h5>
            <?php foreach ($result['issues'] as $issue): ?>
            <div class="card issue-card severity-<?php echo $issue['severity']; ?> mb-2">
                <div class="card-body">
                    <h6 class="card-title">
                        <?php echo htmlspecialchars($issue['document_type']); ?>
                        <span class="badge badge-<?php 
                            echo $issue['severity'] === 'high' ? 'danger' : 
                                ($issue['severity'] === 'medium' ? 'warning' : 'info'); 
                        ?> float-right">
                            <?php echo ucfirst($issue['severity']); ?>
                        </span>
                    </h6>
                    <p class="card-text"><?php echo htmlspecialchars($issue['issue']); ?></p>
                    <a href="../pages/personnel_detail.php?id=<?php echo $result['personnel']['id']; ?>" 
                       class="btn btn-sm btn-outline-primary">
                        Lihat Detail Personel
                    </a>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
        <?php endforeach; ?>
        
        <?php if (count($results) === 0 && $checkedFiles > 0): ?>
        <div class="alert alert-success">
            <h5><i class="fas fa-check-circle"></i> Tidak Ditemukan Masalah</h5>
            <p>Semua dokumen yang diperiksa valid dan tidak memiliki masalah integritas.</p>
        </div>
        <?php endif; ?>
        
        <?php endif; ?>
    </div>
    
    <?php include '../templates/footer.php'; ?>
    
    <script src="../assets/js/jquery.min.js"></script>
    <script src="../assets/js/bootstrap.bundle.min.js"></script>
    <script>
        $(document).ready(function() {
            // Personnel search functionality
            $("#search_btn").click(function() {
                const searchTerm = $("#search_personnel").val().trim();
                if (searchTerm.length < 3) {
                    $("#search_results").html('<div class="alert alert-warning">Masukkan minimal 3 karakter</div>');
                    return;
                }
                
                $.ajax({
                    url: "../api/search_personnel.php",
                    type: "GET",
                    data: { term: searchTerm },
                    dataType: "json",
                    success: function(response) {
                        if (response.success && response.personnel.length > 0) {
                            let html = '<div class="list-group">';
                            
                            response.personnel.forEach(function(person) {
                                html += `<a href="?personnel_id=${person.id}" class="list-group-item list-group-item-action">
                                    ${person.nama_lengkap} (${person.nrp_nip})
                                </a>`;
                            });
                            
                            html += '</div>';
                            $("#search_results").html(html);
                        } else {
                            $("#search_results").html('<div class="alert alert-info">Tidak ditemukan hasil</div>');
                        }
                    },
                    error: function() {
                        $("#search_results").html('<div class="alert alert-danger">Terjadi kesalahan saat mencari</div>');
                    }
                });
            });
            
            // Allow search with Enter key
            $("#search_personnel").keypress(function(e) {
                if (e.which === 13) {
                    $("#search_btn").click();
                    e.preventDefault();
                }
            });
        });
    </script>
</body>
</html>