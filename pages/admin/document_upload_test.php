<?php
/**
 * Document Upload Tester
 * Tests file upload functionality and verifies file integrity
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

$message = '';
$uploadSuccess = false;
$fileDetails = null;

// Handle file upload
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['test_file'])) {
    $uploadDir = '../assets/uploads/tests/';
    
    // Create directory if it doesn't exist
    if (!file_exists($uploadDir)) {
        mkdir($uploadDir, 0755, true);
    }
    
    $file = $_FILES['test_file'];
    
    // Check for upload errors
    if ($file['error'] !== UPLOAD_ERR_OK) {
        $errorMessages = [
            UPLOAD_ERR_INI_SIZE => 'File melebihi batas upload_max_filesize di php.ini',
            UPLOAD_ERR_FORM_SIZE => 'File melebihi batas MAX_FILE_SIZE di form',
            UPLOAD_ERR_PARTIAL => 'File hanya terunggah sebagian',
            UPLOAD_ERR_NO_FILE => 'Tidak ada file yang diunggah',
            UPLOAD_ERR_NO_TMP_DIR => 'Folder sementara tidak ada',
            UPLOAD_ERR_CANT_WRITE => 'Gagal menulis file ke disk',
            UPLOAD_ERR_EXTENSION => 'PHP Extension menghentikan upload file'
        ];
        
        $errorCode = $file['error'];
        $message = 'Upload gagal: ' . ($errorMessages[$errorCode] ?? 'Error tidak dikenal');
    } else {
        // Generate unique filename
        $fileName = 'test_' . time() . '_' . bin2hex(random_bytes(8)) . '_' . basename($file['name']);
        $filePath = $uploadDir . $fileName;
        
        // Move uploaded file
        if (move_uploaded_file($file['tmp_name'], $filePath)) {
            $uploadSuccess = true;
            $message = 'File berhasil diunggah dan disimpan sebagai ' . $fileName;
            
            // Get file details
            $fileDetails = [
                'name' => $fileName,
                'original_name' => $file['name'],
                'mime_type' => $file['type'],
                'detected_mime_type' => mime_content_type($filePath),
                'size' => $file['size'],
                'path' => $filePath
            ];
            
            // Add image dimensions if it's an image
            if (strpos($fileDetails['detected_mime_type'], 'image/') === 0) {
                $imgInfo = getimagesize($filePath);
                if ($imgInfo) {
                    $fileDetails['width'] = $imgInfo[0];
                    $fileDetails['height'] = $imgInfo[1];
                    $fileDetails['img_type'] = $imgInfo[2]; // Image type constant
                }
            }
            
            // Log the test
            $db = new Database();
            $conn = $db->getConnection();
            
            $stmt = $conn->prepare("
                INSERT INTO system_logs (
                    user_id, action, description, ip_address, status
                ) VALUES (?, ?, ?, ?, ?)
            ");
            
            $stmt->execute([
                $_SESSION['user_id'],
                'document_upload_test',
                "Tested file upload: {$fileName} ({$fileDetails['detected_mime_type']}, {$fileDetails['size']} bytes)",
                $_SERVER['REMOTE_ADDR'],
                'success'
            ]);
        } else {
            $message = 'Terjadi kesalahan saat memindahkan file yang diunggah';
        }
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Uji Upload Dokumen - Sistem Personel TNI/POLRI</title>
    <link rel="stylesheet" href="../assets/css/bootstrap.min.css">
    <link rel="stylesheet" href="../assets/css/style.css">
    <style>
        .upload-card {
            border: 2px dashed #dee2e6;
            border-radius: 5px;
            padding: 30px;
            text-align: center;
            transition: all 0.3s ease;
            cursor: pointer;
        }
        
        .upload-card:hover {
            border-color: #007bff;
        }
        
        .file-details {
            background-color: #f8f9fa;
            border-radius: 5px;
            padding: 20px;
            margin-top: 20px;
        }
        
        .file-details table {
            width: 100%;
        }
        
        .file-details table td {
            padding: 8px 5px;
            border-bottom: 1px solid #dee2e6;
        }
        
        .file-details table td:first-child {
            font-weight: bold;
            width: 30%;
        }
        
        .consistency-warning {
            color: #dc3545;
            font-weight: bold;
        }
    </style>
</head>
<body>
    <?php include '../templates/header.php'; ?>
    
    <div class="container mt-4">
        <div class="row">
            <div class="col-md-12 mb-4">
                <h2><i class="fas fa-file-upload"></i> Uji Upload Dokumen</h2>
                <p class="text-muted">Alat ini menguji proses unggah dokumen dan memvalidasi integritas file</p>
                
                <div class="card">
                    <div class="card-header bg-primary text-white">
                        <h5>Unggah File untuk Pengujian</h5>
                    </div>
                    <div class="card-body">
                        <?php if ($message): ?>
                            <div class="alert alert-<?php echo $uploadSuccess ? 'success' : 'danger'; ?>">
                                <?php echo $message; ?>
                            </div>
                        <?php endif; ?>
                        
                        <form method="post" enctype="multipart/form-data" id="uploadForm">
                            <div class="upload-card" id="drop_zone">
                                <i class="fas fa-cloud-upload-alt fa-3x text-primary mb-3"></i>
                                <h5>Tarik & Lepaskan File atau Klik untuk Memilih</h5>
                                <input type="file" name="test_file" id="file_input" class="d-none">
                                <p class="text-muted">Mendukung format PDF, JPEG, PNG, dan dokumen Microsoft Office</p>
                            </div>
                            
                            <div id="file_selected" class="mt-3" style="display: none;">
                                <div class="d-flex align-items-center">
                                    <i class="fas fa-file-alt fa-2x text-primary mr-2"></i>
                                    <span id="selected_filename" class="mr-3"></span>
                                    <button type="button" id="change_file" class="btn btn-sm btn-outline-secondary">Ganti</button>
                                </div>
                            </div>
                            
                            <button type="submit" class="btn btn-primary btn-lg mt-4">
                                <i class="fas fa-upload"></i> Mulai Unggah
                            </button>
                        </form>
                        
                        <?php if ($fileDetails): ?>
                            <div class="file-details mt-4">
                                <h4>Hasil Analisis File</h4>
                                <table class="table">
                                    <tbody>
                                        <tr>
                                            <td>Nama File:</td>
                                            <td><?php echo htmlspecialchars($fileDetails['original_name']); ?></td>
                                        </tr>
                                        <tr>
                                            <td>Nama Tersimpan:</td>
                                            <td><?php echo htmlspecialchars($fileDetails['name']); ?></td>
                                        </tr>
                                        <tr>
                                            <td>Ukuran File:</td>
                                            <td><?php echo formatFileSize($fileDetails['size']); ?></td>
                                        </tr>
                                        <tr>
                                            <td>MIME Type (Dideklarasikan):</td>
                                            <td>
                                                <?php echo htmlspecialchars($fileDetails['mime_type']); ?>
                                                <?php if ($fileDetails['mime_type'] !== $fileDetails['detected_mime_type']): ?>
                                                    <span class="consistency-warning">
                                                        <i class="fas fa-exclamation-triangle"></i> Tidak sesuai dengan MIME terdeteksi
                                                    </span>
                                                <?php endif; ?>
                                            </td>
                                        </tr>
                                        <tr>
                                            <td>MIME Type (Terdeteksi):</td>
                                            <td><?php echo htmlspecialchars($fileDetails['detected_mime_type']); ?></td>
                                        </tr>
                                        <?php if (isset($fileDetails['width']) && isset($fileDetails['height'])): ?>
                                            <tr>
                                                <td>Dimensi Gambar:</td>
                                                <td><?php echo $fileDetails['width']; ?> x <?php echo $fileDetails['height']; ?> piksel</td>
                                            </tr>
                                        <?php endif; ?>
                                        <tr>
                                            <td>Path File:</td>
                                            <td><?php echo htmlspecialchars($fileDetails['path']); ?></td>
                                        </tr>
                                    </tbody>
                                </table>
                                
                                <div class="mt-3">
                                    <a href="<?php echo str_replace('../', '../', $fileDetails['path']); ?>" 
                                       target="_blank" class="btn btn-info">
                                        <i class="fas fa-eye"></i> Lihat File
                                    </a>
                                    
                                    <a href="document_diagnostics.php" class="btn btn-primary ml-2">
                                        <i class="fas fa-clipboard-check"></i> Lakukan Diagnosis Dokumen
                                    </a>
                                </div>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="row">
            <div class="col-md-6">
                <div class="card">
                    <div class="card-header bg-info text-white">
                        <h5>Informasi Sistem</h5>
                    </div>
                    <div class="card-body">
                        <table class="table table-striped">
                            <tbody>
                                <tr>
                                    <td>Ukuran Maksimum Upload:</td>
                                    <td><?php echo ini_get('upload_max_filesize'); ?></td>
                                </tr>
                                <tr>
                                    <td>Ukuran Maksimum POST:</td>
                                    <td><?php echo ini_get('post_max_size'); ?></td>
                                </tr>
                                <tr>
                                    <td>Direktori Upload:</td>
                                    <td><?php echo realpath('../assets/uploads/tests/'); ?></td>
                                </tr>
                                <tr>
                                    <td>GD Library:</td>
                                    <td><?php echo function_exists('imagecreate') ? 'Tersedia' : 'Tidak Tersedia'; ?></td>
                                </tr>
                                <tr>
                                    <td>File Info Extension:</td>
                                    <td><?php echo function_exists('mime_content_type') ? 'Tersedia' : 'Tidak Tersedia'; ?></td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
            
            <div class="col-md-6">
                <div class="card">
                    <div class="card-header bg-warning text-dark">
                        <h5>Format File yang Didukung</h5>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-6">
                                <h6>Dokumen</h6>
                                <ul class="list-unstyled">
                                    <li><i class="far fa-file-pdf"></i> PDF (.pdf)</li>
                                    <li><i class="far fa-file-word"></i> Word (.doc, .docx)</li>
                                    <li><i class="far fa-file-excel"></i> Excel (.xls, .xlsx)</li>
                                    <li><i class="far fa-file-alt"></i> Text (.txt)</li>
                                </ul>
                            </div>
                            <div class="col-md-6">
                                <h6>Gambar</h6>
                                <ul class="list-unstyled">
                                    <li><i class="far fa-file-image"></i> JPEG (.jpg, .jpeg)</li>
                                    <li><i class="far fa-file-image"></i> PNG (.png)</li>
                                    <li><i class="far fa-file-image"></i> GIF (.gif)</li>
                                    <li><i class="far fa-file-image"></i> BMP (.bmp)</li>
                                </ul>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="card mt-4">
                    <div class="card-header bg-success text-white">
                        <h5>Panduan Pengujian</h5>
                    </div>
                    <div class="card-body">
                        <ol>
                            <li>Pilih file untuk diunggah (coba berbagai format)</li>
                            <li>Verifikasi validitas file setelah diunggah</li>
                            <li>Bandingkan MIME type yang dideklarasikan vs terdeteksi</li>
                            <li>Periksa dimensi gambar jika aplikabel</li>
                        </ol>
                        <a href="document_diagnostics.php" class="btn btn-outline-success">
                            <i class="fas fa-arrow-right"></i> Pergi ke Diagnostik Dokumen
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <?php include '../templates/footer.php'; ?>
    
    <script src="../assets/js/jquery.min.js"></script>
    <script src="../assets/js/bootstrap.bundle.min.js"></script>
    <script>
        $(document).ready(function() {
            const dropZone = document.getElementById('drop_zone');
            const fileInput = document.getElementById('file_input');
            const fileSelected = document.getElementById('file_selected');
            const selectedFilename = document.getElementById('selected_filename');
            const changeFileBtn = document.getElementById('change_file');
            
            // Handle click on drop zone
            dropZone.addEventListener('click', function() {
                fileInput.click();
            });
            
            // Handle file selection
            fileInput.addEventListener('change', function() {
                if (this.files && this.files[0]) {
                    showSelectedFile(this.files[0].name);
                }
            });
            
            // Handle drag and drop
            dropZone.addEventListener('dragover', function(e) {
                e.preventDefault();
                dropZone.classList.add('border-primary');
            });
            
            dropZone.addEventListener('dragleave', function() {
                dropZone.classList.remove('border-primary');
            });
            
            dropZone.addEventListener('drop', function(e) {
                e.preventDefault();
                dropZone.classList.remove('border-primary');
                
                if (e.dataTransfer.files.length) {
                    fileInput.files = e.dataTransfer.files;
                    showSelectedFile(e.dataTransfer.files[0].name);
                }
            });
            
            // Change file button
            changeFileBtn.addEventListener('click', function() {
                fileInput.value = '';
                fileInput.click();
                fileSelected.style.display = 'none';
            });
            
            function showSelectedFile(filename) {
                selectedFilename.textContent = filename;
                fileSelected.style.display = 'block';
            }
        });
    </script>
</body>
</html>

<?php
// Helper function to format file size
function formatFileSize($bytes) {
    $units = ['B', 'KB', 'MB', 'GB', 'TB'];
    
    $bytes = max($bytes, 0);
    $pow = floor(($bytes ? log($bytes) : 0) / log(1024));
    $pow = min($pow, count($units) - 1);
    
    $bytes /= pow(1024, $pow);
    
    return round($bytes, 2) . ' ' . $units[$pow];
}
?>