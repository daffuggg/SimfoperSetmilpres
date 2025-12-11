<?php
session_start();
require_once '../../includes/auth.php';

// Check if user is logged in and is user role
if (!isLoggedIn() || $_SESSION['role'] !== 'user') {
    header('Location: ../../auth/login.php');
    exit();
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Upload Dokumen - Sistem Personel TNI-POLRI</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: #f8f9fa;
            min-height: 100vh;
            color: #333;
        }

        /* Enhanced Professional Header - Same as Admin */
        .header {
            background: linear-gradient(135deg, #A90000 0%, #800000 100%);
            color: white;
            padding: 0;
            box-shadow: 0 4px 20px rgba(0,0,0,0.2);
            border-bottom: 2px solid rgba(212, 175, 55, 0.5);
            position: relative;
            overflow: hidden;
        }

        .header::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: linear-gradient(45deg, rgba(255,255,255,0.05) 0%, transparent 100%);
            pointer-events: none;
        }

        .header-container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 20px 30px;
            display: grid;
            grid-template-columns: auto 1fr auto;
            align-items: center;
            gap: 30px;
            position: relative;
            z-index: 1;
        }

        /* Left Section - Logo & System Info */
        .logo-section {
            display: flex;
            align-items: center;
            gap: 16px;
        }

        .logo {
            width: 60px;
            height: 60px;
            background: white;
            padding: 0;
            border-radius: 50%;
            box-shadow: 0 6px 16px rgba(0,0,0,0.15);
            transition: all 0.3s ease;
            overflow: hidden;
            display: flex;
            align-items: center;
            justify-content: center;
            border: 2px solid #D4AF37;
        }

        .logo:hover {
            transform: scale(1.05);
        }

        .logo img {
            width: 100%;
            height: 100%;
            object-fit: contain;
        }

        .logo i {
            font-size: 26px;
            color: #A90000;
        }

        .system-info {
            display: flex;
            flex-direction: column;
            gap: 2px;
        }

        .header-title {
            font-size: 1.6rem;
            font-weight: 700;
            margin: 0;
            color: white;
            line-height: 1.2;
            text-shadow: 0 2px 4px rgba(0,0,0,0.3);
        }

        .system-subtitle {
            font-size: 0.9rem;
            opacity: 0.85;
            margin: 0;
            color: rgba(255,255,255,0.8);
            font-weight: 400;
        }

        /* Center Section - Navigation breadcrumb */
        .header-nav {
            display: flex;
            align-items: center;
            justify-content: center;
            opacity: 0.7;
        }

        .breadcrumb {
            font-size: 0.85rem;
            color: rgba(255,255,255,0.6);
        }

        /* Right Section - User Profile */
        .user-profile {
            display: flex;
            align-items: center;
            gap: 12px;
            background: rgba(255,255,255,0.15);
            padding: 8px 16px;
            border-radius: 25px;
            -webkit-backdrop-filter: blur(10px);
            -webkit-backdrop-filter: blur(10px);
            backdrop-filter: blur(10px);
            border: 1px solid rgba(255,255,255,0.2);
            transition: all 0.3s ease;
            cursor: pointer;
        }

        .user-profile:hover {
            background: rgba(255,255,255,0.2);
            transform: translateY(-1px);
            box-shadow: 0 4px 12px rgba(0,0,0,0.2);
        }

        .user-avatar {
            width: 36px;
            height: 36px;
            border-radius: 50%;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-weight: 600;
            font-size: 14px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.2);
        }

        .user-info {
            display: flex;
            flex-direction: column;
            gap: 1px;
        }

        .user-name {
            font-size: 0.9rem;
            font-weight: 600;
            color: white;
            margin: 0;
            line-height: 1.2;
        }

        .user-role {
            font-size: 0.75rem;
            color: rgba(255,255,255,0.7);
            margin: 0;
            font-weight: 400;
        }

        .logout-btn {
            background: rgba(255,255,255,0.1);
            border: 1px solid rgba(255,255,255,0.2);
            color: white;
            padding: 6px 12px;
            border-radius: 20px;
            font-size: 0.8rem;
            cursor: pointer;
            transition: all 0.3s ease;
            text-decoration: none;
            display: flex;
            align-items: center;
            gap: 6px;
        }

        .logout-btn:hover {
            background: rgba(255,255,255,0.2);
            color: white;
            text-decoration: none;
            transform: translateY(-1px);
        }

        /* Responsive Design */
        @media (max-width: 768px) {
            .header-container {
                grid-template-columns: 1fr;
                gap: 15px;
                text-align: center;
            }
            
            .logo-section {
                justify-content: center;
            }
            
            .header-nav {
                order: 3;
            }
            
            .user-profile {
                justify-content: center;
                order: 2;
            }
            
            .header-title {
                font-size: 1.3rem;
            }
            
            .system-subtitle {
                display: none;
            }
        }

        @media (max-width: 480px) {
            .header-container {
                padding: 15px;
            }
            
            .logo {
                width: 50px;
                height: 50px;
            }
            
            .header-title {
                font-size: 1.1rem;
            }
            
            .user-info {
                display: none;
            }
            
            .user-profile {
                padding: 8px;
                gap: 8px;
            }
        }

        .nav-breadcrumb {
            display: flex;
            align-items: center;
            gap: 10px;
            color: white;
            font-size: 0.9rem;
        }

        .nav-breadcrumb a {
            color: rgba(255, 255, 255, 0.8);
            text-decoration: none;
            transition: color 0.3s ease;
        }

        .nav-breadcrumb a:hover {
            color: white;
        }

        /* Main Container */
        .main-container {
            max-width: 1000px;
            margin: 30px auto;
            padding: 0 20px;
        }

        /* Page Header */
        .page-header {
            background: white;
            border-radius: 20px;
            padding: 30px;
            margin-bottom: 30px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.1);
            border: 2px solid rgba(255, 215, 0, 0.1);
        }

        .page-title {
            font-size: 2rem;
            margin-bottom: 10px;
            background: linear-gradient(135deg, #ffd700, #ffc107);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
            font-weight: 700;
        }

        .page-subtitle {
            color: #6c757d;
            font-size: 1.1rem;
            margin-bottom: 20px;
        }

        /* Progress Summary */
        .progress-summary {
            display: flex;
            gap: 20px;
            flex-wrap: wrap;
        }

        .progress-item {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 10px 20px;
            border-radius: 25px;
            font-weight: 600;
            font-size: 0.9rem;
        }

        .progress-complete {
            background: linear-gradient(135deg, #d4edda, #c3e6cb);
            color: #155724;
        }

        .progress-pending {
            background: linear-gradient(135deg, #fff3cd, #ffeaa7);
            color: #856404;
        }

        /* Documents Grid */
        .documents-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 25px;
            margin-bottom: 30px;
        }

        .document-card {
            background: white;
            border-radius: 20px;
            padding: 25px;
            box-shadow: 0 8px 25px rgba(0, 0, 0, 0.1);
            border: 2px solid transparent;
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            position: relative;
            overflow: hidden;
        }

        .document-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 4px;
            background: linear-gradient(135deg, #ffd700, #ffc107);
        }

        .document-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 15px 40px rgba(212, 175, 55, 0.15);
            border-color: rgba(212, 175, 55, 0.3);
        }

        .document-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 20px;
        }

        .document-info {
            display: flex;
            align-items: center;
            gap: 15px;
        }

        .document-icon {
            width: 50px;
            height: 50px;
            background: linear-gradient(135deg, #D4AF37, #F9E076);
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 1.3rem;
        }

        .document-details h3 {
            color: #2c3e50;
            font-weight: 700;
            margin-bottom: 5px;
        }

        .document-type {
            color: #6c757d;
            font-size: 0.8rem;
            text-transform: uppercase;
            font-weight: 600;
        }

        .document-status {
            padding: 6px 12px;
            border-radius: 15px;
            font-size: 0.7rem;
            font-weight: 600;
            text-transform: uppercase;
        }

        .status-uploaded {
            background: linear-gradient(135deg, #d4edda, #c3e6cb);
            color: #155724;
        }

        .status-required {
            background: linear-gradient(135deg, #f8d7da, #f5c6cb);
            color: #721c24;
        }

        .status-optional {
            background: linear-gradient(135deg, #e2e3e5, #d6d8db);
            color: #383d41;
        }

        /* File Info */
        .file-info {
            background: rgba(255, 215, 0, 0.05);
            border-radius: 10px;
            padding: 15px;
            margin-bottom: 15px;
            display: none;
        }

        .file-info.show {
            display: block;
        }

        .file-details {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 10px;
        }

        .file-name {
            font-weight: 600;
            color: #2c3e50;
            flex: 1;
            margin-right: 10px;
            word-break: break-all;
        }

        .file-size {
            color: #6c757d;
            font-size: 0.8rem;
        }

        .upload-date {
            color: #6c757d;
            font-size: 0.8rem;
        }

        /* Upload Area */
        .upload-area {
            border: 2px dashed #dee2e6;
            border-radius: 15px;
            padding: 30px;
            text-align: center;
            background: #f8f9fa;
            transition: all 0.3s ease;
            cursor: pointer;
        }

        .upload-area:hover {
            border-color: #D4AF37;
            background: rgba(212, 175, 55, 0.05);
        }

        .upload-area.dragover {
            border-color: #D4AF37;
            background: rgba(212, 175, 55, 0.1);
            transform: scale(1.02);
        }

        .upload-icon {
            font-size: 2.5rem;
            color: #ffd700;
            margin-bottom: 15px;
        }

        .upload-text {
            color: #2c3e50;
            font-weight: 600;
            margin-bottom: 8px;
        }

        .upload-hint {
            color: #6c757d;
            font-size: 0.8rem;
        }

        .file-input {
            display: none;
        }

        /* Action Buttons */
        .document-actions {
            display: flex;
            gap: 10px;
        }

        .action-btn {
            flex: 1;
            padding: 10px;
            border: none;
            border-radius: 10px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            font-size: 0.9rem;
        }

        .upload-btn {
            background: linear-gradient(135deg, #ffd700, #ffc107);
            color: white;
        }

        .upload-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 15px rgba(212, 175, 55, 0.3);
        }

        .view-btn {
            background: linear-gradient(135deg, #D4AF37, #C5A028);
            color: #212121;
        }

        .view-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 15px rgba(212, 175, 55, 0.3);
        }

        .delete-btn {
            background: linear-gradient(135deg, #A90000, #800000);
            color: white;
        }

        .delete-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 15px rgba(169, 0, 0, 0.3);
        }

        /* Loading State */
        .uploading {
            opacity: 0.7;
            pointer-events: none;
        }

        .loading {
            display: inline-block;
            width: 20px;
            height: 20px;
            border: 2px solid rgba(255, 255, 255, 0.3);
            border-radius: 50%;
            border-top-color: white;
            animation: spin 1s ease-in-out infinite;
        }

        @keyframes spin {
            to { transform: rotate(360deg); }
        }

        /* Success/Error Messages */
        .message {
            padding: 15px 20px;
            border-radius: 10px;
            margin-bottom: 20px;
            display: none;
        }

        .message.show {
            display: block;
            animation: slideDown 0.5s ease-out;
        }

        .message-success {
            background: linear-gradient(135deg, #d4edda, #c3e6cb);
            border: 2px solid #28a745;
            color: #155724;
        }

        .message-error {
            background: linear-gradient(135deg, #f8d7da, #f5c6cb);
            border: 2px solid #dc3545;
            color: #721c24;
        }

        @keyframes slideDown {
            from { opacity: 0; transform: translateY(-20px); }
            to { opacity: 1; transform: translateY(0); }
        }

        /* Responsive */
        @media (max-width: 768px) {
            .header-container {
                flex-direction: column;
                gap: 15px;
                text-align: center;
            }

            .main-container {
                padding: 0 15px;
            }

            .documents-grid {
                grid-template-columns: 1fr;
            }

            .progress-summary {
                justify-content: center;
            }

            .document-actions {
                flex-direction: column;
            }

            .upload-area {
                padding: 20px;
            }
        }
    </style>
</head>
<body>
    <!-- Header -->
    <header class="header">
        <div class="header-container">
            <div class="logo-section">
                <div class="logo">
                    <img src="../../assets/images/logofix.jpg" 
                         alt="Logo TNI-POLRI" 
                         id="headerLogo"
                         onerror="this.style.display='none'; this.nextElementSibling.style.display='flex';">
                    <i class="fas fa-shield-check" style="display: none;"></i>
                </div>
                <div class="system-info">
                    <h1 class="header-title">SIMFOPERS TNI POLRI</h1>
                    <p class="system-subtitle">Sistem Informasi Personel TNI & POLRI</p>
                </div>
            </div>
            <div class="header-nav">
                <div class="nav-breadcrumb">
                    <a href="dashboard.php">
                        <i class="fas fa-home"></i>
                        Dashboard
                    </a>
                    <i class="fas fa-chevron-right"></i>
                    <span>Upload Dokumen</span>
                </div>
            </div>
            <div class="user-profile" onclick="toggleUserMenu()">
                <div class="user-avatar" id="userAvatar">
                    <?php 
                    $nama = $_SESSION['nama'] ?? $_SESSION['username'] ?? 'User';
                    $words = explode(' ', trim($nama));
                    if (count($words) >= 2) {
                        echo strtoupper(substr($words[0], 0, 1) . substr($words[1], 0, 1));
                    } else {
                        echo strtoupper(substr($nama, 0, 2));
                    }
                    ?>
                </div>
                <div class="user-info">
                    <p class="user-name" id="userName"><?php echo $_SESSION['nama'] ?? $_SESSION['username'] ?? 'User'; ?></p>
                    <p class="user-role" id="userRole"><?php echo ($_SESSION['role'] == 'admin') ? 'Administrator' : 'User'; ?></p>
                </div>
                <a href="../../auth/logout.php" class="logout-btn">
                    <i class="fas fa-sign-out-alt"></i>
                    Logout
                </a>
            </div>
        </div>
    </header>

    <!-- Debug Session Info (temporary) -->
    <div style="background: #f8f9fa; padding: 10px; margin: 10px; border-radius: 5px; font-size: 12px;">
        <strong>Debug Session Info:</strong><br>
        User ID: <?php echo $_SESSION['user_id'] ?? 'Not set'; ?><br>
        Username: <?php echo $_SESSION['username'] ?? 'Not set'; ?><br>
        Role: <?php echo $_SESSION['role'] ?? 'Not set'; ?><br>
        Login Time: <?php echo isset($_SESSION['login_time']) ? date('Y-m-d H:i:s', $_SESSION['login_time']) : 'Not set'; ?>
    </div>

    <!-- Main Content -->
    <main class="main-container">
        <!-- Page Header -->
        <div class="page-header">
            <h1 class="page-title">Upload Dokumen</h1>
            <p class="page-subtitle">Upload dokumen pendukung yang diperlukan untuk kelengkapan data personel</p>
            <div class="progress-summary">
                <div class="progress-item progress-complete">
                    <i class="fas fa-check-circle"></i>
                    <span id="uploadedCount">0</span> Dokumen Terupload
                </div>
                <div class="progress-item progress-pending">
                    <i class="fas fa-clock"></i>
                    <span id="pendingCount">10</span> Belum Upload
                </div>
            </div>
        </div>

        <!-- Messages -->
        <div class="message message-success" id="successMessage">
            <i class="fas fa-check-circle"></i>
            <span id="successText"></span>
        </div>
        
        <div class="message message-error" id="errorMessage">
            <i class="fas fa-exclamation-circle"></i>
            <span id="errorText"></span>
        </div>

        <!-- Documents Grid -->
        <div class="documents-grid" id="documentsGrid">
            <!-- Document cards will be populated by JavaScript -->
        </div>
    </main>

    <script>
        // Document types configuration
        const documentTypes = {
            'KTP': {
                name: 'Kartu Tanda Penduduk',
                icon: 'fas fa-id-card',
                required: true
            },
            'KK': {
                name: 'Kartu Keluarga', 
                icon: 'fas fa-users',
                required: true
            },
            'AKTE_KELAHIRAN': {
                name: 'Akte Kelahiran',
                icon: 'fas fa-baby',
                required: true
            },
            'RH': {
                name: 'Riwayat Hidup',
                icon: 'fas fa-file-user',
                required: true
            },
            'FOTO': {
                name: 'Foto Resmi',
                icon: 'fas fa-camera',
                required: true
            },
            'SKEP_PANGKAT': {
                name: 'SK Pangkat',
                icon: 'fas fa-medal',
                required: true
            },
            'SKEP_JABATAN': {
                name: 'SK Jabatan',
                icon: 'fas fa-briefcase',
                required: true
            },
            'IJAZAH_MILITER': {
                name: 'Ijazah Pendidikan Militer',
                icon: 'fas fa-graduation-cap',
                required: true
            },
            'IJAZAH_UMUM': {
                name: 'Ijazah Pendidikan Umum',
                icon: 'fas fa-university',
                required: true
            },
            'BUKU_NIKAH': {
                name: 'Buku Nikah',
                icon: 'fas fa-ring',
                required: false
            }
        };

        let documentStatus = {};

        // Initialize page
        document.addEventListener('DOMContentLoaded', function() {
            console.log('Document page initialized');
            console.log('Current URL:', window.location.href);
            
            // First check personnel data, then load documents if valid
            initializePageAsync();
        });

        // Initialize page with proper sequencing
        async function initializePageAsync() {
            try {
                // First check if user has valid personnel data
                const hasValidData = await checkPersonnelDataAsync();
                
                if (hasValidData) {
                    // If data is valid, load and render documents
                    await loadDocumentStatusAsync();
                    renderDocuments();
                }
            } catch (error) {
                console.error('Error initializing page:', error);
            }
        }

        // Check if user has personnel data
        async function checkPersonnelDataAsync() {
            try {
                console.log('=== CHECKING PERSONNEL DATA ===');
                console.log('Making API call to: ../../api/user/get-user-profile.php');
                
                const response = await fetch('../../api/user/get-user-profile.php');
                console.log('Response status:', response.status);
                console.log('Response ok:', response.ok);
                
                if (!response.ok) {
                    console.error('API response not ok:', response.status, response.statusText);
                    showError('Terjadi kesalahan saat mengecek data personnel (HTTP ' + response.status + ')');
                    return false;
                }
                
                const data = await response.json();
                console.log('=== API RESPONSE ===');
                console.log('Full response:', data);
                console.log('data.success:', data.success);
                
                // FIXED: Check the correct response structure based on API test
                // The API returns: {"success":true,"data":{"profile":{...},"has_data":true}}
                
                const profile = data.data && data.data.profile;
                const hasData = data.data && data.data.has_data;
                
                console.log('data.data exists:', !!data.data);
                console.log('profile exists:', !!profile);
                console.log('has_data:', hasData);
                
                if (profile) {
                    console.log('Profile status_data:', profile.status_data);
                    console.log('Profile nama:', profile.nama);
                }
                
                // CORRECT CHECK: Check nested data structure
                if (data.success && profile && profile.status_data === 'approved') {
                    console.log('✅ Personnel data APPROVED - allowing document upload');
                    return true;
                }
                
                console.log('❌ Personnel data check failed - redirecting to profile');
                console.log('Failure reason:');
                console.log('- API success:', data.success);
                console.log('- data.data exists:', !!data.data);
                console.log('- Profile exists:', !!profile);
                console.log('- Status approved:', profile ? profile.status_data === 'approved' : 'no profile');
                
                showError('Anda harus melengkapi data pribadi terlebih dahulu sebelum upload dokumen.');
                setTimeout(() => {
                    console.log('Redirecting to profile.php...');
                    window.location.href = 'profile.php';
                }, 3000);
                return false;
                
            } catch (error) {
                console.error('=== ERROR IN checkPersonnelDataAsync ===');
                console.error('Error details:', error);
                showError('Terjadi kesalahan saat mengecek data personnel: ' + error.message);
                return false;
            }
        }

        // Load document status from server
        async function loadDocumentStatusAsync() {
            try {
                console.log('Loading document status...');
                const response = await fetch('../../api/user/get-user-profile.php');
                const data = await response.json();
                
                console.log('Document status response:', data);
                
                // FIXED: Use correct response structure
                if (data.success && data.data && data.data.documents) {
                    documentStatus = data.data.documents;
                    console.log('Document status loaded:', documentStatus);
                    updateProgressSummary();
                    renderDocuments();
                } else {
                    console.log('No document data found or API error');
                }
            } catch (error) {
                console.error('Error loading document status:', error);
            }
        }

        // Update progress summary
        function updateProgressSummary() {
            const uploaded = Object.values(documentStatus).filter(doc => doc.uploaded).length;
            const pending = Object.values(documentStatus).length - uploaded;
            
            document.getElementById('uploadedCount').textContent = uploaded;
            document.getElementById('pendingCount').textContent = pending;
        }

        // Render documents grid
        function renderDocuments() {
            const grid = document.getElementById('documentsGrid');
            console.log('Rendering documents, documentStatus:', documentStatus);
            
            if (!grid) {
                console.error('Documents grid element not found');
                return;
            }
            
            const html = Object.keys(documentTypes).map(type => {
                const config = documentTypes[type];
                const status = documentStatus[type] || { uploaded: false, required: config.required };
                
                console.log(`Rendering ${type}:`, status);
                return createDocumentCard(type, config, status);
            }).join('');
            
            console.log('Generated HTML length:', html.length);
            grid.innerHTML = html;
            
            // Add event listeners
            addEventListeners();
        }

        // Create document card HTML
        function createDocumentCard(type, config, status) {
            console.log(`Creating card for ${type}:`, { config, status });
            
            const statusClass = status.uploaded ? 'status-uploaded' : 
                               (config.required ? 'status-required' : 'status-optional');
            const statusText = status.uploaded ? 'Terupload' : 
                              (config.required ? 'Wajib' : 'Opsional');
            
            const fileInfoHTML = status.uploaded ? createFileInfo(status.file_info) : '';
            const uploadAreaHTML = !status.uploaded ? createUploadArea(type) : '';
            
            console.log(`${type} - uploaded: ${status.uploaded}, fileInfo exists: ${!!status.file_info}`);
            
            return `
                <div class="document-card" data-type="${type}">
                    <div class="document-header">
                        <div class="document-info">
                            <div class="document-icon">
                                <i class="${config.icon}"></i>
                            </div>
                            <div class="document-details">
                                <h3>${config.name}</h3>
                                <div class="document-type">${type.replace(/_/g, ' ')}</div>
                            </div>
                        </div>
                        <div class="document-status ${statusClass}">
                            ${statusText}
                        </div>
                    </div>
                    
                    ${fileInfoHTML}
                    
                    ${uploadAreaHTML}
                    
                    <div class="document-actions">
                        ${status.uploaded ? `
                            <button class="action-btn view-btn" onclick="viewDocument('${type}')">
                                <i class="fas fa-eye"></i>
                                Lihat
                            </button>
                            <button class="action-btn upload-btn" onclick="replaceDocument('${type}')">
                                <i class="fas fa-sync"></i>
                                Ganti
                            </button>
                            <button class="action-btn delete-btn" onclick="deleteDocument('${type}')">
                                <i class="fas fa-trash"></i>
                                Hapus
                            </button>
                        ` : `
                            <button class="action-btn upload-btn" onclick="triggerUpload('${type}')">
                                <i class="fas fa-upload"></i>
                                Upload Dokumen
                            </button>
                        `}
                    </div>
                </div>
            `;
        }

        // Create file info section
        function createFileInfo(fileInfo) {
            if (!fileInfo) return '';
            
            return `
                <div class="file-info show">
                    <div class="file-details">
                        <div class="file-name">${fileInfo.file_name}</div>
                        <div class="file-size">${formatFileSize(fileInfo.file_size)}</div>
                    </div>
                    <div class="upload-date">
                        Diupload: ${formatDate(fileInfo.uploaded_at)}
                    </div>
                </div>
            `;
        }

        // Create upload area
        function createUploadArea(type) {
            return `
                <div class="upload-area" onclick="triggerUpload('${type}')" 
                     ondrop="handleDrop(event, '${type}')" 
                     ondragover="handleDragOver(event)" 
                     ondragleave="handleDragLeave(event)">
                    <div class="upload-icon">
                        <i class="fas fa-cloud-upload-alt"></i>
                    </div>
                    <div class="upload-text">Klik untuk upload atau drag & drop</div>
                    <div class="upload-hint">PDF, JPG, PNG (Max 5MB)</div>
                </div>
                <input type="file" class="file-input" id="fileInput_${type}" 
                       accept=".pdf,.jpg,.jpeg,.png" onchange="handleFileSelect(event, '${type}')">
            `;
        }

        // Add event listeners
        function addEventListeners() {
            // Event listeners are added via onclick in HTML
        }

        // Trigger file upload
        function triggerUpload(type) {
            document.getElementById('fileInput_' + type).click();
        }

        // Handle file selection
        function handleFileSelect(event, type) {
            const file = event.target.files[0];
            if (file) {
                uploadFile(file, type);
            }
        }

        // Handle drag and drop
        function handleDrop(event, type) {
            event.preventDefault();
            event.stopPropagation();
            
            const uploadArea = event.currentTarget;
            uploadArea.classList.remove('dragover');
            
            const files = event.dataTransfer.files;
            if (files.length > 0) {
                uploadFile(files[0], type);
            }
        }

        function handleDragOver(event) {
            event.preventDefault();
            event.stopPropagation();
            event.currentTarget.classList.add('dragover');
        }

        function handleDragLeave(event) {
            event.preventDefault();
            event.stopPropagation();
            event.currentTarget.classList.remove('dragover');
        }

        // Upload file to server - FIXED VERSION
        async function uploadFile(file, type) {
            console.log('Starting upload for:', type, file);
            
            // Validate file
            if (!validateFile(file)) {
                return;
            }
            
            const card = document.querySelector(`[data-type="${type}"]`);
            if (card) {
                card.classList.add('uploading');
            }
            
            const formData = new FormData();
            formData.append('document', file);
            formData.append('document_type', type);
            
            try {
                console.log('Sending POST request to:', '../../api/user/upload-document.php');
                
                const response = await fetch('../../api/user/upload-document.php', {
                    method: 'POST',
                    body: formData,
                    // Don't set Content-Type header, let browser set it with boundary for FormData
                });
                
                console.log('Response status:', response.status);
                console.log('Response headers:', response.headers);
                
                if (!response.ok) {
                    throw new Error(`HTTP ${response.status}: ${response.statusText}`);
                }
                
                const responseText = await response.text();
                console.log('Raw response:', responseText);
                
                let result;
                try {
                    result = JSON.parse(responseText);
                } catch (parseError) {
                    console.error('JSON parse error:', parseError);
                    console.error('Response text:', responseText);
                    throw new Error('Server returned invalid JSON: ' + responseText.substring(0, 100));
                }
                
                if (result.success) {
                    showSuccess(`${result.data.document_name} berhasil diupload!`);
                    
                    // Update document status
                    documentStatus[type] = {
                        uploaded: true,
                        required: documentTypes[type].required,
                        file_info: {
                            file_name: result.data.file_name,
                            file_size: result.data.file_size,
                            uploaded_at: result.data.uploaded_at
                        }
                    };
                    
                    updateProgressSummary();
                    renderDocuments();
                } else {
                    showError('Gagal upload: ' + result.message);
                }
            } catch (error) {
                console.error('Upload error:', error);
                showError('Terjadi kesalahan saat upload dokumen: ' + error.message);
            } finally {
                if (card) {
                    card.classList.remove('uploading');
                }
            }
        }

        // Validate file before upload
        function validateFile(file) {
            console.log('Validating file:', file);
            
            // Check file type
            const allowedTypes = ['application/pdf', 'image/jpeg', 'image/jpg', 'image/png'];
            console.log('File type:', file.type);
            
            if (!allowedTypes.includes(file.type)) {
                showError('Format file tidak valid. Gunakan PDF, JPG, JPEG, atau PNG.');
                return false;
            }
            
            // Check file size (5MB)
            console.log('File size:', file.size, 'bytes');
            if (file.size > 5 * 1024 * 1024) {
                showError('Ukuran file terlalu besar. Maksimal 5MB.');
                return false;
            }
            
            return true;
        }

        // View document
        function viewDocument(type) {
            const status = documentStatus[type];
            if (status && status.file_info) {
                // Gunakan API viewer yang aman bukan akses langsung ke file
                window.open(`../../api/user/simple-document-viewer.php?type=${encodeURIComponent(type)}`, '_blank');
                console.log('Attempting to view document type:', type);
            } else {
                alert('Dokumen belum diupload atau belum tersedia');
            }
        }

        // Replace document
        function replaceDocument(type) {
            const docName = documentTypes[type]?.name || type;
            if (confirm(`Apakah Anda yakin ingin mengganti ${docName}?`)) {
                triggerUpload(type);
            }
        }

        // Delete document
        async function deleteDocument(type) {
            const docName = documentTypes[type]?.name || type;
            
            if (!confirm(`Apakah Anda yakin ingin menghapus ${docName}?`)) {
                return;
            }
            
            try {
                const formData = new FormData();
                formData.append('document_type', type);
                
                const response = await fetch('../../api/user/delete-document.php', {
                    method: 'POST',
                    body: formData
                });
                
                const result = await response.json();
                
                if (result.success) {
                    showSuccess(result.message);
                    // Reload document status
                    await loadDocumentStatusAsync();
                    renderDocuments();
                } else {
                    showError(result.message);
                }
                
            } catch (error) {
                console.error('Error deleting document:', error);
                showError('Terjadi kesalahan saat menghapus dokumen');
            }
        }

        // Utility functions
        function formatFileSize(bytes) {
            if (bytes === 0) return '0 Bytes';
            const k = 1024;
            const sizes = ['Bytes', 'KB', 'MB', 'GB'];
            const i = Math.floor(Math.log(bytes) / Math.log(k));
            return parseFloat((bytes / Math.pow(k, i)).toFixed(2)) + ' ' + sizes[i];
        }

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

        function showSuccess(message) {
            const successMsg = document.getElementById('successMessage');
            const successText = document.getElementById('successText');
            
            successText.textContent = message;
            successMsg.classList.add('show');
            
            setTimeout(() => {
                successMsg.classList.remove('show');
            }, 5000);
        }

        function showError(message) {
            const errorMsg = document.getElementById('errorMessage');
            const errorText = document.getElementById('errorText');
            
            errorText.textContent = message;
            errorMsg.classList.add('show');
            
            setTimeout(() => {
                errorMsg.classList.remove('show');
            }, 5000);
        }
    </script>
</body>
</html>