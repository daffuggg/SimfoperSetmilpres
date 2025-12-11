<?php
session_start();
require_once '../../includes/auth.php';

// Require login dan user role
requireLogin('../../auth/login.php');
requireRole('user', '../../auth/login.php');

// Get user info for PHP fallback
$full_name = $_SESSION['full_name'] ?? $_SESSION['username'] ?? 'User';
$username = $_SESSION['username'] ?? 'user';
$initials = '';
if (!empty($full_name)) {
    $names = explode(' ', $full_name);
    $initials = strtoupper(substr($names[0], 0, 1) . (isset($names[1]) ? substr($names[1], 0, 1) : ''));
}
if (empty($initials)) {
    $initials = strtoupper(substr($username, 0, 1));
}

// Include the HTML content from the artifact above
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard User - Sistem Personel TNI-POLRI</title>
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
            box-shadow: 0 8px 20px rgba(0,0,0,0.2);
            border-color: #F9E076;
        }

        .logo img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            object-position: center;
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

        /* Right Section - User Profile Area */
        .user-profile-section {
            display: flex;
            align-items: center;
            gap: 20px;
            background: rgba(255,255,255,0.08);
            padding: 12px 20px;
            border-radius: 25px;
            -webkit-backdrop-filter: blur(10px);
            backdrop-filter: blur(10px);
            border: 1px solid rgba(255,255,255,0.1);
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
        }

        .user-avatar {
            width: 45px;
            height: 45px;
            background: linear-gradient(135deg, #28a745, #20c997);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-weight: 700;
            font-size: 1.2rem;
            box-shadow: 0 2px 8px rgba(0,0,0,0.2);
        }

        .user-details {
            display: flex;
            flex-direction: column;
            gap: 4px;
            min-width: 0;
        }

        .user-name {
            font-size: 0.95rem;
            font-weight: 600;
            color: white;
            margin: 0;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
            max-width: 180px;
        }

        .user-role {
            display: flex;
            align-items: center;
            gap: 6px;
        }

        .user-badge {
            background: linear-gradient(135deg, #28a745, #20c997);
            color: white;
            padding: 4px 12px;
            border-radius: 15px;
            font-size: 0.75rem;
            font-weight: 700;
            display: flex;
            align-items: center;
            gap: 4px;
            box-shadow: 0 2px 6px rgba(40, 167, 69, 0.4);
            transition: all 0.3s ease;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .user-badge:hover {
            transform: translateY(-1px);
            box-shadow: 0 4px 10px rgba(40, 167, 69, 0.5);
        }

        .user-badge i {
            font-size: 0.8rem;
        }

        .user-actions {
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .action-btn {
            background: rgba(212, 175, 55, 0.15);
            color: white;
            border: none;
            padding: 8px 12px;
            border-radius: 20px;
            cursor: pointer;
            transition: all 0.3s ease;
            text-decoration: none;
            display: flex;
            align-items: center;
            gap: 6px;
            font-size: 0.85rem;
            font-weight: 500;
            border: 1px solid rgba(212, 175, 55, 0.3);
        }

        .action-btn:hover {
            background: rgba(212, 175, 55, 0.3);
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(0,0,0,0.15);
            color: white;
            text-decoration: none;
        }

        .logout-btn {
            background: rgba(169, 0, 0, 0.8);
            border-color: rgba(169, 0, 0, 0.3);
        }

        .logout-btn:hover {
            background: rgba(169, 0, 0, 1);
            border-color: rgba(169, 0, 0, 0.5);
        }

        /* Enhanced Responsive Design */
        @media (max-width: 1024px) {
            .header-container {
                grid-template-columns: auto 1fr;
                gap: 20px;
            }
            
            .header-nav {
                display: none;
            }
            
            .user-profile-section {
                gap: 15px;
                padding: 10px 16px;
            }
        }

        @media (max-width: 768px) {
            .header-container {
                grid-template-columns: 1fr;
                gap: 15px;
                text-align: center;
                padding: 15px 20px;
            }
            
            .logo-section {
                justify-content: center;
            }
            
            .user-profile-section {
                justify-content: center;
                max-width: 100%;
            }
            
            .user-name {
                max-width: 140px;
            }
            
            .header-title {
                font-size: 1.3rem;
            }
            
            .system-subtitle {
                font-size: 0.8rem;
            }
        }

        @media (max-width: 480px) {
            .header-container {
                padding: 12px 15px;
            }
            
            .logo {
                width: 50px;
                height: 50px;
            }
            
            .header-title {
                font-size: 1.1rem;
            }
            
            .user-profile-section {
                flex-direction: column;
                gap: 10px;
                padding: 12px;
            }
            
            .user-details {
                text-align: center;
            }
            
            .user-actions {
                gap: 8px;
            }
            
            .action-btn {
                padding: 6px 10px;
                font-size: 0.8rem;
            }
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

        .status-pending {
            background: linear-gradient(135deg, #fff3cd, #ffeaa7);
            color: #856404;
        }

        .status-incomplete {
            background: linear-gradient(135deg, #f8d7da, #f5c6cb);
            color: #721c24;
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

        /* Quick Actions */
        .quick-actions {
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

        .action-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
            gap: 20px;
        }

        .action-card {
            background: linear-gradient(135deg, #ffffff 0%, #f8f9fa 100%);
            border-radius: 15px;
            padding: 25px;
            text-decoration: none;
            color: inherit;
            box-shadow: 0 6px 20px rgba(0, 0, 0, 0.08);
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            border: 2px solid transparent;
            position: relative;
            overflow: hidden;
        }

        .action-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: linear-gradient(135deg, rgba(255, 215, 0, 0.05), rgba(255, 193, 7, 0.05));
            opacity: 0;
            transition: opacity 0.3s ease;
        }

        .action-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 12px 35px rgba(255, 215, 0, 0.15);
            border-color: rgba(255, 215, 0, 0.3);
        }

        .action-card:hover::before {
            opacity: 1;
        }

        .action-icon {
            width: 60px;
            height: 60px;
            background: linear-gradient(135deg, #ffd700, #ffc107);
            border-radius: 15px;
            display: flex;
            align-items: center;
            justify-content: center;
            margin-bottom: 15px;
            color: white;
            font-size: 1.5rem;
        }

        .action-title {
            font-size: 1.1rem;
            font-weight: 700;
            margin-bottom: 8px;
            color: #2c3e50;
        }

        .action-description {
            color: #6c757d;
            font-size: 0.9rem;
            line-height: 1.5;
        }

        /* Recent Activity */
        .recent-activity {
            background: linear-gradient(135deg, #ffffff 0%, #f8f9fa 100%);
            border-radius: 20px;
            padding: 30px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.1);
        }

        .activity-item {
            display: flex;
            align-items: center;
            gap: 15px;
            padding: 15px 0;
            border-bottom: 1px solid #e9ecef;
        }

        .activity-item:last-child {
            border-bottom: none;
        }

        .activity-icon {
            width: 40px;
            height: 40px;
            background: linear-gradient(135deg, #ffd700, #ffc107);
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 1rem;
        }

        .activity-content {
            flex: 1;
        }

        .activity-title {
            font-weight: 600;
            color: #2c3e50;
            margin-bottom: 3px;
        }

        .activity-time {
            font-size: 0.8rem;
            color: #6c757d;
        }

        /* Responsive Design */
        @media (max-width: 768px) {
            .header-container {
                flex-direction: column;
                gap: 15px;
                text-align: center;
            }

            .stats-grid {
                grid-template-columns: 1fr;
            }

            .action-grid {
                grid-template-columns: 1fr;
            }

            .welcome-title {
                font-size: 1.5rem;
            }

            .main-container {
                padding: 0 15px;
            }

            .profile-status {
                justify-content: center;
            }
        }

        /* Loading Animation */
        .loading {
            display: inline-block;
            width: 20px;
            height: 20px;
            border: 2px solid rgba(255, 215, 0, 0.3);
            border-radius: 50%;
            border-top-color: #ffd700;
            animation: spin 1s ease-in-out infinite;
        }

        @keyframes spin {
            to { transform: rotate(360deg); }
        }

        /* Notification Badge */
        .notification-badge {
            position: absolute;
            top: -5px;
            right: -5px;
            background: #dc3545;
            color: white;
            border-radius: 50%;
            width: 20px;
            height: 20px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 0.7rem;
            font-weight: bold;
        }
    </style>
</head>
<body>
    <!-- Enhanced Professional Header -->
    <header class="header">
        <div class="header-container">
            <!-- Left Section: Logo & System Info -->
            <div class="logo-section">
                <div class="logo">
                    <img src="../../assets/images/logofix.jpg" 
                         alt="Logo TNI-POLRI" 
                         id="headerLogo"
                         onerror="this.style.display='none'; this.nextElementSibling.style.display='flex';">
                    <i class="fas fa-shield-alt" style="display: none;"></i>
                </div>
                <div class="system-info">
                    <h1 class="header-title">User Dashboard</h1>
                    <p class="system-subtitle">Sistem Personel TNI-POLRI</p>
                </div>
            </div>

            <!-- Center Section: Navigation -->
            <div class="header-nav">
                <span class="breadcrumb">
                    <i class="fas fa-home" style="margin-right: 5px;"></i>
                    Dashboard
                </span>
            </div>

            <!-- Right Section: User Profile Area -->
            <div class="user-profile-section">
                <div class="user-avatar" id="userAvatar"><?php echo $initials; ?></div>
                
                <div class="user-details">
                    <div class="user-name" id="userName"><?php echo htmlspecialchars($full_name); ?></div>
                    <div class="user-role">
                        <div class="user-badge">
                            <i class="fas fa-user"></i>
                            <span>User</span>
                        </div>
                    </div>
                </div>

                <div class="user-actions">
                    <a href="#" class="action-btn" title="Settings">
                        <i class="fas fa-cog"></i>
                    </a>
                    <a href="../../auth/logout.php" class="action-btn logout-btn" title="Logout">
                        <i class="fas fa-sign-out-alt"></i>
                        <span>Keluar</span>
                    </a>
                </div>
            </div>
        </div>
    </header>

    <!-- Main Content -->
    <main class="main-container">
        <!-- Welcome Card -->
        <div class="welcome-card">
            <h1 class="welcome-title">Selamat Datang Kembali!</h1>
            <p class="welcome-subtitle">Kelola data personel Anda dengan mudah dan efisien</p>
            <div class="profile-status">
                <div class="status-badge status-complete">
                    <i class="fas fa-check-circle"></i>
                </div>
                <div class="status-badge status-pending">
                    <i class="fas fa-clock"></i>
                </div>
            </div>
        </div>

        <!-- Statistics -->
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-icon">
                    <i class="fas fa-users"></i>
                </div>
                <div class="stat-number" id="totalPersonnel">
                    <div class="loading"></div>
                </div>
                <div class="stat-label">Total Personel</div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon">
                    <i class="fas fa-user-shield"></i>
                </div>
                <div class="stat-number" id="totalTNI">
                    <div class="loading"></div>
                </div>
                <div class="stat-label">Total TNI</div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon">
                    <i class="fas fa-user-tie"></i>
                </div>
                <div class="stat-number" id="totalPOLRI">
                    <div class="loading"></div>
                </div>
                <div class="stat-label">Total POLRI</div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon">
                    <i class="fas fa-user-check"></i>
                </div>
                <div class="stat-number" id="totalActive">
                    <div class="loading"></div>
                </div>
                <div class="stat-label">Personel Aktif</div>
            </div>
        </div>

        <!-- Quick Actions -->
        <div class="quick-actions">
            <h2 class="section-title">
                <i class="fas fa-bolt"></i>
                Menu Utama
            </h2>
            <div class="action-grid">
                <a href="profile.php" class="action-card">
                    <div class="action-icon">
                        <i class="fas fa-user-edit"></i>
                    </div>
                    <div class="action-title">Data Pribadi</div>
                    <div class="action-description">
                        Kelola dan perbarui informasi data pribadi Anda
                    </div>
                </a>
                
                <a href="document.php" class="action-card">
                    <div class="action-icon">
                        <i class="fas fa-file-upload"></i>
                    </div>
                    <div class="action-title">Upload Dokumen</div>
                    <div class="action-description">
                        Upload dan kelola dokumen persyaratan Anda
                    </div>
                </a>
                
                <a href="search.php" class="action-card">
                    <div class="action-icon">
                        <i class="fas fa-search"></i>
                    </div>
                    <div class="action-title">Cari Personel</div>
                    <div class="action-description">
                        Cari informasi personel lain dalam sistem
                    </div>
                </a>
                
                <a href="profile.php#history" class="action-card">
                    <div class="action-icon">
                        <i class="fas fa-history"></i>
                    </div>
                    <div class="action-title">Riwayat Perubahan</div>
                    <div class="action-description">
                        Lihat riwayat perubahan data dan status approval
                    </div>
                </a>
            </div>
        </div>

        <!-- Recent Activity -->
        <div class="recent-activity">
            <h2 class="section-title">
                <i class="fas fa-clock"></i>
                Aktivitas Terbaru
            </h2>
            <div id="recentActivities">
                <div class="activity-item">
                    <div class="activity-icon">
                        <i class="fas fa-upload"></i>
                    </div>
                    <div class="activity-content">
                        <div class="activity-title">Dokumen KTP berhasil diupload</div>
                        <div class="activity-time">2 jam yang lalu</div>
                    </div>
                </div>
                
                <div class="activity-item">
                    <div class="activity-icon">
                        <i class="fas fa-edit"></i>
                    </div>
                    <div class="activity-content">
                        <div class="activity-title">Data jabatan diperbarui</div>
                        <div class="activity-time">1 hari yang lalu</div>
                    </div>
                </div>
                
                <div class="activity-item">
                    <div class="activity-icon">
                        <i class="fas fa-check"></i>
                    </div>
                    <div class="activity-content">
                        <div class="activity-title">Perubahan data disetujui admin</div>
                        <div class="activity-time">3 hari yang lalu</div>
                    </div>
                </div>
            </div>
        </div>
    </main>

    <script>
        // Initialize dashboard
        document.addEventListener('DOMContentLoaded', function() {
            loadUserInfo();
            loadStatistics();
            loadRecentActivities();
            
            // Set up auto-refresh for real-time updates every 30 seconds
            setInterval(() => {
                loadStatistics();
                loadRecentActivities();
                console.log('🔄 Auto-refresh: Statistics and activities updated');
            }, 30000);
            
            console.log('✅ Dashboard initialized with real-time updates (30s interval)');
        });

        // Load user information (enhance with API if available)
        function loadUserInfo() {
            fetch('../../api/user/get-user-info.php')
                .then(response => response.json())
                .then(data => {
                    console.log('User info response:', data); // Debug log
                    if (data.success && data.user) {
                        // Only update if we get better data from API
                        const apiName = data.user.full_name || data.user.username;
                        if (apiName && apiName !== 'Loading...') {
                            document.getElementById('userName').textContent = apiName;
                            
                            // Set user avatar initials
                            const names = apiName.split(' ');
                            const initials = names.map(n => n[0]).join('').substr(0, 2).toUpperCase();
                            if (initials) {
                                document.getElementById('userAvatar').textContent = initials;
                            }
                        }
                    } else {
                        console.error('API Error:', data.message);
                        // Don't overwrite PHP fallback data unless it's a loading state
                        const currentName = document.getElementById('userName').textContent;
                        if (currentName === 'Loading...') {
                            // Redirect to login if not authenticated
                            if (data.message && data.message.includes('authenticated')) {
                                window.location.href = '../../auth/login.php';
                                return;
                            }
                            document.getElementById('userName').textContent = 'Error loading name';
                        }
                    }
                })
                .catch(error => {
                    console.error('Error loading user info:', error);
                    // Don't overwrite PHP fallback data unless it's a loading state
                    const currentName = document.getElementById('userName').textContent;
                    if (currentName === 'Loading...') {
                        document.getElementById('userName').textContent = 'Connection Error';
                    }
                    // Note: We keep PHP fallback data if API fails
                });
        }

        // Load statistics
        function loadStatistics() {
            fetch('../../api/user/get-statistics.php')
                .then(response => response.json())
                .then(data => {
                    console.log('Statistics response:', data); // Debug log
                    if (data.success && data.data && data.data.stats) {
                        const stats = data.data.stats;
                        animateNumber('totalPersonnel', parseInt(stats.total_personnel) || 0);
                        animateNumber('totalTNI', parseInt(stats.total_tni) || 0);
                        animateNumber('totalPOLRI', parseInt(stats.total_polri) || 0);
                        animateNumber('totalActive', parseInt(stats.total_active) || 0);
                    } else {
                        console.error('Statistics API Error:', data.message);
                        // Show 0 if error
                        ['totalPersonnel', 'totalTNI', 'totalPOLRI', 'totalActive'].forEach(id => {
                            document.getElementById(id).innerHTML = '0';
                        });
                    }
                })
                .catch(error => {
                    console.error('Error loading statistics:', error);
                    // Show 0 if error
                    ['totalPersonnel', 'totalTNI', 'totalPOLRI', 'totalActive'].forEach(id => {
                        document.getElementById(id).innerHTML = '0';
                    });
                });
        }

        // Animate numbers
        function animateNumber(elementId, target) {
            const element = document.getElementById(elementId);
            const duration = 1500;
            const steps = 30;
            const increment = target / steps;
            let current = 0;
            let step = 0;

            const timer = setInterval(() => {
                current += increment;
                step++;
                
                if (step >= steps) {
                    current = target;
                    clearInterval(timer);
                }
                
                element.textContent = Math.floor(current).toLocaleString('id-ID');
            }, duration / steps);
        }

        // Load recent activities
        function loadRecentActivities() {
            fetch('../../api/user/get-recent-activities.php')
                .then(response => response.json())
                .then(data => {
                    console.log('Activities response:', data); // Debug log
                    if (data.success && data.activities.length > 0) {
                        const container = document.getElementById('recentActivities');
                        container.innerHTML = data.activities.map(activity => `
                            <div class="activity-item">
                                <div class="activity-icon">
                                    <i class="fas ${getActivityIcon(activity.action)}"></i>
                                </div>
                                <div class="activity-content">
                                    <div class="activity-title">${activity.description}</div>
                                    <div class="activity-time">${formatTimeAgo(activity.created_at)}</div>
                                </div>
                            </div>
                        `).join('');
                    }
                })
                .catch(error => {
                    console.error('Error loading activities:', error);
                });
        }

        // Get activity icon based on action type
        function getActivityIcon(action) {
            const icons = {
                'LOGIN': 'fa-sign-in-alt',
                'UPDATE': 'fa-edit',
                'UPLOAD': 'fa-upload',
                'APPROVED': 'fa-check',
                'REJECTED': 'fa-times'
            };
            return icons[action] || 'fa-info-circle';
        }

        // Format time ago
        function formatTimeAgo(dateString) {
            const now = new Date();
            const date = new Date(dateString);
            const diffTime = Math.abs(now - date);
            const diffDays = Math.floor(diffTime / (1000 * 60 * 60 * 24));
            const diffHours = Math.floor(diffTime / (1000 * 60 * 60));
            const diffMinutes = Math.floor(diffTime / (1000 * 60));

            if (diffDays > 0) {
                return `${diffDays} hari yang lalu`;
            } else if (diffHours > 0) {
                return `${diffHours} jam yang lalu`;
            } else if (diffMinutes > 0) {
                return `${diffMinutes} menit yang lalu`;
            } else {
                return 'Baru saja';
            }
        }

        // Add ripple effect to cards
        document.querySelectorAll('.action-card, .stat-card').forEach(card => {
            card.addEventListener('click', function(e) {
                const ripple = document.createElement('span');
                const rect = this.getBoundingClientRect();
                const size = Math.max(rect.width, rect.height);
                const x = e.clientX - rect.left - size / 2;
                const y = e.clientY - rect.top - size / 2;
                
                ripple.style.cssText = `
                    position: absolute;
                    border-radius: 50%;
                    background: rgba(255, 215, 0, 0.3);
                    width: ${size}px;
                    height: ${size}px;
                    left: ${x}px;
                    top: ${y}px;
                    transform: scale(0);
                    animation: ripple 0.6s linear;
                    pointer-events: none;
                `;
                
                this.style.position = 'relative';
                this.style.overflow = 'hidden';
                this.appendChild(ripple);
                
                setTimeout(() => {
                    if (ripple.parentNode) {
                        ripple.parentNode.removeChild(ripple);
                    }
                }, 600);
            });
        });

        // Add ripple animation styles
        const style = document.createElement('style');
        style.textContent = `
            @keyframes ripple {
                to {
                    transform: scale(2);
                    opacity: 0;
                }
            }
        `;
        document.head.appendChild(style);
    </script>
</body>
</html>
