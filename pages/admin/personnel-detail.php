<?php
session_start();
require_once '../../includes/auth.php';

// Check if user is logged in and is admin
if (!isLoggedIn() || $_SESSION['role'] !== 'admin') {
    header('Location: ../../auth/login.php');
    exit();
}

// Get personnel ID from URL
$personnel_id = isset($_GET['id']) ? intval($_GET['id']) : 0;

if ($personnel_id <= 0) {
    header('Location: dashboard.php');
    exit();
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Detail Personel - Admin SIMFOPERS TNI POLRI</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Inter', 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: #f8f9fa;
            min-height: 100vh;
            color: #2c3e50;
            line-height: 1.6;
        }

        /* Header Styles */
        .header {
            background: linear-gradient(135deg, #A90000 0%, #800000 100%);
            padding: 0;
            box-shadow: 0 4px 20px rgba(169, 0, 0, 0.3);
            position: sticky;
            top: 0;
            z-index: 1000;
            border-bottom: 2px solid rgba(212, 175, 55, 0.5);
        }

        .header-container {
            max-width: 1400px;
            margin: 0 auto;
            padding: 15px 25px;
            display: grid;
            grid-template-columns: auto 1fr auto;
            align-items: center;
            gap: 20px;
        }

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

        .header-nav {
            display: flex;
            align-items: center;
            justify-content: center;
            opacity: 0.7;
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

        .user-profile {
            display: flex;
            align-items: center;
            gap: 12px;
            background: rgba(255,255,255,0.15);
            padding: 8px 16px;
            border-radius: 25px;
            -webkit-backdrop-filter: blur(10px);
            backdrop-filter: blur(10px);
            border: 1px solid rgba(255,255,255,0.2);
            transition: all 0.3s ease;
        }

        .user-avatar {
            width: 36px;
            height: 36px;
            border-radius: 50%;
            background: linear-gradient(135deg, #A90000, #800000);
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

        /* Main Content */
        .container {
            max-width: 1200px;
            margin: 30px auto;
            padding: 0 20px;
        }

        .back-btn {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            background: linear-gradient(135deg, #D4AF37, #F9E076);
            color: #212121;
            padding: 10px 20px;
            border-radius: 10px;
            text-decoration: none;
            font-weight: 600;
            margin-bottom: 30px;
            transition: all 0.3s ease;
        }

        .back-btn:hover {
            background: linear-gradient(135deg, #F9E076, #D4AF37);
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(212, 175, 55, 0.3);
            color: #212121;
            text-decoration: none;
        }

        .detail-container {
            display: grid;
            grid-template-columns: 350px 1fr;
            gap: 30px;
        }

        /* Personnel Profile Card */
        .profile-card {
            background: white;
            border-radius: 20px;
            padding: 30px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
            border: 2px solid rgba(169, 0, 0, 0.1);
            height: fit-content;
            position: sticky;
            top: 100px;
        }

        .profile-header {
            text-align: center;
            margin-bottom: 25px;
            padding-bottom: 20px;
            border-bottom: 2px solid #f1f3f4;
        }

        .profile-photo {
            width: 140px;
            height: 140px;
            border-radius: 50%;
            background: linear-gradient(135deg, #A90000, #800000);
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-weight: 700;
            font-size: 2.5rem;
            margin: 0 auto 20px;
            box-shadow: 0 8px 25px rgba(0,0,0,0.15);
            border: 4px solid #ffffff;
            overflow: hidden;
        }

        .profile-photo img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            border-radius: 50%;
            transition: transform 0.3s ease;
        }
        
        .profile-photo:hover img {
            transform: scale(1.05);
        }

        .profile-name {
            font-size: 1.4rem;
            font-weight: 700;
            color: #2c3e50;
            margin-bottom: 8px;
        }

        .profile-nrp {
            font-size: 1rem;
            color: #6c757d;
            font-weight: 600;
        }

        .profile-info {
            space-y: 15px;
        }

        .info-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 12px 0;
            border-bottom: 1px solid #f1f3f4;
        }

        .info-item:last-child {
            border-bottom: none;
        }

        .info-label {
            font-weight: 600;
            color: #6c757d;
            font-size: 0.9rem;
        }

        .info-value {
            font-weight: 500;
            color: #2c3e50;
            font-size: 0.95rem;
            text-align: right;
        }

        /* Special styling for jabatan setneg paragraph */
        .info-value.jabatan-setneg {
            text-align: justify;
            text-justify: inter-word;
            line-height: 1.7;
            max-width: 400px;
            word-wrap: break-word;
            hyphens: auto;
            margin-left: auto;
            padding: 8px 0;
        }

        /* Content Cards */
        .content-section {
            background: white;
            border-radius: 20px;
            padding: 30px;
            margin-bottom: 25px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
            border: 2px solid rgba(30, 60, 114, 0.1);
        }

        .section-title {
            font-size: 1.3rem;
            font-weight: 700;
            color: #2c3e50;
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .section-title i {
            color: #1e3c72;
        }

        /* Documents Section */
        .documents-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
            gap: 20px;
        }

        .document-card {
            background: #f8f9fa;
            border: 2px solid #e3e6f0;
            border-radius: 15px;
            padding: 20px;
            transition: all 0.3s ease;
        }

        .document-card:hover {
            transform: translateY(-3px);
            box-shadow: 0 8px 25px rgba(0,0,0,0.1);
            border-color: #1e3c72;
        }

        .document-header {
            display: flex;
            align-items: center;
            gap: 12px;
            margin-bottom: 15px;
        }

        .document-icon {
            width: 45px;
            height: 45px;
            background: linear-gradient(135deg, #D4AF37, #F9E076);
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 1.2rem;
        }

        .document-info h4 {
            font-size: 1rem;
            font-weight: 600;
            color: #2c3e50;
            margin-bottom: 5px;
        }

        .document-status {
            padding: 4px 10px;
            border-radius: 12px;
            font-size: 0.75rem;
            font-weight: 600;
            text-transform: uppercase;
        }

        .status-uploaded {
            background: rgba(212, 175, 55, 0.2);
            color: #8B7400;
        }

        .status-pending {
            background: rgba(249, 224, 118, 0.3);
            color: #8B7400;
        }
        
        .status-approved {
            background: rgba(212, 175, 55, 0.2);
            color: #8B7400;
        }
        
        .status-rejected {
            background: rgba(169, 0, 0, 0.2);
            color: #800000;
        }
        
        .status-aktif {
            background: rgba(212, 175, 55, 0.2);
            color: #8B7400;
        }
        
        .status-nonaktif {
            background: rgba(169, 0, 0, 0.2);
            color: #800000;
        }

        .document-details {
            margin-top: 15px;
            padding-top: 15px;
            border-top: 1px solid #e3e6f0;
        }

        .document-detail-item {
            display: flex;
            justify-content: space-between;
            margin-bottom: 8px;
            font-size: 0.85rem;
        }

        .detail-label-doc {
            color: #6c757d;
            font-weight: 500;
        }

        .detail-value-doc {
            color: #2c3e50;
            font-weight: 600;
        }

        .view-document-btn {
            width: 100%;
            background: linear-gradient(135deg, #D4AF37, #F9E076);
            color: #212121;
            border: none;
            padding: 10px 15px;
            border-radius: 8px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            margin-top: 15px;
        }

        .view-document-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 15px rgba(212, 175, 55, 0.3);
        }

        .view-document-btn:disabled {
            background: #212121;
            color: rgba(255,255,255,0.7);
            cursor: not-allowed;
            transform: none;
            box-shadow: none;
        }

        /* Loading and Error States */
        .loading {
            text-align: center;
            padding: 40px;
            color: #6c757d;
            font-style: italic;
        }

        .error {
            text-align: center;
            padding: 40px;
            color: #800000;
            background: rgba(169, 0, 0, 0.1);
            border-radius: 10px;
        }

        /* Responsive Design */
        @media (max-width: 768px) {
            .detail-container {
                grid-template-columns: 1fr;
                gap: 20px;
            }
            
            .profile-card {
                position: static;
            }
            
            .header-container {
                grid-template-columns: 1fr;
                gap: 15px;
                text-align: center;
            }
            
            .documents-grid {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>
    <!-- Header -->
    <div class="header">
        <div class="header-container">
            <div class="logo-section">
                <div class="logo">
                    <img src="../../assets/images/logo-tni-polri.png" 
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
                    <a href="dashboard.php">
                        Manajemen Personil
                    </a>
                    <i class="fas fa-chevron-right"></i>
                    <span>Detail Personel</span>
                </div>
            </div>
            <div class="user-profile">
                <div class="user-avatar" id="userAvatar">
                    <?php 
                    $nama = $_SESSION['nama'] ?? $_SESSION['username'] ?? 'Admin';
                    $words = explode(' ', trim($nama));
                    if (count($words) >= 2) {
                        echo strtoupper(substr($words[0], 0, 1) . substr($words[1], 0, 1));
                    } else {
                        echo strtoupper(substr($nama, 0, 2));
                    }
                    ?>
                </div>
                <div class="user-info">
                    <p class="user-name" id="userName"><?php echo $_SESSION['nama'] ?? $_SESSION['username'] ?? 'Admin'; ?></p>
                    <p class="user-role" id="userRole">Administrator</p>
                </div>
            </div>
        </div>
    </div>

    <!-- Main Content -->
    <div class="container">
        <a href="dashboard.php" class="back-btn">
            <i class="fas fa-arrow-left"></i>
            Kembali ke Dashboard
        </a>

        <div class="detail-container">
            <!-- Personnel Profile Card -->
            <div class="profile-card">
                <div id="profileContent">
                    <div class="loading">Memuat data personel...</div>
                </div>
            </div>

            <!-- Content Sections -->
            <div class="content-area">
                <!-- Personal Information -->
                <div class="content-section">
                    <h2 class="section-title">
                        <i class="fas fa-user"></i>
                        Informasi Personal
                    </h2>
                    <div id="personalInfo">
                        <div class="loading">Memuat informasi personal...</div>
                    </div>
                </div>

                <!-- Documents -->
                <div class="content-section">
                    <h2 class="section-title">
                        <i class="fas fa-folder-open"></i>
                        Dokumen
                    </h2>
                    <div id="documentsSection">
                        <div class="loading">Memuat data dokumen...</div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
        const personnelId = <?php echo $personnel_id; ?>;

        // Load personnel data when page loads
        document.addEventListener('DOMContentLoaded', function() {
            loadPersonnelDetail();
        });

        async function loadPersonnelDetail() {
            try {
                // Load basic personnel data
                const response = await fetch(`../../api/admin/get-personnel-detail.php?id=${personnelId}`);
                const data = await response.json();
                
                if (data.success) {
                    displayPersonnelProfile(data.data.personnel);
                    displayPersonalInfo(data.data.personnel);
                    displayDocuments(data.data.documents);
                } else {
                    showError('Gagal memuat data personel: ' + data.message);
                }
            } catch (error) {
                console.error('Error loading personnel detail:', error);
                showError('Terjadi kesalahan saat memuat data personel');
            }
        }

        // Helper function to validate and format dates
        function formatValidDate(dateStr) {
            if (!dateStr || dateStr === '0000-00-00' || dateStr === '00-00-00' || dateStr === '-') {
                return '-';
            }
            return dateStr;
        }
        
        function displayPersonnelProfile(personnel) {
            // Preprocessing - sanitize TMT dates to ensure proper display
            if (personnel.tmt_masuk_tni === '0000-00-00' || personnel.tmt_masuk_tni === '00-00-00') {
                personnel.tmt_masuk_tni_formatted = '-';
            }
            if (personnel.tmt_kep_tni === '0000-00-00' || personnel.tmt_kep_tni === '00-00-00') {
                personnel.tmt_kep_tni_formatted = '-';
            }
            if (personnel.tmt_kep_men === '0000-00-00' || personnel.tmt_kep_men === '00-00-00') {
                personnel.tmt_kep_men_formatted = '-';
            }
            
            const name = personnel.nama || 'Unknown';
            const words = name.split(' ');
            const initials = words.length >= 2 
                ? words[0].charAt(0) + words[1].charAt(0)
                : name.substr(0, 2);

            const html = `
                <div class="profile-header">
                    <div class="profile-photo">
                        ${personnel.foto ? 
                            `<img src="../../assets/uploads/${personnel.foto}" alt="${personnel.nama}" onerror="this.style.display='none'; this.parentElement.innerHTML='${initials.toUpperCase()}';">` :
                            initials.toUpperCase()
                        }
                    </div>
                    <h1 class="profile-name">${personnel.nama}</h1>
                    <div class="profile-nrp">NRP: ${personnel.nrp}</div>
                </div>
                
                <div class="profile-info">
                    <div class="info-item">
                        <span class="info-label">Pangkat:</span>
                        <span class="info-value">${personnel.pangkat || '-'}</span>
                    </div>
                    <div class="info-item">
                        <span class="info-label">Matra:</span>
                        <span class="info-value">${personnel.matra || '-'}</span>
                    </div>
                    <div class="info-item">
                        <span class="info-label">Korp:</span>
                        <span class="info-value">${personnel.korp || '-'}</span>
                    </div>
                    <div class="info-item">
                        <span class="info-label">Jabatan Setneg:</span>
                        <span class="info-value jabatan-setneg">${personnel.jabatan_setneg || '-'}</span>
                    </div>
                    <div class="info-item">
                        <span class="info-label">Jabatan Satuan:</span>
                        <span class="info-value">${personnel.jabatan_satuan || '-'}</span>
                    </div>
                    <div class="info-item">
                        <span class="info-label">Status:</span>
                        <span class="info-value status-${personnel.status_kepegawaian?.toLowerCase()}">${personnel.status_kepegawaian || 'Tidak Diketahui'}</span>
                    </div>
                    <div class="info-item">
                        <span class="info-label">Terdaftar:</span>
                        <span class="info-value">${personnel.created_at_formatted || '-'}</span>
                    </div>
                    <div class="info-item">
                        <span class="info-label">Status Data:</span>
                        <span class="info-value status-${personnel.status_data}">${getStatusLabel(personnel.status_data)}</span>
                    </div>
                    <div class="info-item">
                        <span class="info-label">Disetujui Oleh:</span>
                        <span class="info-value">${personnel.approved_by_name || personnel.approved_by_username || '-'}</span>
                    </div>
                    <div class="info-item">
                        <span class="info-label">Tanggal Persetujuan:</span>
                        <span class="info-value">${personnel.approved_at_formatted || '-'}</span>
                    </div>
                </div>
            `;
            
            document.getElementById('profileContent').innerHTML = html;
        }

        function displayPersonalInfo(personnel) {
            const html = `
                <div class="profile-info">
                    <div class="info-item">
                        <span class="info-label">Tempat Lahir:</span>
                        <span class="info-value">${personnel.tempat_lahir || '-'}</span>
                    </div>
                    <div class="info-item">
                        <span class="info-label">Tanggal Lahir:</span>
                        <span class="info-value">${personnel.tanggal_lahir_formatted || 'Invalid Date'}</span>
                    </div>
                    <div class="info-item">
                        <span class="info-label">Umur:</span>
                        <span class="info-value">${personnel.umur || '-'} tahun</span>
                    </div>
                    <div class="info-item">
                        <span class="info-label">Jenis Kelamin:</span>
                        <span class="info-value">${personnel.jenis_kelamin || 'Perempuan'}</span>
                    </div>
                    <div class="info-item">
                        <span class="info-label">Agama:</span>
                        <span class="info-value">${personnel.agama || '-'}</span>
                    </div>
                    <div class="info-item">
                        <span class="info-label">Status Kawin:</span>
                        <span class="info-value">${personnel.status_kawin || '-'}</span>
                    </div>
                    <div class="info-item">
                        <span class="info-label">Alamat:</span>
                        <span class="info-value">${personnel.alamat || '-'}</span>
                    </div>
                    <div class="info-item">
                        <span class="info-label">No. Telepon:</span>
                        <span class="info-value">${personnel.no_telp || '-'}</span>
                    </div>
                    <div class="info-item">
                        <span class="info-label">Email:</span>
                        <span class="info-value">${personnel.email || '-'}</span>
                    </div>
                    <div class="info-item">
                        <span class="info-label">Pendidikan Umum:</span>
                        <span class="info-value">${personnel.pendidikan_umum || '-'}</span>
                    </div>
                    <div class="info-item">
                        <span class="info-label">Jurusan:</span>
                        <span class="info-value">${personnel.jurusan || '-'}</span>
                    </div>
                    <div class="info-item">
                        <span class="info-label">Sumber Masuk TNI:</span>
                        <span class="info-value">${personnel.sumber_masuk_tni || '-'}</span>
                    </div>
                    <div class="info-item">
                        <span class="info-label">TMT Masuk TNI:</span>
                        <span class="info-value">${formatValidDate(personnel.tmt_masuk_tni_formatted)}</span>
                    </div>
                    <div class="info-item">
                        <span class="info-label">TMT Kep TNI:</span>
                        <span class="info-value">${formatValidDate(personnel.tmt_kep_tni_formatted)}</span>
                    </div>
                    <div class="info-item">
                        <span class="info-label">Nomor Kep TNI:</span>
                        <span class="info-value">${personnel.nomor_kep_tni || '-'}</span>
                    </div>
                    <div class="info-item">
                        <span class="info-label">TMT Kep Men:</span>
                        <span class="info-value">${formatValidDate(personnel.tmt_kep_men_formatted)}</span>
                    </div>
                    <div class="info-item">
                        <span class="info-label">Nomor Kep Men:</span>
                        <span class="info-value">${personnel.nomor_kep_men || '-'}</span>
                    </div>
                    <div class="info-item">
                        <span class="info-label">Satker:</span>
                        <span class="info-value">${personnel.satker || '-'}</span>
                    </div>
                    <div class="info-item">
                        <span class="info-label">Riil Tempat Dinas:</span>
                        <span class="info-value">${personnel.riil_tempat_dinas || '-'}</span>
                    </div>
                </div>
                
                <!-- Size Information Section -->
                <h3 style="margin-top: 30px; margin-bottom: 20px; color: #2c3e50; font-size: 1.4rem; border-bottom: 2px solid #3498db; padding-bottom: 10px;">
                    <i class="fas fa-tshirt" style="margin-right: 10px; color: #3498db;"></i>
                    Informasi Ukuran
                </h3>
                
                <div class="profile-info">
                    <div class="info-item">
                        <span class="info-label">Ukuran Topi:</span>
                        <span class="info-value">${personnel.uk_topi || '-'}</span>
                    </div>
                    <div class="info-item">
                        <span class="info-label">Ukuran Kemeja PDH:</span>
                        <span class="info-value">${personnel.uk_kemeja_pdh || '-'}</span>
                    </div>
                    <div class="info-item">
                        <span class="info-label">Ukuran Celana PDH:</span>
                        <span class="info-value">${personnel.uk_celana_pdh || '-'}</span>
                    </div>
                    <div class="info-item">
                        <span class="info-label">Ukuran Kaos Olahraga:</span>
                        <span class="info-value">${personnel.uk_kaos_olahraga || '-'}</span>
                    </div>
                    <div class="info-item">
                        <span class="info-label">Ukuran PDL:</span>
                        <span class="info-value">${personnel.uk_pdl || '-'}</span>
                    </div>
                    <div class="info-item">
                        <span class="info-label">Ukuran Kaos PDL:</span>
                        <span class="info-value">${personnel.uk_kaos_pdl || '-'}</span>
                    </div>
                    <div class="info-item">
                        <span class="info-label">Ukuran Sepatu:</span>
                        <span class="info-value">${personnel.uk_sepatu || '-'}</span>
                    </div>
                </div>
            `;
            
            document.getElementById('personalInfo').innerHTML = html;
        }

        async function loadDocuments() {
            try {
                // Use the correct admin API to get personnel details including documents
                const response = await fetch(`../../api/admin/get-personnel-detail.php?id=${personnelId}`);
                const data = await response.json();
                
                console.log('Document data received:', data);
                
                if (data.success && data.documents && data.documents.length > 0) {
                    displayDocuments(data.documents);
                } else {
                    document.getElementById('documentsSection').innerHTML = `
                        <div class="error">Tidak ada dokumen ditemukan</div>
                    `;
                }
            } catch (error) {
                console.error('Error loading documents:', error);
                document.getElementById('documentsSection').innerHTML = `
                    <div class="error">Terjadi kesalahan saat memuat dokumen: ${error.message}</div>
                `;
            }
        }

        function displayDocuments(documents) {
            if (documents.length === 0) {
                document.getElementById('documentsSection').innerHTML = `
                    <div class="error">Belum ada dokumen yang diupload</div>
                `;
                return;
            }

            const html = `
                <div class="documents-grid">
                    ${documents.map(doc => `
                        <div class="document-card">
                            <div class="document-header">
                                <div class="document-icon">
                                    <i class="fas fa-file-${getDocumentIconType(doc.file_path)}"></i>
                                </div>
                                <div class="document-info">
                                    <h4>${doc.document_type}</h4>
                                    <span class="document-status ${doc.file_path ? 'status-uploaded' : 'status-pending'}">
                                        ${doc.file_path ? 'Terupload' : 'Belum Upload'}
                                    </span>
                                </div>
                            </div>
                            
                            ${doc.file_path ? `
                                <div class="document-details">
                                    <div class="document-detail-item">
                                        <span class="detail-label-doc">Nama File:</span>
                                        <span class="detail-value-doc">${getFileName(doc.file_path)}</span>
                                    </div>
                                    <div class="document-detail-item">
                                        <span class="detail-label-doc">Upload:</span>
                                        <span class="detail-value-doc">${formatDate(doc.upload_date)}</span>
                                    </div>
                                </div>
                                <button class="view-document-btn" onclick="viewDocument(${doc.id ? '\'id=' + doc.id + '\'' : '\'' + doc.file_path + '\''})">
                                    <i class="fas fa-eye"></i> Lihat Dokumen
                                </button>
                            ` : `
                                <button class="view-document-btn" disabled>
                                    <i class="fas fa-times"></i> Belum Diupload
                                </button>
                            `}
                        </div>
                    `).join('')}
                </div>
            `;
            
            document.getElementById('documentsSection').innerHTML = html;
        }

        function getDocumentIconType(filePath) {
            if (!filePath) return 'question';
            const ext = filePath.split('.').pop().toLowerCase();
            switch (ext) {
                case 'pdf': return 'pdf';
                case 'doc': case 'docx': return 'word';
                case 'jpg': case 'jpeg': case 'png': case 'gif': return 'image';
                default: return 'alt';
            }
        }

        function getDocumentTypeLabel(docType) {
            const labels = {
                'KTP': 'KTP',
                'KK': 'Kartu Keluarga',
                'AKTE_KELAHIRAN': 'Akte Kelahiran',
                'RH': 'Riwayat Hidup',
                'FOTO': 'Foto',
                'SKEP_PANGKAT': 'SK Pangkat',
                'SKEP_JABATAN': 'SK Jabatan',
                'IJAZAH_MILITER': 'Ijazah Militer',
                'IJAZAH_UMUM': 'Ijazah Umum',
                'BUKU_NIKAH': 'Buku Nikah'
            };
            return labels[docType] || docType;
        }

        function formatFileSize(bytes) {
            if (!bytes) return '-';
            const sizes = ['Bytes', 'KB', 'MB', 'GB'];
            if (bytes === 0) return '0 Bytes';
            const i = Math.floor(Math.log(bytes) / Math.log(1024));
            return Math.round(bytes / Math.pow(1024, i) * 100) / 100 + ' ' + sizes[i];
        }

        function getStatusLabel(status) {
            const labels = {
                'approved': 'Disetujui',
                'pending': 'Menunggu Persetujuan',
                'rejected': 'Ditolak'
            };
            return labels[status] || status;
        }

        function getFileName(filePath) {
            return filePath.split('/').pop();
        }

        function formatDate(dateString) {
            if (!dateString) return '-';
            const date = new Date(dateString);
            return date.toLocaleDateString('id-ID', {
                year: 'numeric',
                month: 'long',
                day: 'numeric'
            });
        }

        function viewDocument(filePath) {
            // Fix path handling using our secure API endpoint
            // First check if we have document ID
            const documentId = filePath.match(/\bid=(\d+)/);
            
            if (documentId && documentId[1]) {
                // We have a document ID, use that (more secure)
                window.open(`../../api/admin/simple-document-viewer.php?id=${documentId[1]}`, '_blank');
            } else {
                // Fallback to path-based method for backward compatibility
                window.open(`../../api/admin/simple-document-viewer.php?path=${encodeURIComponent(filePath)}`, '_blank');
            }
            
            // Log access attempt for debugging
            console.log('Attempting to view document: ', filePath);
        }

        function showError(message) {
            const errorHtml = `<div class="error">${message}</div>`;
            document.getElementById('profileContent').innerHTML = errorHtml;
            document.getElementById('personalInfo').innerHTML = errorHtml;
            document.getElementById('documentsSection').innerHTML = errorHtml;
        }
    </script>
</body>
</html>
