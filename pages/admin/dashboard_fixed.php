<?php
// pages/admin/dashboard.php
session_start();
require_once '../../config/database.php';
require_once '../../includes/auth.php';

// Check if user is logged in and is admin
if (!isLoggedIn() || $_SESSION['role'] !== 'admin') {
    header('Location: ../../auth/login.php');
    exit();
}

$user_id = $_SESSION['user_id'];
$username = $_SESSION['username'];
$full_name = $_SESSION['full_name'];

// Get database connection
$pdo = getConnection();

// Get statistics
try {
    // Total users
    $stmt = $pdo->query("SELECT COUNT(*) as total FROM users WHERE role = 'user'");
    $total_users = $stmt->fetch()['total'];
    
    // Total admins
    $stmt = $pdo->query("SELECT COUNT(*) as total FROM users WHERE role = 'admin'");
    $total_admins = $stmt->fetch()['total'];
    
    // Total personnel
    $stmt = $pdo->query("SELECT COUNT(*) as total FROM personnel WHERE status_data = 'approved'");
    $total_personnel = $stmt->fetch()['total'];
    
    // Personnel by matra
    $stmt = $pdo->query("SELECT matra, COUNT(*) as total FROM personnel WHERE status_data = 'approved' GROUP BY matra");
    $matra_stats = [];
    while ($row = $stmt->fetch()) {
        $matra_stats[$row['matra']] = $row['total'];
    }
    
    // Total documents
    $stmt = $pdo->query("SELECT COUNT(*) as total FROM personnel_documents");
    $total_documents = $stmt->fetch()['total'];
    
    // Recent activities (last 7 days)
    $stmt = $pdo->query("SELECT COUNT(*) as total FROM update_history WHERE created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)");
    $recent_activities = $stmt->fetch()['total'];
    
    // Pending approvals
    $stmt = $pdo->query("SELECT COUNT(*) as total FROM personnel WHERE status_data = 'pending'");
    $pending_approvals = $stmt->fetch()['total'];
    
    // Update history pending
    $stmt = $pdo->query("SELECT COUNT(*) as total FROM update_history WHERE status = 'pending'");
    $pending_updates = $stmt->fetch()['total'];
    
    // Users online (last 30 minutes - based on last_login)
    $stmt = $pdo->query("SELECT COUNT(*) as total FROM users WHERE last_login >= DATE_SUB(NOW(), INTERVAL 30 MINUTE)");
    $active_sessions = $stmt->fetch()['total'];
    
} catch (PDOException $e) {
    $total_users = 0;
    $total_admins = 0;
    $total_personnel = 0;
    $total_documents = 0;
    $recent_activities = 0;
    $pending_approvals = 0;
    $pending_updates = 0;
    $active_sessions = 0;
    $matra_stats = [];
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - Sistem Personel TNI-POLRI</title>
    <link rel="stylesheet" href="../../assets/css/dashboard.css">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            color: #333;
        }

        /* Header Styles */
        .header {
            background: linear-gradient(135deg, #2c3e50 0%, #3498db 100%);
            color: white;
            padding: 20px 0;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.1);
            position: sticky;
            top: 0;
            z-index: 100;
        }

        .header-content {
            max-width: 1200px;
            margin: 0 auto;
            padding: 0 20px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .logo-section {
            display: flex;
            align-items: center;
            gap: 15px;
        }

        .logo {
            width: 50px;
            height: 50px;
            border-radius: 10px;
            object-fit: cover;
        }

        .system-title {
            font-size: 1.5rem;
            font-weight: 700;
        }

        .user-info {
            display: flex;
            align-items: center;
            gap: 20px;
        }

        .admin-badge {
            background: linear-gradient(135deg, #ffd700, #ffc107);
            color: #2c3e50;
            padding: 6px 16px;
            border-radius: 20px;
            font-size: 0.85rem;
            font-weight: 600;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .logout-btn {
            background: rgba(255, 255, 255, 0.2);
            color: white;
            padding: 8px 16px;
            border: none;
            border-radius: 20px;
            cursor: pointer;
            transition: all 0.3s ease;
            text-decoration: none;
            display: flex;
            align-items: center;
            gap: 8px;
            font-size: 0.9rem;
        }

        .logout-btn:hover {
            background: rgba(255, 255, 255, 0.3);
            transform: translateY(-2px);
        }

        /* Main Content */
        .main-container {
            max-width: 1200px;
            margin: 30px auto;
            padding: 0 20px;
        }

        .welcome-card {
            background: linear-gradient(135deg, #ffffff 0%, #f8f9fa 100%);
            border-radius: 20px;
            padding: 30px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.1);
            margin-bottom: 30px;
            border: 2px solid rgba(255, 215, 0, 0.1);
        }

        .welcome-title {
            font-size: 2rem;
            margin-bottom: 10px;
            background: linear-gradient(135deg, #ffd700, #ffc107);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
            font-weight: 700;
        }

        .welcome-subtitle {
            color: #6c757d;
            font-size: 1.1rem;
            margin-bottom: 20px;
        }

        .profile-status {
            display: flex;
            gap: 15px;
            flex-wrap: wrap;
        }

        .status-badge {
            padding: 8px 16px;
            border-radius: 20px;
            font-size: 0.85rem;
            font-weight: 600;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .status-complete {
            background: linear-gradient(135deg, #d4edda, #c3e6cb);
            color: #155724;
        }

        /* Navigation Tabs */
        .nav-tabs {
            display: flex;
            gap: 10px;
            margin-bottom: 30px;
            padding: 0 10px;
            overflow-x: auto;
        }

        .nav-tab {
            background: linear-gradient(135deg, #ffffff 0%, #f8f9fa 100%);
            border: 2px solid transparent;
            border-radius: 15px;
            padding: 15px 25px;
            cursor: pointer;
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            white-space: nowrap;
            display: flex;
            align-items: center;
            gap: 10px;
            font-weight: 600;
            color: #6c757d;
            min-width: 150px;
            justify-content: center;
        }

        .nav-tab:hover {
            transform: translateY(-3px);
            box-shadow: 0 8px 25px rgba(255, 215, 0, 0.15);
            border-color: rgba(255, 215, 0, 0.3);
        }

        .nav-tab.active {
            background: linear-gradient(135deg, #ffd700, #ffc107);
            color: #2c3e50;
            transform: translateY(-3px);
            box-shadow: 0 8px 25px rgba(255, 215, 0, 0.3);
        }

        /* Content Sections */
        .content-section {
            display: none;
            animation: fadeIn 0.5s ease;
        }

        .content-section.active {
            display: block;
        }

        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(20px); }
            to { opacity: 1; transform: translateY(0); }
        }

        /* Statistics Cards */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }

        .stat-card {
            background: linear-gradient(135deg, #ffffff 0%, #f8f9fa 100%);
            border-radius: 15px;
            padding: 25px;
            box-shadow: 0 8px 25px rgba(0, 0, 0, 0.1);
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            border: 2px solid transparent;
            position: relative;
            overflow: hidden;
        }

        .stat-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 4px;
            background: linear-gradient(135deg, #ffd700, #ffc107);
        }

        .stat-card:hover {
            transform: translateY(-8px);
            box-shadow: 0 15px 40px rgba(255, 215, 0, 0.2);
            border-color: rgba(255, 215, 0, 0.3);
        }

        .stat-icon {
            width: 50px;
            height: 50px;
            background: linear-gradient(135deg, #ffd700, #ffc107);
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            margin-bottom: 15px;
            color: white;
            font-size: 1.3rem;
        }

        .stat-number {
            font-size: 2.2rem;
            font-weight: 700;
            color: #2c3e50;
            margin-bottom: 5px;
        }

        .stat-label {
            color: #6c757d;
            font-size: 0.9rem;
            font-weight: 500;
        }

        /* Section Cards */
        .section-card {
            background: linear-gradient(135deg, #ffffff 0%, #f8f9fa 100%);
            border-radius: 20px;
            padding: 30px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.1);
            margin-bottom: 30px;
        }

        .section-title {
            font-size: 1.5rem;
            margin-bottom: 20px;
            color: #2c3e50;
            font-weight: 700;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .section-title i {
            color: #ffd700;
        }

        .loading {
            text-align: center;
            padding: 40px;
            color: #6c757d;
            font-style: italic;
        }

        /* Buttons */
        .btn-group {
            display: flex;
            gap: 10px;
            margin-bottom: 20px;
        }

        .btn {
            padding: 10px 20px;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            font-weight: 500;
            display: flex;
            align-items: center;
            gap: 8px;
            transition: all 0.3s ease;
        }

        .btn-primary {
            background: linear-gradient(135deg, #007bff, #0056b3);
            color: white;
        }

        .btn-success {
            background: linear-gradient(135deg, #28a745, #1e7e34);
            color: white;
        }

        .btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(0,0,0,0.15);
        }

        /* Tables */
        .data-table-container {
            background: white;
            border-radius: 12px;
            overflow: hidden;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
            margin: 20px 0;
        }

        .data-table {
            width: 100%;
            border-collapse: collapse;
        }

        .data-table th {
            background: linear-gradient(135deg, #f8f9fa, #e9ecef);
            padding: 15px 12px;
            text-align: left;
            font-weight: 600;
            color: #495057;
            border-bottom: 2px solid #dee2e6;
        }

        .data-table td {
            padding: 12px;
            border-bottom: 1px solid #dee2e6;
            vertical-align: middle;
        }

        .data-table tr:hover {
            background-color: #f8f9fa;
        }

        /* Responsive design */
        @media (max-width: 768px) {
            .nav-tabs {
                flex-direction: column;
                gap: 5px;
            }
            
            .nav-tab {
                min-width: auto;
                justify-content: flex-start;
            }
            
            .stats-grid {
                grid-template-columns: 1fr;
            }
            
            .btn-group {
                flex-direction: column;
            }
        }
    </style>
</head>
<body>
    <!-- Header -->
    <div class="header">
        <div class="header-content">
            <div class="logo-section">
                <img src="../../assets/images/logo-tni-polri.png" alt="Logo TNI-POLRI" class="logo">
                <div>
                    <div class="system-title">Admin Dashboard</div>
                    <div style="font-size: 0.9rem; opacity: 0.8;">Sistem Personel TNI-POLRI</div>
                </div>
            </div>
            <div class="user-info">
                <div class="admin-badge">
                    <i class="fas fa-crown"></i>
                    <span>Administrator</span>
                </div>
                <span style="opacity: 0.9;">Selamat datang, <?php echo htmlspecialchars($full_name); ?></span>
                <a href="../../auth/logout.php" class="logout-btn">
                    <i class="fas fa-sign-out-alt"></i>
                    <span>Logout</span>
                </a>
            </div>
        </div>
    </div>

    <!-- Main Container -->
    <div class="main-container">
        <!-- Welcome Card -->
        <div class="welcome-card">
            <h1 class="welcome-title">
                <i class="fas fa-tachometer-alt" style="margin-right: 10px;"></i>
                Dashboard Administrator
            </h1>
            <p class="welcome-subtitle">
                Kelola sistem personel TNI-POLRI dengan mudah dan efisien
            </p>
            <div class="profile-status">
                <div class="status-badge status-complete">
                    <i class="fas fa-user-shield"></i>
                    <span>Level Akses: Administrator</span>
                </div>
                <div class="status-badge status-complete">
                    <i class="fas fa-check-circle"></i>
                    <span>Sistem Aktif</span>
                </div>
            </div>
        </div>

        <!-- Navigation Tabs -->
        <div class="nav-tabs">
            <div class="nav-tab active" onclick="showSection('overview')">
                <i class="fas fa-chart-pie"></i>
                <span>Statistik Umum</span>
            </div>
            <div class="nav-tab" onclick="showSection('personnel')">
                <i class="fas fa-users"></i>
                <span>Manajemen Personel</span>
            </div>
            <div class="nav-tab" onclick="showSection('users')">
                <i class="fas fa-user-cog"></i>
                <span>Manajemen Pengguna</span>
            </div>
            <div class="nav-tab" onclick="showSection('documents')">
                <i class="fas fa-folder-open"></i>
                <span>Manajemen Dokumen</span>
            </div>
            <div class="nav-tab" onclick="showSection('activities')">
                <i class="fas fa-history"></i>
                <span>Log Aktivitas</span>
            </div>
        </div>

        <!-- Overview Section -->
        <div id="overview" class="content-section active">
            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-icon">
                        <i class="fas fa-users"></i>
                    </div>
                    <div class="stat-number"><?php echo number_format($total_personnel); ?></div>
                    <div class="stat-label">Total Personel</div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon">
                        <i class="fas fa-user-shield"></i>
                    </div>
                    <div class="stat-number"><?php echo number_format($total_users); ?></div>
                    <div class="stat-label">Pengguna Aktif</div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon">
                        <i class="fas fa-folder"></i>
                    </div>
                    <div class="stat-number"><?php echo number_format($total_documents); ?></div>
                    <div class="stat-label">Total Dokumen</div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon">
                        <i class="fas fa-clock"></i>
                    </div>
                    <div class="stat-number"><?php echo number_format($pending_approvals + $pending_updates); ?></div>
                    <div class="stat-label">Menunggu Persetujuan</div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon">
                        <i class="fas fa-chart-line"></i>
                    </div>
                    <div class="stat-number"><?php echo number_format($recent_activities); ?></div>
                    <div class="stat-label">Aktivitas (7 hari)</div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon">
                        <i class="fas fa-signal"></i>
                    </div>
                    <div class="stat-number"><?php echo number_format($active_sessions); ?></div>
                    <div class="stat-label">Sesi Aktif</div>
                </div>
            </div>

            <!-- Matra Distribution -->
            <?php if (!empty($matra_stats)): ?>
            <div class="section-card">
                <h2 class="section-title">
                    <i class="fas fa-chart-pie"></i>
                    Distribusi Personel per Matra
                </h2>
                <div class="stats-grid">
                    <?php foreach ($matra_stats as $matra => $count): ?>
                    <div class="stat-card">
                        <div class="stat-icon">
                            <i class="fas fa-<?php echo $matra === 'TNI' ? 'star' : 'shield'; ?>"></i>
                        </div>
                        <div class="stat-number"><?php echo number_format($count); ?></div>
                        <div class="stat-label"><?php echo htmlspecialchars($matra); ?></div>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
            <?php endif; ?>
        </div>

        <!-- Personnel Section -->
        <div id="personnel" class="content-section">
            <div class="section-card">
                <h2 class="section-title">
                    <i class="fas fa-users"></i>
                    Manajemen Data Personel
                </h2>
                
                <div class="stats-grid">
                    <div class="stat-card">
                        <div class="stat-icon">
                            <i class="fas fa-check-circle"></i>
                        </div>
                        <div class="stat-number"><?php echo number_format($total_personnel); ?></div>
                        <div class="stat-label">Data Disetujui</div>
                    </div>
                    
                    <div class="stat-card">
                        <div class="stat-icon">
                            <i class="fas fa-clock"></i>
                        </div>
                        <div class="stat-number"><?php echo number_format($pending_approvals); ?></div>
                        <div class="stat-label">Menunggu Persetujuan</div>
                    </div>
                    
                    <div class="stat-card">
                        <div class="stat-icon">
                            <i class="fas fa-edit"></i>
                        </div>
                        <div class="stat-number"><?php echo number_format($pending_updates); ?></div>
                        <div class="stat-label">Perubahan Tertunda</div>
                    </div>
                </div>
                
                <div id="pendingApprovals">
                    <div class="loading">Memuat data personel menunggu persetujuan...</div>
                </div>
                
                <div id="pendingUpdates" style="margin-top: 30px;">
                    <div class="loading">Memuat perubahan data menunggu persetujuan...</div>
                </div>
            </div>
        </div>

        <!-- Users Section -->
        <div id="users" class="content-section">
            <div class="section-card">
                <h2 class="section-title">
                    <i class="fas fa-user-cog"></i>
                    Manajemen Pengguna
                </h2>
                
                <div class="stats-grid">
                    <div class="stat-card">
                        <div class="stat-icon">
                            <i class="fas fa-users"></i>
                        </div>
                        <div class="stat-number"><?php echo number_format($total_users); ?></div>
                        <div class="stat-label">Total Pengguna</div>
                    </div>
                    
                    <div class="stat-card">
                        <div class="stat-icon">
                            <i class="fas fa-user-shield"></i>
                        </div>
                        <div class="stat-number"><?php echo number_format($total_admins); ?></div>
                        <div class="stat-label">Administrator</div>
                    </div>
                    
                    <div class="stat-card">
                        <div class="stat-icon">
                            <i class="fas fa-signal"></i>
                        </div>
                        <div class="stat-number"><?php echo number_format($active_sessions); ?></div>
                        <div class="stat-label">Sesi Aktif</div>
                    </div>
                </div>
                
                <div class="btn-group">
                    <button class="btn btn-primary" onclick="loadAllUsers()">
                        <i class="fas fa-refresh"></i> Muat Data Pengguna
                    </button>
                    <button class="btn btn-success" onclick="showAddUserModal()">
                        <i class="fas fa-plus"></i> Tambah Pengguna
                    </button>
                </div>
                
                <div id="usersTableContainer">
                    <div class="loading">Klik "Muat Data Pengguna" untuk melihat daftar pengguna</div>
                </div>
            </div>
        </div>

        <!-- Documents Section -->
        <div id="documents" class="content-section">
            <div class="section-card">
                <h2 class="section-title">
                    <i class="fas fa-folder-open"></i>
                    Manajemen Dokumen
                </h2>
                
                <div class="btn-group">
                    <button class="btn btn-primary" onclick="refreshDocuments()">
                        <i class="fas fa-sync"></i> Refresh Data
                    </button>
                </div>
                
                <div id="documentStats">
                    <div class="loading">Memuat statistik dokumen...</div>
                </div>
                
                <div id="documentsTableContainer" style="margin-top: 30px;">
                    <div class="loading">Memuat data dokumen...</div>
                </div>
            </div>
        </div>

        <!-- Activities Section -->
        <div id="activities" class="content-section">
            <div class="section-card">
                <h2 class="section-title">
                    <i class="fas fa-history"></i>
                    Log Aktivitas Sistem
                </h2>
                
                <div class="stats-grid">
                    <div class="stat-card">
                        <div class="stat-icon">
                            <i class="fas fa-chart-line"></i>
                        </div>
                        <div class="stat-number"><?php echo number_format($recent_activities); ?></div>
                        <div class="stat-label">Aktivitas (7 hari)</div>
                    </div>
                    
                    <div class="stat-card">
                        <div class="stat-icon">
                            <i class="fas fa-clock"></i>
                        </div>
                        <div class="stat-number" id="todayActivities">0</div>
                        <div class="stat-label">Aktivitas Hari Ini</div>
                    </div>
                    
                    <div class="stat-card">
                        <div class="stat-icon">
                            <i class="fas fa-users"></i>
                        </div>
                        <div class="stat-number" id="activeUsers"><?php echo number_format($active_sessions); ?></div>
                        <div class="stat-label">Pengguna Aktif</div>
                    </div>
                </div>
                
                <div class="btn-group">
                    <button class="btn btn-primary" onclick="loadActivityLog()">
                        <i class="fas fa-refresh"></i> Muat Log Aktivitas
                    </button>
                </div>
                
                <div id="activityLogContainer">
                    <div class="loading">Klik "Muat Log Aktivitas" untuk melihat aktivitas sistem</div>
                </div>
            </div>
        </div>
    </div>

    <script>
        let currentSection = 'overview';
        
        // Navigation function
        function showSection(section) {
            // Hide all sections
            document.querySelectorAll('.content-section').forEach(s => {
                s.classList.remove('active');
            });
            
            // Remove active class from all tabs
            document.querySelectorAll('.nav-tab').forEach(tab => {
                tab.classList.remove('active');
            });
            
            // Show selected section
            document.getElementById(section).classList.add('active');
            
            // Add active class to clicked tab
            event.target.closest('.nav-tab').classList.add('active');
            
            currentSection = section;
            
            // Load section-specific data
            if (section === 'personnel') {
                loadPendingApprovals();
                loadPendingUpdates();
            } else if (section === 'documents') {
                setTimeout(() => {
                    loadDocumentStats();
                    loadDocuments();
                }, 100);
            } else if (section === 'users') {
                setTimeout(() => {
                    loadAllUsers();
                }, 100);
            } else if (section === 'activities') {
                setTimeout(() => {
                    loadActivityLog();
                }, 100);
            }
        }

        // Load pending approvals
        async function loadPendingApprovals() {
            try {
                const response = await fetch('../../api/admin/get-all-personnel.php');
                const data = await response.json();
                
                if (data.success) {
                    displayPendingApprovals(data.data.filter(p => p.status_data === 'pending'));
                }
            } catch (error) {
                console.error('Error loading pending approvals:', error);
                document.getElementById('pendingApprovals').innerHTML = '<div class="loading">Error memuat data</div>';
            }
        }

        function displayPendingApprovals(pendingData) {
            const container = document.getElementById('pendingApprovals');
            
            if (pendingData.length === 0) {
                container.innerHTML = '<div class="loading">Tidak ada data menunggu persetujuan</div>';
                return;
            }
            
            const html = `
                <h3 style="color: #2c3e50; margin-bottom: 20px;">
                    <i class="fas fa-clock" style="color: #ffd700; margin-right: 10px;"></i>
                    Data Menunggu Persetujuan (${pendingData.length})
                </h3>
                <div class="data-table-container">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>NRP</th>
                                <th>Nama</th>
                                <th>Pangkat</th>
                                <th>Matra</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            ${pendingData.map(person => `
                                <tr>
                                    <td>${person.nrp}</td>
                                    <td>${person.nama}</td>
                                    <td>${person.pangkat}</td>
                                    <td>${person.matra}</td>
                                    <td>
                                        <button class="btn btn-success" onclick="approvePersonnel(${person.id})" style="margin-right: 5px;">
                                            <i class="fas fa-check"></i> Setujui
                                        </button>
                                        <button class="btn btn-danger" onclick="rejectPersonnel(${person.id})">
                                            <i class="fas fa-times"></i> Tolak
                                        </button>
                                    </td>
                                </tr>
                            `).join('')}
                        </tbody>
                    </table>
                </div>
            `;
            
            container.innerHTML = html;
        }

        // Load pending updates
        async function loadPendingUpdates() {
            try {
                const response = await fetch('../../api/admin/get-dashboard-stats.php');
                const data = await response.json();
                
                if (data.success && data.data.pending_updates) {
                    displayPendingUpdates(data.data.pending_updates);
                } else {
                    document.getElementById('pendingUpdates').innerHTML = '<div class="loading">Tidak ada perubahan menunggu persetujuan</div>';
                }
            } catch (error) {
                console.error('Error loading pending updates:', error);
                document.getElementById('pendingUpdates').innerHTML = '<div class="loading">Error memuat data perubahan</div>';
            }
        }

        function displayPendingUpdates(updates) {
            const container = document.getElementById('pendingUpdates');
            
            if (!updates || updates.length === 0) {
                container.innerHTML = '<div class="loading">Tidak ada perubahan menunggu persetujuan</div>';
                return;
            }
            
            // Group updates by personnel
            const groupedUpdates = {};
            updates.forEach(update => {
                if (!groupedUpdates[update.personnel_id]) {
                    groupedUpdates[update.personnel_id] = {
                        personnel: update,
                        updates: []
                    };
                }
                groupedUpdates[update.personnel_id].updates.push(update);
            });
            
            const html = `
                <h3 style="color: #2c3e50; margin-bottom: 20px;">
                    <i class="fas fa-edit" style="color: #ffd700; margin-right: 10px;"></i>
                    Perubahan Data Menunggu Persetujuan (${Object.keys(groupedUpdates).length})
                </h3>
                ${Object.values(groupedUpdates).map(group => `
                    <div style="background: #f8f9fa; padding: 20px; border-radius: 10px; margin-bottom: 20px;">
                        <h4 style="margin-bottom: 15px;">${group.personnel.pangkat} ${group.personnel.nama}</h4>
                        <div style="margin-bottom: 15px;">
                            ${group.updates.map(update => `
                                <div style="padding: 10px; background: white; border-radius: 5px; margin-bottom: 10px;">
                                    <strong>${update.field_name}:</strong>
                                    <span style="color: #dc3545;">${update.old_value || 'kosong'}</span>
                                    <i class="fas fa-arrow-right" style="margin: 0 10px; color: #6c757d;"></i>
                                    <span style="color: #28a745;">${update.new_value}</span>
                                </div>
                            `).join('')}
                        </div>
                        <div class="btn-group">
                            <button class="btn btn-success" onclick="approveUpdates(${group.personnel.personnel_id})">
                                <i class="fas fa-check"></i> Setujui Semua
                            </button>
                            <button class="btn btn-danger" onclick="rejectUpdates(${group.personnel.personnel_id})">
                                <i class="fas fa-times"></i> Tolak Semua
                            </button>
                        </div>
                    </div>
                `).join('')}
            `;
            
            container.innerHTML = html;
        }

        // Users management
        async function loadAllUsers() {
            try {
                const response = await fetch('../../api/admin/get-all-users.php');
                const data = await response.json();
                
                if (data.success) {
                    displayUsersTable(data.data);
                } else {
                    showToast('Gagal memuat data pengguna: ' + data.message, 'error');
                }
            } catch (error) {
                console.error('Error loading users:', error);
                showToast('Terjadi kesalahan saat memuat data pengguna', 'error');
            }
        }

        function displayUsersTable(users) {
            const container = document.getElementById('usersTableContainer');
            
            if (!users || users.length === 0) {
                container.innerHTML = '<div class="loading">Tidak ada data pengguna</div>';
                return;
            }
            
            const tableHtml = `
                <div class="data-table-container">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Username</th>
                                <th>Nama Lengkap</th>
                                <th>Role</th>
                                <th>Status</th>
                                <th>Login Terakhir</th>
                            </tr>
                        </thead>
                        <tbody>
                            ${users.map(user => `
                                <tr>
                                    <td>${user.id}</td>
                                    <td>${user.username}</td>
                                    <td>${user.full_name || '-'}</td>
                                    <td>
                                        <span style="padding: 4px 12px; border-radius: 15px; font-size: 0.8rem; ${user.role === 'admin' ? 'background: #d4edda; color: #155724;' : 'background: #fff3cd; color: #856404;'}">
                                            ${user.role === 'admin' ? 'Administrator' : 'User'}
                                        </span>
                                    </td>
                                    <td>
                                        <span style="padding: 4px 12px; border-radius: 15px; font-size: 0.8rem; background: #d4edda; color: #155724;">
                                            Aktif
                                        </span>
                                    </td>
                                    <td>${user.last_login ? new Date(user.last_login).toLocaleString('id-ID') : 'Belum pernah'}</td>
                                </tr>
                            `).join('')}
                        </tbody>
                    </table>
                </div>
            `;
            
            container.innerHTML = tableHtml;
        }

        // Document management
        async function loadDocumentStats() {
            try {
                const response = await fetch('../../api/admin/get-document-stats.php');
                const data = await response.json();
                
                if (data.success) {
                    updateDocumentStatsDisplay(data.data);
                } else {
                    console.error('Error loading document stats:', data.message);
                }
            } catch (error) {
                console.error('Error loading document stats:', error);
            }
        }

        function updateDocumentStatsDisplay(stats) {
            const container = document.getElementById('documentStats');
            
            if (!stats.category_stats || stats.category_stats.length === 0) {
                container.innerHTML = `
                    <div class="stats-grid">
                        <div class="stat-card">
                            <div class="stat-icon"><i class="fas fa-folder-open"></i></div>
                            <div class="stat-number">0</div>
                            <div class="stat-label">Total Dokumen</div>
                        </div>
                    </div>
                `;
                return;
            }

            const html = `
                <div class="stats-grid">
                    ${stats.category_stats.map(category => `
                        <div class="stat-card">
                            <div class="stat-icon">
                                <i class="fas fa-${category.category === 'Identitas' ? 'id-card' : 
                                                  category.category === 'Pendidikan' ? 'graduation-cap' : 
                                                  category.category === 'Sertifikat' ? 'certificate' : 'folder'}"></i>
                            </div>
                            <div class="stat-number">${category.count}</div>
                            <div class="stat-label">${category.category}</div>
                        </div>
                    `).join('')}
                </div>
            `;

            container.innerHTML = html;
        }

        async function loadDocuments() {
            try {
                const response = await fetch('../../api/admin/get-documents.php?limit=10');
                const data = await response.json();
                
                if (data.success) {
                    updateDocumentsTable(data.data.documents);
                } else {
                    console.error('Error loading documents:', data.message);
                }
            } catch (error) {
                console.error('Error loading documents:', error);
            }
        }

        function updateDocumentsTable(documents) {
            const container = document.getElementById('documentsTableContainer');
            
            if (!documents || documents.length === 0) {
                container.innerHTML = '<div class="loading">Tidak ada dokumen ditemukan</div>';
                return;
            }

            const tableHtml = `
                <div class="data-table-container">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Personel</th>
                                <th>Jenis Dokumen</th>
                                <th>File</th>
                                <th>Ukuran</th>
                                <th>Tanggal Upload</th>
                            </tr>
                        </thead>
                        <tbody>
                            ${documents.map(doc => `
                                <tr>
                                    <td>
                                        <div>
                                            <strong>${doc.personnel_name}</strong><br>
                                            <small style="color: #6c757d;">${doc.personnel_nrp} • ${doc.personnel_rank}</small>
                                        </div>
                                    </td>
                                    <td>${doc.document_type_label}</td>
                                    <td>
                                        <div>
                                            <strong>${doc.file_name}</strong><br>
                                            <small style="color: #6c757d;">${doc.time_ago}</small>
                                        </div>
                                    </td>
                                    <td>${doc.file_size}</td>
                                    <td>${doc.uploaded_at_formatted}</td>
                                </tr>
                            `).join('')}
                        </tbody>
                    </table>
                </div>
            `;
            
            container.innerHTML = tableHtml;
        }

        // Activity log
        async function loadActivityLog() {
            try {
                const response = await fetch('../../api/admin/get-activity-log.php?limit=20');
                const data = await response.json();
                
                if (data.success) {
                    displayActivityLog(data.data);
                    if (data.meta && data.meta.today_activities) {
                        document.getElementById('todayActivities').textContent = data.meta.today_activities;
                    }
                } else {
                    showToast('Gagal memuat log aktivitas: ' + data.message, 'error');
                }
            } catch (error) {
                console.error('Error loading activity log:', error);
                showToast('Terjadi kesalahan saat memuat log aktivitas', 'error');
            }
        }

        function displayActivityLog(activities) {
            const container = document.getElementById('activityLogContainer');
            
            if (!activities || activities.length === 0) {
                container.innerHTML = '<div class="loading">Tidak ada log aktivitas</div>';
                return;
            }
            
            const tableHtml = `
                <div class="data-table-container">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Waktu</th>
                                <th>Pengguna</th>
                                <th>Aktivitas</th>
                                <th>Detail</th>
                            </tr>
                        </thead>
                        <tbody>
                            ${activities.map(activity => `
                                <tr>
                                    <td>
                                        <div>
                                            <strong>${activity.created_at_formatted}</strong><br>
                                            <small style="color: #6c757d;">${activity.time_ago}</small>
                                        </div>
                                    </td>
                                    <td>${activity.username || 'System'}</td>
                                    <td>
                                        <span style="padding: 4px 8px; border-radius: 10px; font-size: 0.8rem; background: #e3f2fd; color: #1565c0;">
                                            ${activity.activity_type}
                                        </span>
                                    </td>
                                    <td>${activity.description}</td>
                                </tr>
                            `).join('')}
                        </tbody>
                    </table>
                </div>
            `;
            
            container.innerHTML = tableHtml;
        }

        // Utility functions
        function showToast(message, type = 'info') {
            const toast = document.createElement('div');
            toast.style.cssText = `
                position: fixed;
                top: 20px;
                right: 20px;
                padding: 12px 20px;
                border-radius: 6px;
                color: white;
                font-weight: 500;
                z-index: 9999;
                background: ${type === 'success' ? '#28a745' : type === 'error' ? '#dc3545' : '#17a2b8'};
                box-shadow: 0 4px 12px rgba(0,0,0,0.2);
            `;
            toast.textContent = message;
            
            document.body.appendChild(toast);
            
            setTimeout(() => {
                document.body.removeChild(toast);
            }, 3000);
        }

        // Approval functions
        async function approvePersonnel(personnelId) {
            if (!confirm('Setujui data personel ini?')) return;
            
            try {
                const response = await fetch('../../api/admin/approve-personnel.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ 
                        personnel_id: personnelId, 
                        action: 'approve' 
                    })
                });
                
                const data = await response.json();
                if (data.success) {
                    showToast('Data personel berhasil disetujui', 'success');
                    loadPendingApprovals();
                } else {
                    showToast('Gagal menyetujui data: ' + data.message, 'error');
                }
            } catch (error) {
                console.error('Error approving personnel:', error);
                showToast('Terjadi kesalahan saat menyetujui data', 'error');
            }
        }

        async function approveUpdates(personnelId) {
            if (!confirm('Setujui semua perubahan data untuk personel ini?')) return;
            
            try {
                const response = await fetch('../../api/admin/approve-personnel.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ 
                        personnel_id: personnelId, 
                        action: 'approve',
                        type: 'update'
                    })
                });
                
                const data = await response.json();
                if (data.success) {
                    showToast('Perubahan data berhasil disetujui', 'success');
                    loadPendingUpdates();
                } else {
                    showToast('Gagal menyetujui perubahan: ' + data.message, 'error');
                }
            } catch (error) {
                console.error('Error approving updates:', error);
                showToast('Terjadi kesalahan saat menyetujui perubahan', 'error');
            }
        }

        function refreshDocuments() {
            loadDocumentStats();
            loadDocuments();
            showToast('Data dokumen telah diperbarui', 'success');
        }

        function showAddUserModal() {
            showToast('Fitur tambah pengguna akan segera tersedia', 'info');
        }

        // Initialize
        document.addEventListener('DOMContentLoaded', function() {
            // Load initial data
            loadPendingApprovals();
            loadPendingUpdates();
            
            // Auto-refresh every 30 seconds
            setInterval(() => {
                if (currentSection === 'overview' || currentSection === 'personnel') {
                    loadPendingApprovals();
                    loadPendingUpdates();
                } else if (currentSection === 'documents') {
                    loadDocumentStats();
                }
            }, 30000);
        });
    </script>
</body>
</html>
