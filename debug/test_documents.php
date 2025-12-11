<?php
/**
 * Document Test Tool
 * This script provides a simple interface to test document uploads and viewing.
 */

// Start session and include required files
session_start();
ini_set('display_errors', 1);
error_reporting(E_ALL);

require_once '../config/database.php';
require_once '../includes/auth.php';

// Only admin can access this tool
if (!isLoggedIn() || $_SESSION['role'] !== 'admin') {
    die("Access denied. Only administrators can use this tool.");
}

// Initialize database
$db = new Database();
$conn = $db->getConnection();

// Get all personnel for testing
try {
    $stmt = $conn->query("SELECT p.id, p.nama_lengkap, u.username FROM personnel p JOIN users u ON p.user_id = u.id");
    $personnel = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $personnel = [];
    echo "<p>Error retrieving personnel: " . $e->getMessage() . "</p>";
}

// Get document types
$documentTypes = [
    'KTP' => 'Kartu Tanda Penduduk',
    'BUKU_NIKAH' => 'Buku Nikah',
    'KARTU_KELUARGA' => 'Kartu Keluarga',
    'IJAZAH' => 'Ijazah',
    'SERTIFIKAT' => 'Sertifikat',
    'SKCK' => 'Surat Keterangan Catatan Kepolisian',
    'SURAT_SEHAT' => 'Surat Keterangan Sehat',
    'NPWP' => 'NPWP',
    'TEST_DOCUMENT' => 'Dokumen Test'
];

// Handle file upload
$uploadMessage = '';
$uploadStatus = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['upload'])) {
    require_once '../includes/document_manager.php';
    
    $personnelId = isset($_POST['personnel_id']) ? intval($_POST['personnel_id']) : 0;
    $documentType = isset($_POST['document_type']) ? $_POST['document_type'] : '';
    
    if ($personnelId > 0 && !empty($documentType) && isset($_FILES['document']) && $_FILES['document']['error'] === UPLOAD_ERR_OK) {
        // Get user ID for this personnel
        $stmt = $conn->prepare("SELECT user_id FROM personnel WHERE id = ?");
        $stmt->execute([$personnelId]);
        $userData = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($userData) {
            $result = uploadDocument($_FILES['document'], $personnelId, $documentType, $conn);
            
            if ($result['success']) {
                $uploadStatus = 'success';
                $uploadMessage = $result['message'] . ' - File path: ' . $result['file_path'];
            } else {
                $uploadStatus = 'error';
                $uploadMessage = $result['message'];
            }
        } else {
            $uploadStatus = 'error';
            $uploadMessage = 'User ID tidak ditemukan untuk personnel ID: ' . $personnelId;
        }
    } else {
        $uploadStatus = 'error';
        $uploadMessage = 'Parameter tidak lengkap atau file tidak valid';
    }
}

?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dokumen Test Tool - Admin SIMFOPERS TNI POLRI</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <style>
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            line-height: 1.6;
            margin: 0;
            padding: 20px;
            background: #f5f7fa;
        }
        
        .container {
            max-width: 1200px;
            margin: 0 auto;
            background: #fff;
            padding: 20px;
            border-radius: 10px;
            box-shadow: 0 0 10px rgba(0,0,0,0.1);
        }
        
        h1 {
            color: #2a5298;
            border-bottom: 2px solid #eaecef;
            padding-bottom: 10px;
        }
        
        .panel {
            margin: 20px 0;
            padding: 20px;
            border: 1px solid #e1e4e8;
            border-radius: 8px;
            background: #f8f9fa;
        }
        
        .panel h2 {
            margin-top: 0;
            color: #3a6abb;
        }
        
        .form-group {
            margin-bottom: 15px;
        }
        
        label {
            display: block;
            margin-bottom: 5px;
            font-weight: 500;
        }
        
        select, input[type="file"] {
            width: 100%;
            padding: 8px 10px;
            border: 1px solid #ced4da;
            border-radius: 4px;
            margin-bottom: 10px;
        }
        
        button {
            background: #3a6abb;
            color: white;
            border: none;
            padding: 10px 20px;
            border-radius: 4px;
            cursor: pointer;
            font-weight: 500;
            transition: background 0.2s;
        }
        
        button:hover {
            background: #2a5298;
        }
        
        .alert {
            padding: 10px 15px;
            border-radius: 4px;
            margin-bottom: 20px;
        }
        
        .alert-success {
            background-color: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }
        
        .alert-danger {
            background-color: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }
        
        .doc-test-list {
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
            margin-top: 20px;
        }
        
        .doc-test-card {
            border: 1px solid #ddd;
            padding: 15px;
            border-radius: 5px;
            width: calc(50% - 10px);
            background: white;
            box-shadow: 0 2px 4px rgba(0,0,0,0.05);
        }
        
        .doc-test-card h3 {
            margin-top: 0;
            color: #3a6abb;
            border-bottom: 1px solid #eee;
            padding-bottom: 8px;
        }
        
        .doc-test-card div {
            margin-bottom: 5px;
        }
        
        .doc-btn-group {
            display: flex;
            gap: 8px;
            margin-top: 15px;
        }
        
        .view-btn {
            background: #17a2b8;
        }
        
        .download-btn {
            background: #28a745;
        }
        
        .view-btn:hover {
            background: #138496;
        }
        
        .download-btn:hover {
            background: #218838;
        }
    </style>
