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
            background: #f8f9fa;
            min-height: 100vh;
            color: #333;
        }

        /* Header Styles - Enhanced Professional Layout */
        .header {
            background: linear-gradient(135deg, #1e3c72 0%, #2a5298 100%);
            color: white;
            padding: 0;
            box-shadow: 0 4px 20px rgba(0,0,0,0.15);
            border-bottom: 2px solid rgba(255,255,255,0.1);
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

        .header-content {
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
            padding: 8px;
            border-radius: 50%;
            box-shadow: 0 4px 12px rgba(0,0,0,0.2);
            transition: transform 0.3s ease;
        }

        .logo:hover {
            transform: scale(1.05);
        }

        .system-info {
            display: flex;
            flex-direction: column;
            gap: 2px;
        }

        .system-title {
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

        /* Center Section - Navigation breadcrumb (optional) */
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
            backdrop-filter: blur(10px);
            border: 1px solid rgba(255,255,255,0.1);
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
        }

        .user-avatar {
            width: 45px;
            height: 45px;
            background: linear-gradient(135deg, #ffd700, #ff8c00);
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

        .admin-badge {
            background: linear-gradient(135deg, #ffd700, #ffb300);
            color: #2c3e50;
            padding: 4px 12px;
            border-radius: 15px;
            font-size: 0.75rem;
            font-weight: 700;
            display: flex;
            align-items: center;
            gap: 4px;
            box-shadow: 0 2px 6px rgba(255, 215, 0, 0.4);
            transition: all 0.3s ease;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .admin-badge:hover {
            transform: translateY(-1px);
            box-shadow: 0 4px 10px rgba(255, 215, 0, 0.5);
        }

        .admin-badge i {
            font-size: 0.8rem;
        }

        .user-actions {
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .action-btn {
            background: rgba(255, 255, 255, 0.1);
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
            border: 1px solid rgba(255,255,255,0.15);
        }

        .action-btn:hover {
            background: rgba(255, 255, 255, 0.2);
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(0,0,0,0.15);
            color: white;
            text-decoration: none;
        }

        .logout-btn {
            background: rgba(220, 53, 69, 0.8);
            border-color: rgba(220, 53, 69, 0.3);
        }

        .logout-btn:hover {
            background: rgba(220, 53, 69, 1);
            border-color: rgba(220, 53, 69, 0.5);
        }

        /* Enhanced Responsive Design */
        @media (max-width: 1024px) {
            .header-content {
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
            .header-content {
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
            
            .system-title {
                font-size: 1.3rem;
            }
            
            .system-subtitle {
                font-size: 0.8rem;
            }
        }

        @media (max-width: 480px) {
            .header-content {
                padding: 12px 15px;
            }
            
            .logo {
                width: 50px;
                height: 50px;
            }
            
            .system-title {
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

        /* Personnel Management Styles */
        .search-container {
            background: white;
            border-radius: 15px;
            padding: 25px;
            margin-bottom: 30px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
            border: 1px solid #e3e6f0;
        }

        .search-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
            margin-bottom: 20px;
        }

        .form-group {
            display: flex;
            flex-direction: column;
        }

        .form-group label {
            font-weight: 600;
            color: #495057;
            margin-bottom: 8px;
            font-size: 0.9rem;
        }

        .form-group input,
        .form-group select {
            padding: 12px 15px;
            border: 2px solid #e3e6f0;
            border-radius: 10px;
            font-size: 0.9rem;
            transition: all 0.3s ease;
            background: white;
        }

        .form-group input:focus,
        .form-group select:focus {
            outline: none;
            border-color: #007bff;
            box-shadow: 0 0 0 3px rgba(0,123,255,0.1);
        }

        .results-section {
            background: white;
            border-radius: 15px;
            padding: 25px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
            border: 1px solid #e3e6f0;
        }

        .results-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 25px;
            padding-bottom: 15px;
            border-bottom: 2px solid #e3e6f0;
        }

        .results-header h3 {
            color: #2c3e50;
            margin: 0;
            font-size: 1.3rem;
        }

        .result-count {
            background: #e7f3ff;
            color: #0066cc;
            padding: 8px 15px;
            border-radius: 20px;
            font-size: 0.9rem;
            font-weight: 600;
        }

        .personnel-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(320px, 1fr));
            gap: 20px;
        }

        .personnel-card {
            background: white;
            border: 2px solid #e3e6f0;
            border-radius: 15px;
            padding: 20px;
            transition: all 0.3s ease;
            position: relative;
            overflow: hidden;
        }

        .personnel-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 30px rgba(0,0,0,0.15);
            border-color: #007bff;
        }

        .personnel-header {
            display: flex;
            align-items: center;
            gap: 15px;
            margin-bottom: 15px;
        }

        .personnel-photo {
            width: 60px;
            height: 60px;
            border-radius: 50%;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-weight: 700;
            font-size: 1.2rem;
            box-shadow: 0 4px 15px rgba(0,0,0,0.2);
        }

        .personnel-photo img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            border-radius: 50%;
        }

        .personnel-info h4 {
            margin: 0 0 5px 0;
            color: #2c3e50;
            font-size: 1.1rem;
            font-weight: 700;
        }

        .personnel-nrp {
            color: #6c757d;
            font-size: 0.9rem;
            font-weight: 600;
        }

        .personnel-details {
            margin-bottom: 20px;
        }

        .personnel-detail-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 8px 0;
            border-bottom: 1px solid #f1f3f4;
        }

        .personnel-detail-item:last-child {
            border-bottom: none;
        }

        .detail-label {
            color: #6c757d;
            font-size: 0.85rem;
            font-weight: 600;
        }

        .detail-value {
            color: #2c3e50;
            font-size: 0.9rem;
            font-weight: 500;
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
        .personnel-detail-item.jabatan-item {
            flex-direction: column;
            align-items: flex-start;
            gap: 5px;
        }

        .personnel-detail-item.jabatan-item .detail-label {
            margin-bottom: 2px;
        }

        .btn-detail {
            width: 100%;
            background: linear-gradient(135deg, #007bff, #0056b3);
            color: white;
            border: none;
            padding: 12px 20px;
            border-radius: 10px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
        }

        .btn-detail:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(0,123,255,0.3);
        }

        .no-results {
            text-align: center;
            padding: 60px 20px;
            color: #6c757d;
        }

        .no-results i {
            font-size: 3rem;
            margin-bottom: 15px;
            opacity: 0.5;
        }

        .no-results p {
            font-size: 1.1rem;
            margin: 0;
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
    <!-- Enhanced Professional Header -->
    <div class="header">
        <div class="header-content">
            <!-- Left Section: Logo & System Info -->
            <div class="logo-section">
                <img src="../../assets/images/logo-tni-polri.png" 
                     alt="Logo TNI-POLRI" 
                     class="logo"
                     onerror="this.style.display='none'; this.nextElementSibling.style.display='flex';">
                <div class="logo-fallback" style="display:none; width:60px; height:60px; background:#fff; border-radius:50%; align-items:center; justify-content:center; box-shadow:0 4px 12px rgba(0,0,0,0.2);">
                    <i class="fas fa-shield-alt" style="color:#1e3c72; font-size:26px;"></i>
                </div>
                <div class="system-info">
                    <h1 class="system-title">Admin Dashboard</h1>
                    <p class="system-subtitle">Sistem Personel TNI-POLRI</p>
                </div>
            </div>

            <!-- Center Section: Optional Navigation -->
            <div class="header-nav">
                <span class="breadcrumb">
                    <i class="fas fa-home" style="margin-right: 5px;"></i>
                    Dashboard
                </span>
            </div>

            <!-- Right Section: User Profile Area -->
            <div class="user-profile-section">
                <div class="user-avatar">
                    <?php echo strtoupper(substr($full_name, 0, 1)); ?>
                </div>
                
                <div class="user-details">
                    <div class="user-name"><?php echo htmlspecialchars($full_name); ?></div>
                    <div class="user-role">
                        <div class="admin-badge">
                            <i class="fas fa-crown"></i>
                            <span>Admin</span>
                        </div>
                    </div>
                </div>

                <div class="user-actions">
                    <a href="#" class="action-btn" title="Settings">
                        <i class="fas fa-cog"></i>
                    </a>
                    <a href="../../auth/logout.php" class="action-btn logout-btn" title="Logout">
                        <i class="fas fa-sign-out-alt"></i>
                        <span>Logout</span>
                    </a>
                </div>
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
            <div class="nav-tab active" onclick="showSection('overview', this)">
                <i class="fas fa-chart-pie"></i>
                <span>Statistik Umum</span>
            </div>
            <div class="nav-tab" onclick="showSection('personnel', this)">
                <i class="fas fa-users"></i>
                <span>Data Approval</span>
            </div>
            <div class="nav-tab" onclick="showSection('users', this)">
                <i class="fas fa-user-cog"></i>
                <span>Manajemen Pengguna</span>
            </div>
            <div class="nav-tab" onclick="showSection('personnel-management', this)">
                <i class="fas fa-users"></i>
                <span>Manajemen Personil</span>
            </div>
            <div class="nav-tab" onclick="showSection('activities', this)">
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
                    Data Approval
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

        <!-- Personnel Management Section -->
        <div id="personnel-management" class="content-section">
            <div class="section-card">
                <h2 class="section-title">
                    <i class="fas fa-users"></i>
                    Manajemen Personil
                </h2>
                
                <!-- Search Form -->
                <div class="search-container">
                    <form id="personnelSearchForm" class="search-form">
                        <div class="search-grid">
                            <div class="form-group">
                                <label for="searchNama">Nama Personel</label>
                                <input type="text" id="searchNama" name="nama" placeholder="Masukkan nama personel...">
                            </div>
                            
                            <div class="form-group">
                                <label for="searchNrp">NRP</label>
                                <input type="text" id="searchNrp" name="nrp" placeholder="Masukkan NRP...">
                            </div>
                            
                            <div class="form-group">
                                <label for="searchPangkat">Pangkat</label>
                                <select id="searchPangkat" name="pangkat">
                                    <option value="">Semua Pangkat</option>
                                    <option value="Letda">Letda</option>
                                    <option value="Lettu">Lettu</option>
                                    <option value="Kapten">Kapten</option>
                                    <option value="Mayor">Mayor</option>
                                    <option value="Letkol">Letkol</option>
                                    <option value="Kolonel">Kolonel</option>
                                    <option value="Brigadir">Brigadir</option>
                                    <option value="AKP">AKP</option>
                                    <option value="Kompol">Kompol</option>
                                    <option value="AKBP">AKBP</option>
                                </select>
                            </div>
                            
                            <div class="form-group">
                                <label for="searchKesatuan">Matra</label>
                                <select id="searchKesatuan" name="kesatuan">
                                    <option value="">Semua Matra</option>
                                    <option value="TNI AD">TNI AD</option>
                                    <option value="TNI AL">TNI AL</option>
                                    <option value="TNI AU">TNI AU</option>
                                    <option value="POLRI">POLRI</option>
                                </select>
                            </div>
                        </div>
                        
                        <div class="btn-group">
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-search"></i> Cari Personel
                            </button>
                            <button type="button" class="btn btn-secondary" onclick="clearPersonnelSearch()">
                                <i class="fas fa-times"></i> Reset
                            </button>
                        </div>
                    </form>
                </div>
                
                <!-- Results Section -->
                <div id="personnelResults" class="results-section">
                    <div class="results-header">
                        <h3>Hasil Pencarian</h3>
                        <span id="resultCount" class="result-count">0 personel ditemukan</span>
                    </div>
                    
                    <div id="personnelGrid" class="personnel-grid">
                        <div class="no-results">
                            <i class="fas fa-search"></i>
                            <p>Gunakan form di atas untuk mencari personel</p>
                        </div>
                    </div>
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
        function showSection(section, clickedElement) {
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
            if (clickedElement) {
                clickedElement.classList.add('active');
            } else {
                // Fallback: find the tab by section name
                const navTab = document.querySelector(`[onclick*="${section}"]`);
                if (navTab) navTab.classList.add('active');
            }
            
            currentSection = section;
            
            // Load section-specific data
            if (section === 'personnel') {
                loadPendingApprovals();
                loadPendingUpdates();
            } else if (section === 'personnel-management') {
                // Personnel management section - no auto-load, wait for search
                console.log('Personnel management section loaded');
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
                
                if (data.success && data.data && data.data.personnel) {
                    displayPendingApprovals(data.data.personnel.filter(p => p.status_data === 'pending'));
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
                
                if (data.success && data.data && data.data.pending_updates) {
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
                        personnel: {
                            nama: update.nama || 'N/A',
                            pangkat: update.pangkat || 'N/A',
                            nrp: update.nrp || 'N/A'
                        },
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
                        <h4 style="margin-bottom: 15px;">${group.personnel.pangkat} ${group.personnel.nama} (${group.personnel.nrp})</h4>
                        <div style="margin-bottom: 15px;">
                            ${group.updates.map(update => `
                                <div style="padding: 10px; background: white; border-radius: 5px; margin-bottom: 10px;">
                                    <strong>${update.field_name || 'N/A'}:</strong>
                                    <span style="color: #dc3545;">${update.old_value || 'kosong'}</span>
                                    <i class="fas fa-arrow-right" style="margin: 0 10px; color: #6c757d;"></i>
                                    <span style="color: #28a745;">${update.new_value || 'N/A'}</span>
                                    <br><small style="color: #6c757d;">Diajukan: ${new Date(update.created_at).toLocaleString('id-ID')}</small>
                                </div>
                            `).join('')}
                        </div>
                        <div class="btn-group">
                            <button class="btn btn-success" onclick="approveUpdates(${group.updates[0].personnel_id})">
                                <i class="fas fa-check"></i> Setujui Semua
                            </button>
                            <button class="btn btn-danger" onclick="rejectUpdates(${group.updates[0].personnel_id})">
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
                const response = await fetch('../../api/admin/manage-updates.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ 
                        personnel_id: personnelId, 
                        action: 'approve'
                    })
                });
                
                const data = await response.json();
                if (data.success) {
                    showToast('Perubahan data berhasil disetujui', 'success');
                    loadPendingUpdates();
                    updateStatistics(); // Refresh statistics
                } else {
                    showToast('Gagal menyetujui perubahan: ' + data.message, 'error');
                }
            } catch (error) {
                console.error('Error approving updates:', error);
                showToast('Terjadi kesalahan saat menyetujui perubahan', 'error');
            }
        }

        async function rejectUpdates(personnelId) {
            if (!confirm('Tolak semua perubahan data untuk personel ini?')) return;
            
            try {
                const response = await fetch('../../api/admin/manage-updates.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ 
                        personnel_id: personnelId, 
                        action: 'reject'
                    })
                });
                
                const data = await response.json();
                if (data.success) {
                    showToast('Perubahan data telah ditolak', 'success');
                    loadPendingUpdates();
                    updateStatistics(); // Refresh statistics
                } else {
                    showToast('Gagal menolak perubahan: ' + data.message, 'error');
                }
            } catch (error) {
                console.error('Error rejecting updates:', error);
                showToast('Terjadi kesalahan saat menolak perubahan', 'error');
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

        // Personnel Management Functions
        document.getElementById('personnelSearchForm').addEventListener('submit', function(e) {
            e.preventDefault();
            searchPersonnel();
        });

        async function searchPersonnel() {
            const formData = new FormData(document.getElementById('personnelSearchForm'));
            const searchParams = new URLSearchParams();
            
            // Add form data to search params
            for (let [key, value] of formData.entries()) {
                if (value.trim() !== '') {
                    searchParams.append(key, value);
                }
            }

            try {
                const response = await fetch(`../../api/user/search-personnel.php?${searchParams}`);
                const data = await response.json();
                
                console.log('Search response:', data); // Debug log
                
                if (data.success) {
                    // Handle different response structures
                    let personnelData = data.data;
                    if (!personnelData && data.personnel) {
                        personnelData = data.personnel;
                    }
                    if (!Array.isArray(personnelData)) {
                        personnelData = [];
                    }
                    displayPersonnelResults(personnelData);
                } else {
                    showToast('Error: ' + (data.message || 'Unknown error'), 'error');
                    displayPersonnelResults([]);
                }
            } catch (error) {
                console.error('Error searching personnel:', error);
                showToast('Terjadi kesalahan saat mencari personel', 'error');
                displayPersonnelResults([]);
            }
        }

        function displayPersonnelResults(personnel) {
            const grid = document.getElementById('personnelGrid');
            const countElement = document.getElementById('resultCount');
            
            // Validate personnel data
            if (!personnel || !Array.isArray(personnel)) {
                console.error('Invalid personnel data:', personnel);
                personnel = [];
            }
            
            countElement.textContent = `${personnel.length} personel ditemukan`;
            
            if (personnel.length === 0) {
                grid.innerHTML = `
                    <div class="no-results">
                        <i class="fas fa-search"></i>
                        <p>Tidak ada personel ditemukan dengan kriteria tersebut</p>
                    </div>
                `;
                return;
            }

            const html = personnel.map(person => {
                // Generate initials for avatar
                const name = person.nama || 'Unknown';
                const words = name.split(' ');
                const initials = words.length >= 2 
                    ? words[0].charAt(0) + words[1].charAt(0)
                    : name.substr(0, 2);

                return `
                    <div class="personnel-card">
                        <div class="personnel-header">
                            <div class="personnel-photo">
                                ${person.foto ? 
                                    `<img src="../../assets/uploads/photos/${person.foto}" alt="${person.nama}" onerror="this.style.display='none'; this.parentElement.innerHTML='${initials.toUpperCase()}';">` :
                                    initials.toUpperCase()
                                }
                            </div>
                            <div class="personnel-info">
                                <h4>${person.nama}</h4>
                                <div class="personnel-nrp">NRP: ${person.nrp}</div>
                            </div>
                        </div>
                        
                        <div class="personnel-details">
                            <div class="personnel-detail-item">
                                <span class="detail-label">Pangkat:</span>
                                <span class="detail-value">${person.pangkat || '-'}</span>
                            </div>
                            <div class="personnel-detail-item">
                                <span class="detail-label">Matra:</span>
                                <span class="detail-value">${person.matra || '-'}</span>
                            </div>
                            <div class="personnel-detail-item jabatan-item">
                                <span class="detail-label">Jabatan:</span>
                                <span class="detail-value jabatan-text">${person.jabatan_setneg || person.jabatan_satuan || '-'}</span>
                            </div>
                            <div class="personnel-detail-item">
                                <span class="detail-label">Status:</span>
                                <span class="detail-value">${person.status_kepegawaian || 'Aktif'}</span>
                            </div>
                        </div>
                        
                        <button class="btn-detail" onclick="viewPersonnelDetail(${person.id})">
                            <i class="fas fa-eye"></i>
                            Lihat Detail
                        </button>
                    </div>
                `;
            }).join('');
            
            grid.innerHTML = html;
        }

        function clearPersonnelSearch() {
            document.getElementById('personnelSearchForm').reset();
            document.getElementById('personnelGrid').innerHTML = `
                <div class="no-results">
                    <i class="fas fa-search"></i>
                    <p>Gunakan form di atas untuk mencari personel</p>
                </div>
            `;
            document.getElementById('resultCount').textContent = '0 personel ditemukan';
        }

        function viewPersonnelDetail(personnelId) {
            // Open personnel detail in new window/tab
            window.open(`personnel-detail.php?id=${personnelId}`, '_blank');
        }

        // Initialize
        document.addEventListener('DOMContentLoaded', function() {
            // Load initial data
            loadPendingApprovals();
            loadPendingUpdates();
            loadStatisticsCards();
            
            // Auto-refresh every 30 seconds
            setInterval(() => {
                if (currentSection === 'overview' || currentSection === 'personnel') {
                    loadPendingApprovals();
                    loadPendingUpdates();
                    loadStatisticsCards();
                } else if (currentSection === 'documents') {
                    loadDocumentStats();
                }
            }, 30000);
        });

        // Load and update statistics cards
        async function loadStatisticsCards() {
            try {
                const response = await fetch('../../api/admin/get-dashboard-stats.php');
                const data = await response.json();
                
                if (data.success && data.data) {
                    updateStatisticsCards(data.data);
                }
            } catch (error) {
                console.error('Error loading statistics:', error);
            }
        }

        function updateStatisticsCards(stats) {
            // Update statistics cards with real-time data
            if (stats.total && stats.pending) {
                const pendingTotal = (stats.pending.personnel || 0) + (stats.pending.updates || 0);
                const pendingCard = document.querySelector('.stat-card:nth-child(5) .stat-number');
                if (pendingCard) {
                    pendingCard.textContent = pendingTotal.toLocaleString();
                }
            }
        }

        // Alias for updateStatistics - reload statistics
        function updateStatistics() {
            loadStatisticsCards();
        }
    </script>
</body>
</html>
