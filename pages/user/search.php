<?php
session_start();
require_once '../../includes/auth.php';

// Check if user is logged in
if (!isLoggedIn()) {
    header('Location: ../../auth/login.php');
    exit();
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cari Personel - Sistem Personel TNI-POLRI</title>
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
            margin: 0;
            padding: 0;
        }

        /* Header Styles */
        .header {
            background: linear-gradient(135deg, #A90000 0%, #800000 100%);
            padding: 0;
            box-shadow: 0 4px 20px rgba(0,0,0,0.2);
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
            padding: 8px;
            border-radius: 50%;
            box-shadow: 0 4px 12px rgba(0,0,0,0.2);
            transition: transform 0.3s ease;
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

        .container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 40px 20px;
        }

        .page-header {
            text-align: center;
            margin-bottom: 40px;
        }

        .page-title {
            font-size: 2.5rem;
            font-weight: 700;
            color: #212121;
            margin-bottom: 10px;
        }

        .page-subtitle {
            font-size: 1.1rem;
            color: #7f8c8d;
        }

        .search-container {
            background: white;
            border-radius: 20px;
            padding: 30px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.1);
            margin-bottom: 30px;
        }

        .search-form {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
            margin-bottom: 20px;
        }

        .form-group {
            position: relative;
        }

        .form-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: 600;
            color: #2c3e50;
        }

        .form-group input,
        .form-group select {
            width: 100%;
            padding: 12px 15px;
            border: 2px solid #e1e8ed;
            border-radius: 10px;
            font-size: 1rem;
            transition: all 0.3s ease;
            background: white;
        }

        .form-group input:focus,
        .form-group select:focus {
            outline: none;
            border-color: #D4AF37;
            box-shadow: 0 0 0 3px rgba(212, 175, 55, 0.1);
        }

        .search-buttons {
            display: flex;
            gap: 15px;
            justify-content: center;
        }

        .btn {
            padding: 12px 30px;
            border: none;
            border-radius: 25px;
            font-weight: 600;
            font-size: 1rem;
            cursor: pointer;
            transition: all 0.3s ease;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }

        .btn-primary {
            background: linear-gradient(135deg, #D4AF37, #F9E076);
            color: #212121;
        }

        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(212, 175, 55, 0.3);
        }

        .btn-secondary {
            background: #95a5a6;
            color: white;
        }

        .btn-secondary:hover {
            background: #7f8c8d;
        }

        .results-container {
            background: white;
            border-radius: 20px;
            padding: 30px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.1);
            display: none;
        }

        .results-header {
            display: flex;
            justify-content: between;
            align-items: center;
            margin-bottom: 20px;
            padding-bottom: 15px;
            border-bottom: 2px solid #f1f2f6;
        }

        .results-title {
            font-size: 1.3rem;
            font-weight: 600;
            color: #2c3e50;
        }

        .results-count {
            font-size: 0.9rem;
            color: #7f8c8d;
        }

        .personnel-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
            gap: 20px;
        }

        .personnel-card {
            background: #f8f9fa;
            border: 2px solid #e1e8ed;
            border-radius: 15px;
            padding: 20px;
            transition: all 0.3s ease;
        }

        .personnel-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 8px 25px rgba(0, 0, 0, 0.1);
            border-color: #ffd700;
        }

        .personnel-header {
            display: flex;
            align-items: center;
            gap: 15px;
            margin-bottom: 15px;
        }

        .personnel-avatar {
            width: 70px;
            height: 70px;
            background: linear-gradient(135deg, #ffd700 0%, #ffa500 100%);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-weight: bold;
            font-size: 1.2rem;
            box-shadow: 0 4px 10px rgba(0,0,0,0.1);
            overflow: hidden;
            border: 3px solid #fff;
        }
        
        .personnel-avatar img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            border-radius: 50%;
            transition: transform 0.3s ease;
        }
        
        .personnel-card:hover .personnel-avatar img {
            transform: scale(1.05);
        }

        .personnel-info {
            flex: 1;
        }

        .personnel-name {
            font-weight: 600;
            font-size: 1.1rem;
            color: #2c3e50;
            margin-bottom: 5px;
        }

        .personnel-rank {
            color: #7f8c8d;
            font-size: 0.9rem;
        }

        .personnel-details {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 10px;
        }

        .detail-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 8px 0;
            border-bottom: 1px solid #e1e8ed;
        }

        .detail-label {
            font-weight: 600;
            color: #7f8c8d;
            font-size: 0.85rem;
        }

        .detail-value {
            color: #2c3e50;
            font-size: 0.9rem;
        }

        /* Special styling for jabatan in personnel cards */
        .detail-value.jabatan-text {
            text-align: justify;
            text-justify: inter-word;
            line-height: 1.5;
            word-wrap: break-word;
            hyphens: auto;
            max-width: 200px;
            font-size: 0.85rem;
        }

        /* Make jabatan item full width for better display */
        .personnel-detail-item.jabatan-item, .detail-item.jabatan-item {
            flex-direction: column;
            align-items: flex-start;
            gap: 5px;
        }

        .personnel-detail-item.jabatan-item .detail-label,
        .detail-item.jabatan-item .detail-label {
            margin-bottom: 2px;
        }

        .matra-badge {
            display: inline-block;
            padding: 4px 12px;
            border-radius: 15px;
            font-size: 0.8rem;
            font-weight: 600;
            text-transform: uppercase;
        }

        .matra-tni-ad { background: #27ae60; color: white; }
        .matra-tni-au { background: #3498db; color: white; }
        .matra-tni-al { background: #2980b9; color: white; }
        .matra-polri { background: #A90000; color: white; }

        .no-results {
            text-align: center;
            padding: 40px 20px;
            color: #7f8c8d;
        }

        .no-results i {
            font-size: 3rem;
            margin-bottom: 15px;
            color: #bdc3c7;
        }

        .back-link {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            color: #7f8c8d;
            text-decoration: none;
            margin-bottom: 20px;
            font-weight: 500;
        }

        .back-link:hover {
            color: #ffd700;
        }

        @media (max-width: 768px) {
            .search-form {
                grid-template-columns: 1fr;
            }
            
            .search-buttons {
                flex-direction: column;
                align-items: center;
            }
            
            .personnel-details {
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
                    <span>Cari Personel</span>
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
    </div>

    <div class="container">
        <a href="dashboard.php" class="back-link">
            <i class="fas fa-arrow-left"></i>
            Kembali ke Dashboard
        </a>

        <div class="page-header">
            <h1 class="page-title">
                <i class="fas fa-search"></i>
                Cari Personel
            </h1>
            <p class="page-subtitle">Cari dan lihat informasi personel dalam sistem</p>
        </div>

        <!-- Search Form -->
        <div class="search-container">
            <form id="searchForm" class="search-form">
                <div class="form-group">
                    <label for="nama">Nama Personel</label>
                    <input type="text" id="nama" name="nama" placeholder="Masukkan nama personel...">
                </div>
                
                <div class="form-group">
                    <label for="nrp">NRP</label>
                    <input type="text" id="nrp" name="nrp" placeholder="Masukkan NRP...">
                </div>
                
                <div class="form-group">
                    <label for="pangkat">Pangkat</label>
                    <input type="text" id="pangkat" name="pangkat" placeholder="Masukkan pangkat...">
                </div>
                
                <div class="form-group">
                    <label for="matra">Matra</label>
                    <select id="matra" name="matra">
                        <option value="">Semua Matra</option>
                        <option value="TNI AD">TNI AD</option>
                        <option value="TNI AU">TNI AU</option>
                        <option value="TNI AL">TNI AL</option>
                        <option value="POLRI">POLRI</option>
                    </select>
                </div>
                
                <div class="form-group">
                    <label for="satker">Satker</label>
                    <input type="text" id="satker" name="satker" placeholder="Masukkan satker...">
                </div>
                
                <div class="form-group">
                    <label for="status_kepegawaian">Status</label>
                    <select id="status_kepegawaian" name="status_kepegawaian">
                        <option value="">Semua Status</option>
                        <option value="Aktif">Aktif</option>
                        <option value="Nonaktif">Nonaktif</option>
                    </select>
                </div>
            </form>
            
            <div class="search-buttons">
                <button type="button" id="searchBtn" class="btn btn-primary">
                    <i class="fas fa-search"></i>
                    Cari Personel
                </button>
                <button type="button" id="resetBtn" class="btn btn-secondary">
                    <i class="fas fa-refresh"></i>
                    Reset
                </button>
            </div>
        </div>

        <!-- Results Container -->
        <div class="results-container" id="resultsContainer">
            <div class="results-header">
                <div class="results-title">Hasil Pencarian</div>
                <div class="results-count" id="resultsCount">0 personel ditemukan</div>
            </div>
            <div class="personnel-grid" id="personnelGrid">
                <!-- Results will be populated here -->
            </div>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const searchBtn = document.getElementById('searchBtn');
            const resetBtn = document.getElementById('resetBtn');
            const searchForm = document.getElementById('searchForm');
            const resultsContainer = document.getElementById('resultsContainer');
            const personnelGrid = document.getElementById('personnelGrid');
            const resultsCount = document.getElementById('resultsCount');

            // Search button handler
            searchBtn.addEventListener('click', function() {
                const formData = new FormData(searchForm);
                const searchParams = new URLSearchParams(formData);
                
                // Show loading
                searchBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Mencari...';
                searchBtn.disabled = true;
                
                fetch('../../api/user/search-personnel.php?' + searchParams.toString())
                    .then(response => response.json())
                    .then(data => {
                        if (data.success) {
                            displayResults(data.personnel);
                            resultsContainer.style.display = 'block';
                        } else {
                            alert('Error: ' + data.message);
                        }
                    })
                    .catch(error => {
                        console.error('Error:', error);
                        alert('Terjadi kesalahan saat mencari data');
                    })
                    .finally(() => {
                        searchBtn.innerHTML = '<i class="fas fa-search"></i> Cari Personel';
                        searchBtn.disabled = false;
                    });
            });

            // Reset button handler
            resetBtn.addEventListener('click', function() {
                searchForm.reset();
                resultsContainer.style.display = 'none';
            });

            // Display results function
            function displayResults(personnel) {
                if (personnel.length === 0) {
                    personnelGrid.innerHTML = `
                        <div class="no-results">
                            <i class="fas fa-search"></i>
                            <h3>Tidak ada personel ditemukan</h3>
                            <p>Coba ubah kriteria pencarian Anda</p>
                        </div>
                    `;
                    resultsCount.textContent = '0 personel ditemukan';
                    return;
                }

                resultsCount.textContent = `${personnel.length} personel ditemukan`;
                
                personnelGrid.innerHTML = personnel.map(person => {
                    // Generate initials for avatar fallback
                    const name = person.nama || 'Unknown';
                    const words = name.split(' ');
                    const initials = words.length >= 2 
                        ? words[0].charAt(0) + words[1].charAt(0)
                        : name.substr(0, 2);
                        
                    return `
                    <div class="personnel-card">
                        <div class="personnel-header">
                            <div class="personnel-avatar">
                                ${person.foto ? 
                                    `<img src="../../assets/uploads/${person.foto}" alt="${person.nama}" onerror="this.style.display='none'; this.parentElement.innerHTML='${initials.toUpperCase()}';">` :
                                    initials.toUpperCase()
                                }
                            </div>
                            <div class="personnel-info">
                                <div class="personnel-name">${person.nama}</div>
                                <div class="personnel-rank">${person.pangkat || '-'}</div>
                            </div>
                        </div>
                        <div class="personnel-details">
                            <div class="detail-item">
                                <span class="detail-label">NRP</span>
                                <span class="detail-value">${person.nrp}</span>
                            </div>
                            <div class="detail-item">
                                <span class="detail-label">Matra</span>
                                <span class="detail-value">
                                    <span class="matra-badge matra-${person.matra ? person.matra.toLowerCase().replace(/\s+/g, '-') : 'unknown'}">
                                        ${person.matra || '-'}
                                    </span>
                                </span>
                            </div>
                            <div class="detail-item">
                                <span class="detail-label">Satker</span>
                                <span class="detail-value">${person.satker || '-'}</span>
                            </div>
                            <div class="detail-item">
                                <span class="detail-label">Status</span>
                                <span class="detail-value">${person.status_kepegawaian}</span>
                            </div>
                            <div class="detail-item jabatan-item">
                                <span class="detail-label">Jabatan</span>
                                <span class="detail-value jabatan-text">${person.jabatan_setneg || person.jabatan_satuan || '-'}</span>
                            </div>
                            <div class="detail-item">
                                <span class="detail-label">Korp</span>
                                <span class="detail-value">${person.korp || '-'}</span>
                            </div>
                        </div>
                    </div>
                `;}).join('');
            }
        });
    </script>
</body>
</html>