</head>
<body>
    <div class="container">
        <h1>Document Test Tool</h1>
        <p>This tool helps test document uploads and viewing in the system.</p>
        
        <?php if (!empty($uploadMessage)): ?>
            <div class="alert alert-<?php echo $uploadStatus === 'success' ? 'success' : 'danger'; ?>">
                <?php echo $uploadMessage; ?>
            </div>
        <?php endif; ?>
        
        <!-- Upload Form -->
        <div class="panel">
            <h2>Upload Test Document</h2>
            <form method="post" enctype="multipart/form-data">
                <div class="form-group">
                    <label for="personnel_id">Pilih Personel:</label>
                    <select name="personnel_id" id="personnel_id" required>
                        <option value="">-- Pilih Personel --</option>
                        <?php foreach ($personnel as $person): ?>
                            <option value="<?php echo $person['id']; ?>">
                                <?php echo $person['nama_lengkap']; ?> (<?php echo $person['username']; ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <div class="form-group">
                    <label for="document_type">Jenis Dokumen:</label>
                    <select name="document_type" id="document_type" required>
                        <option value="">-- Pilih Jenis Dokumen --</option>
                        <?php foreach ($documentTypes as $key => $label): ?>
                            <option value="<?php echo $key; ?>"><?php echo $label; ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <div class="form-group">
                    <label for="document">Pilih File:</label>
                    <input type="file" name="document" id="document" required>
                    <small>* Menerima file: JPG, PNG, PDF, DOC, DOCX (Max: 5MB)</small>
                </div>
                
                <button type="submit" name="upload">
                    <i class="fas fa-upload"></i> Upload Dokumen
                </button>
            </form>
        </div>
        
        <!-- Test Document Viewing -->
        <div class="panel">
            <h2>Test Document Viewing</h2>
            <p>Select a personnel to see their documents:</p>
            
            <div class="form-group">
                <select id="view_personnel_id" onchange="loadDocuments()">
                    <option value="">-- Pilih Personel --</option>
                    <?php foreach ($personnel as $person): ?>
                        <option value="<?php echo $person['id']; ?>">
                            <?php echo $person['nama_lengkap']; ?> (<?php echo $person['username']; ?>)
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            
            <div id="documentsList" class="doc-test-list">
                <p>Pilih personel untuk melihat dokumen.</p>
            </div>
        </div>
        
        <a href="../pages/admin/dashboard.php" style="display: inline-block; margin-top: 20px; color: #3a6abb; text-decoration: none;">
            <i class="fas fa-arrow-left"></i> Kembali ke Dashboard
        </a>
    </div>

    <script>
        // Function to load documents for a personnel
        function loadDocuments() {
            const personnelId = document.getElementById('view_personnel_id').value;
            const documentsList = document.getElementById('documentsList');
            
            if (!personnelId) {
                documentsList.innerHTML = '<p>Pilih personel untuk melihat dokumen.</p>';
                return;
            }
            
            documentsList.innerHTML = '<p><i class="fas fa-spinner fa-spin"></i> Memuat dokumen...</p>';
            
            // Fetch documents
            fetch(`../api/get_personnel_documents.php?personnel_id=${personnelId}`)
                .then(response => response.json())
                .then(data => {
                    if (data.success && data.documents.length > 0) {
                        let html = '';
                        
                        data.documents.forEach(doc => {
                            const documentTypeName = getDocumentTypeName(doc.document_type);
                            
                            html += `
                                <div class="doc-test-card">
                                    <h3>${documentTypeName}</h3>
                                    <div><strong>Nama File:</strong> ${doc.file_name}</div>
                                    <div><strong>Ukuran:</strong> ${formatFileSize(doc.file_size)}</div>
                                    <div><strong>Diupload:</strong> ${formatDate(doc.uploaded_at)}</div>
                                    <div class="doc-btn-group">
                                        <button class="view-btn" onclick="viewDocument('${doc.document_type}', ${personnelId})">
                                            <i class="fas fa-eye"></i> Lihat
                                        </button>
                                        <button class="download-btn" onclick="downloadDocument('${doc.document_type}', ${personnelId})">
                                            <i class="fas fa-download"></i> Unduh
                                        </button>
                                    </div>
                                </div>
                            `;
                        });
                        
                        documentsList.innerHTML = html;
                    } else {
                        documentsList.innerHTML = '<p>Tidak ada dokumen untuk personel ini.</p>';
                    }
                })
                .catch(error => {
                    console.error('Error loading documents:', error);
                    documentsList.innerHTML = '<p class="alert alert-danger">Error loading documents.</p>';
                });
        }
        
        // Get document type name
        function getDocumentTypeName(type) {
            const types = {
                'KTP': 'Kartu Tanda Penduduk',
                'BUKU_NIKAH': 'Buku Nikah',
                'KARTU_KELUARGA': 'Kartu Keluarga',
                'IJAZAH': 'Ijazah',
                'SERTIFIKAT': 'Sertifikat',
                'SKCK': 'Surat Keterangan Catatan Kepolisian',
                'SURAT_SEHAT': 'Surat Keterangan Sehat',
                'NPWP': 'NPWP',
                'TEST_DOCUMENT': 'Dokumen Test'
            };
            
            return types[type] || type;
        }
        
        // Format file size
        function formatFileSize(bytes) {
            if (bytes < 1024) return bytes + ' bytes';
            else if (bytes < 1048576) return (bytes / 1024).toFixed(2) + ' KB';
            else return (bytes / 1048576).toFixed(2) + ' MB';
        }
        
        // Format date
        function formatDate(dateString) {
            const date = new Date(dateString);
            return date.toLocaleDateString('id-ID', {
                year: 'numeric', 
                month: 'long', 
                day: 'numeric',
                hour: '2-digit',
                minute: '2-digit'
            });
        }
        
        // View document
        function viewDocument(type, personnelId) {
            // Show loading notification
            Swal.fire({
                title: 'Membuka dokumen...',
                text: 'Membuka dokumen di tab baru',
                icon: 'info',
                showConfirmButton: false,
                timer: 2000
            });
            
            // Create timestamp to prevent caching
            const timestamp = new Date().getTime();
            
            // Open document in new tab
            const url = `../api/document.php?personnel_id=${personnelId}&type=${encodeURIComponent(type)}&t=${timestamp}`;
            window.open(url, '_blank');
        }
        
        // Download document
        function downloadDocument(type, personnelId) {
            // Show loading notification
            Swal.fire({
                title: 'Mengunduh dokumen...',
                text: 'Memulai unduhan dokumen',
                icon: 'info',
                showConfirmButton: false,
                timer: 2000
            });
            
            // Create timestamp to prevent caching
            const timestamp = new Date().getTime();
            
            // Open document in new tab with download mode
            const url = `../api/document.php?personnel_id=${personnelId}&type=${encodeURIComponent(type)}&mode=download&t=${timestamp}`;
            window.open(url, '_blank');
        }
        
        // Show success message if document was uploaded
        <?php if ($uploadStatus === 'success'): ?>
        Swal.fire({
            title: 'Berhasil!',
            text: 'Dokumen berhasil diupload.',
            icon: 'success',
            confirmButtonText: 'OK'
        });
        <?php endif; ?>
        
        // Show error message if upload failed
        <?php if ($uploadStatus === 'error'): ?>
        Swal.fire({
            title: 'Gagal!',
            text: '<?php echo addslashes($uploadMessage); ?>',
            icon: 'error',
            confirmButtonText: 'OK'
        });
        <?php endif; ?>
    </script>
</body>
</html>