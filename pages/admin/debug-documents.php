<?php
/**
 * File: debug-documents.php
 * Alat debugging untuk menampilkan informasi tentang dokumen personil
 */
session_start();
require_once '../../includes/auth.php';
require_once '../../config/database.php';

// Cek apakah pengguna sudah login dan adalah admin
if (!isLoggedIn() || $_SESSION['role'] !== 'admin') {
    header('Location: ../../auth/login.php');
    exit();
}

// Ambil ID personel dari URL
$personnel_id = isset($_GET['id']) ? intval($_GET['id']) : 0;

if ($personnel_id <= 0) {
    echo "ID personel tidak valid";
    exit();
}

// Fungsi untuk menampilkan data dalam format yang mudah dibaca
function printData($label, $data) {
    echo "<h3>$label</h3>";
    echo "<pre>";
    print_r($data);
    echo "</pre>";
    echo "<hr>";
}

// Coba dapatkan koneksi database
try {
    $pdo = getConnection();
    
    // 1. Dapatkan informasi personel
    $stmt = $pdo->prepare("
        SELECT 
            id, nama, nrp
        FROM personnel
        WHERE id = ?
    ");
    $stmt->execute([$personnel_id]);
    $personnel = $stmt->fetch(PDO::FETCH_ASSOC);
    
    // 2. Dapatkan dokumen personel
    $stmt = $pdo->prepare("
        SELECT 
            id,
            document_type,
            file_name,
            file_path,
            file_size,
            uploaded_at
        FROM personnel_documents 
        WHERE personnel_id = ? 
    ");
    $stmt->execute([$personnel_id]);
    $documents = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
} catch (Exception $e) {
    echo "Error: " . $e->getMessage();
    exit();
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Debug Dokumen Personel</title>
    <style>
        body { font-family: Arial, sans-serif; padding: 20px; line-height: 1.6; }
        h1, h2, h3 { margin-top: 20px; }
        pre { background: #f4f4f4; padding: 10px; overflow: auto; }
        table { border-collapse: collapse; width: 100%; margin-top: 20px; }
        th, td { border: 1px solid #ddd; padding: 8px; text-align: left; }
        th { background-color: #f2f2f2; }
        .test-container { margin: 20px 0; padding: 15px; border: 1px solid #ddd; background: #f9f9f9; }
        .test-btn { padding: 10px; background: #4CAF50; color: white; border: none; cursor: pointer; margin-right: 10px; }
        .error { color: red; font-weight: bold; }
        .success { color: green; font-weight: bold; }
        #resultContainer { margin-top: 20px; padding: 10px; border: 1px solid #ddd; min-height: 100px; }
    </style>
</head>
<body>
    <h1>Debugging Dokumen Personel</h1>
    <h2>Informasi Personel</h2>
    <?php if ($personnel): ?>
        <p><strong>ID:</strong> <?php echo $personnel['id']; ?></p>
        <p><strong>Nama:</strong> <?php echo $personnel['nama']; ?></p>
        <p><strong>NRP:</strong> <?php echo $personnel['nrp']; ?></p>
    <?php else: ?>
        <p class="error">Personel tidak ditemukan</p>
    <?php endif; ?>
    
    <h2>Daftar Dokumen</h2>
    <?php if (count($documents) > 0): ?>
        <table>
            <tr>
                <th>ID</th>
                <th>Tipe Dokumen</th>
                <th>Nama File</th>
                <th>Path File</th>
                <th>Ukuran</th>
                <th>Tanggal Upload</th>
                <th>Aksi</th>
            </tr>
            <?php foreach ($documents as $doc): ?>
            <tr>
                <td><?php echo $doc['id']; ?></td>
                <td><?php echo $doc['document_type']; ?></td>
                <td><?php echo $doc['file_name']; ?></td>
                <td><?php echo $doc['file_path']; ?></td>
                <td><?php echo number_format($doc['file_size'] / 1024, 2); ?> KB</td>
                <td><?php echo $doc['uploaded_at']; ?></td>
                <td>
                    <button onclick="testView(<?php echo $doc['id']; ?>, 'id')">Lihat by ID</button>
                    <button onclick="testView('<?php echo $doc['file_path']; ?>', 'path')">Lihat by Path</button>
                    <button onclick="checkFilePath('<?php echo $doc['file_path']; ?>')">Cek Path</button>
                </td>
            </tr>
            <?php endforeach; ?>
        </table>
    <?php else: ?>
        <p class="error">Tidak ada dokumen yang ditemukan untuk personel ini</p>
    <?php endif; ?>
    
    <h2>Test Viewer API</h2>
    <div class="test-container">
        <h3>Test dengan ID Dokumen</h3>
        <select id="docIdSelect">
            <?php foreach ($documents as $doc): ?>
                <option value="<?php echo $doc['id']; ?>"><?php echo $doc['document_type'] . ' (' . $doc['file_name'] . ')'; ?></option>
            <?php endforeach; ?>
        </select>
        <button class="test-btn" onclick="testViewerById()">Test Viewer dengan ID</button>
    </div>
    
    <div class="test-container">
        <h3>Test dengan Path File</h3>
        <select id="docPathSelect">
            <?php foreach ($documents as $doc): ?>
                <option value="<?php echo $doc['file_path']; ?>"><?php echo $doc['document_type'] . ' (' . $doc['file_name'] . ')'; ?></option>
            <?php endforeach; ?>
        </select>
        <button class="test-btn" onclick="testViewerByPath()">Test Viewer dengan Path</button>
    </div>
    
    <div class="test-container">
        <h3>Test API Response</h3>
        <button class="test-btn" onclick="testApiResponse()">Test API Response</button>
        <div id="resultContainer"></div>
    </div>
    
    <div class="test-container">
        <h3>Periksa Keberadaan File</h3>
        <div id="fileCheckResults"></div>
        <button class="test-btn" onclick="checkAllFiles()">Periksa Semua File</button>
    </div>
    
    <script>
        function testView(value, type) {
            let url;
            if (type === 'id') {
                url = `../../api/admin/view-document-fixed.php?doc_id=${value}`;
            } else {
                url = `../../api/admin/view-document-fixed.php?path=${encodeURIComponent(value)}`;
            }
            window.open(url, '_blank');
        }
        
        function testViewerById() {
            const docId = document.getElementById('docIdSelect').value;
            window.open(`../../api/admin/view-document-fixed.php?doc_id=${docId}`, '_blank');
        }
        
        function testViewerByPath() {
            const path = document.getElementById('docPathSelect').value;
            window.open(`../../api/admin/view-document-fixed.php?path=${encodeURIComponent(path)}`, '_blank');
        }
        
        async function testApiResponse() {
            const resultContainer = document.getElementById('resultContainer');
            resultContainer.innerHTML = 'Loading...';
            
            try {
                const response = await fetch(`../../api/admin/get-personnel-detail.php?id=<?php echo $personnel_id; ?>`);
                const data = await response.json();
                
                resultContainer.innerHTML = `
                    <h4>API Response:</h4>
                    <pre>${JSON.stringify(data, null, 2)}</pre>
                    
                    <h4>Documents Array:</h4>
                    <pre>${JSON.stringify(data.documents || [], null, 2)}</pre>
                `;
            } catch (error) {
                resultContainer.innerHTML = `<p class="error">Error: ${error.message}</p>`;
            }
        }
        
        function checkFilePath(path) {
            fetch(`check-file.php?path=${encodeURIComponent(path)}`)
                .then(response => response.json())
                .then(data => {
                    alert(data.exists ? 
                        `File ditemukan! Path: ${data.path}` : 
                        `File tidak ditemukan! Path dicoba: ${data.paths.join(', ')}`);
                })
                .catch(error => {
                    alert('Error checking file: ' + error.message);
                });
        }
        
        async function checkAllFiles() {
            const container = document.getElementById('fileCheckResults');
            container.innerHTML = 'Memeriksa file...';
            
            const paths = [
                <?php foreach ($documents as $doc): ?>
                    "<?php echo $doc['file_path']; ?>",
                <?php endforeach; ?>
            ];
            
            let results = '<h4>Hasil Pemeriksaan File:</h4><ul>';
            
            for (const path of paths) {
                try {
                    const response = await fetch(`check-file.php?path=${encodeURIComponent(path)}`);
                    const data = await response.json();
                    
                    if (data.exists) {
                        results += `<li class="success">File <strong>${path}</strong> ditemukan di <code>${data.path}</code></li>`;
                    } else {
                        results += `<li class="error">File <strong>${path}</strong> tidak ditemukan! Path yang dicoba:<br>
                            <code>${data.paths.join('</code><br><code>')}</code></li>`;
                    }
                } catch (error) {
                    results += `<li class="error">Error memeriksa ${path}: ${error.message}</li>`;
                }
            }
            
            results += '</ul>';
            container.innerHTML = results;
        }
    </script>
</body>
</html>