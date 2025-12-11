<?php
// pages/admin/dashboard.php
session_start();
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/auth.php';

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
    
    // Total personnel (hanya yang aktif)
    $stmt = $pdo->query("SELECT COUNT(*) as total FROM personnel WHERE status_data = 'approved' AND status_kepegawaian = 'Aktif'");
    $total_personnel = $stmt->fetch()['total'];
    
    // Personnel by matra (hanya yang aktif)
    $stmt = $pdo->query("SELECT matra, COUNT(*) as total FROM personnel WHERE status_data = 'approved' AND status_kepegawaian = 'Aktif' GROUP BY matra");
    $matra_stats = [];
    while ($row = $stmt->fetch()) {
        $matra_stats[$row['matra']] = $row['total'];
    }
    
    // Specific counts for TNI AD and POLRI (hanya yang aktif)
    $stmt = $pdo->query("SELECT COUNT(*) as total FROM personnel WHERE matra = 'AD' AND status_data = 'approved' AND status_kepegawaian = 'Aktif'");
    $tni_ad_count = $stmt->fetch()['total'];
    
    $stmt = $pdo->query("SELECT COUNT(*) as total FROM personnel WHERE matra = 'POLRI' AND status_data = 'approved' AND status_kepegawaian = 'Aktif'");
    $polri_count = $stmt->fetch()['total'];
    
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
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        /* CSS untuk menyembunyikan container kosong */
        .empty-approval-container {
            display: none !important;
        }
        
        /* Tambahkan margin bawah untuk memisahkan tabel */
        #pendingApprovals, #pendingUpdates {
            margin-bottom: 30px;
        }
        
        /* Styling untuk checkbox dan tabel perubahan */
        .selected-row {
            background-color: #e8f4ff !important;
        }
        
        .fade-out {
            transition: opacity 1s ease-out;
            opacity: 0;
        }
        
        #selectedActionsBar {
            background-color: #f8f9fa;
            padding: 8px 12px;
            border-radius: 4px;
            margin-bottom: 15px;
        }
        
        #selectedCountInfo {
            font-size: 0.9em;
        }
        
        .change-checkbox {
            width: 18px;
            height: 18px;
            cursor: pointer;
        }
        
        /* Browser compatibility fixes */
        .btn, button, .btn-close, [type=button], [type=reset], [type=submit] {
            -webkit-user-select: none !important;
            -moz-user-select: none !important;
            -ms-user-select: none !important;
            user-select: none !important;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: #f8f9fa;
            min-height: 100vh;
            color: #333;
        }

        /* Header Styles - Enhanced Professional Layout */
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
            -webkit-backdrop-filter: blur(10px);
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
            color: #212121;
            min-width: 150px;
            justify-content: center;
        }

        .nav-tab:hover {
            transform: translateY(-3px);
            box-shadow: 0 8px 25px rgba(212, 175, 55, 0.15);
            border-color: rgba(212, 175, 55, 0.3);
        }

        .nav-tab.active {
            background: linear-gradient(135deg, #D4AF37, #C5A028);
            color: #212121;
            transform: translateY(-3px);
            box-shadow: 0 8px 25px rgba(212, 175, 55, 0.3);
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

        /* Stat card dengan ukuran lebar penuh */
        .stat-card.wide {
            grid-column: 1 / -1;
        }

        /* Styles untuk tabel ulang tahun */
        .birthday-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 10px;
            font-size: 0.9rem;
        }

        .birthday-table th {
            background: #f8f9fa;
            padding: 12px;
            text-align: left;
            font-weight: 600;
            color: #2c3e50;
            border-bottom: 2px solid #e3e6f0;
        }

        .birthday-table td {
            padding: 10px 12px;
            border-bottom: 1px solid #e3e6f0;
            color: #2c3e50;
        }

        .birthday-table tr:hover {
            background-color: #f8f9fa;
        }

        .birthday-filter {
            padding: 15px;
            border-bottom: 1px solid #e3e6f0;
            display: flex;
            align-items: center;
            gap: 15px;
        }

        .birthday-filter select {
            padding: 6px 12px;
            border: 1px solid #e3e6f0;
            border-radius: 4px;
            color: #2c3e50;
            background: #fff;
        }

        .birthday-count-badge {
            background: #e1f5fe;
            color: #0288d1;
            padding: 4px 8px;
            border-radius: 4px;
            font-size: 0.85rem;
            margin-left: auto;
        }

        .birthday-today {
            background-color: #fff8e1;
        }

        .no-birthdays {
            padding: 20px;
            text-align: center;
            color: #6c757d;
            font-style: italic;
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
            background: linear-gradient(135deg, #D4AF37, #C5A028);
            color: #212121;
            font-weight: 500;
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
            width: 70px;
            height: 70px;
            border-radius: 50%;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-weight: 700;
            font-size: 1.2rem;
            box-shadow: 0 4px 15px rgba(0,0,0,0.2);
            border: 3px solid #fff;
            overflow: hidden;
        }

        .personnel-photo img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            border-radius: 50%;
            transition: transform 0.3s ease;
        }
        
        .personnel-card:hover .personnel-photo img {
            transform: scale(1.05);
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
        
        /* User Management Styling */
        .user-management-controls {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
            flex-wrap: wrap;
        }
        
        .user-search-container {
            flex: 1;
            max-width: 400px;
            margin-right: 20px;
        }
        
        .user-search-container .input-group {
            display: flex;
        }
        
        .user-search-container .form-control {
            border-top-right-radius: 0;
            border-bottom-right-radius: 0;
            flex: 1;
        }

        /* Styles untuk komponen statistik ulang tahun */
        .birthday-stats {
            grid-column: 1 / -1;
        }

        .birthday-content {
            margin-top: 15px;
        }

        .birthday-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
            gap: 20px;
        }

        .birthday-month-card {
            background: linear-gradient(135deg, #ffffff 0%, #f8f9fa 100%);
            border: 2px solid #e3e6f0;
            border-radius: 12px;
            padding: 20px;
            transition: all 0.3s ease;
        }

        .birthday-month-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 30px rgba(0,0,0,0.15);
            border-color: #ffd700;
        }

        .month-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 15px;
            padding-bottom: 10px;
            border-bottom: 1px solid #e3e6f0;
        }

        .month-name {
            font-size: 1.1rem;
            font-weight: 600;
            color: #2c3e50;
            margin: 0;
        }

        .birthday-count {
            background: linear-gradient(135deg, #ffd700, #ffc107);
            color: #212121;
            padding: 5px 12px;
            border-radius: 15px;
            font-size: 0.85rem;
            font-weight: 600;
        }

        .birthday-person {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 8px 0;
            border-bottom: 1px solid #f1f3f4;
        }

        .birthday-person:last-child {
            border-bottom: none;
        }

        .person-photo {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-weight: 600;
            font-size: 1rem;
        }

        .person-info {
            flex: 1;
        }

        .person-name {
            font-weight: 600;
            color: #2c3e50;
            margin: 0 0 2px;
            font-size: 0.95rem;
        }

        .birthday-date {
            color: #6c757d;
            font-size: 0.85rem;
        }

        .no-birthdays {
            padding: 20px;
            text-align: center;
            color: #6c757d;
            font-style: italic;
            background: #f8f9fa;
            border-radius: 8px;
        }
        
        /* Styles untuk statistik ulang tahun */
        .birthday-stats {
            grid-column: 1 / -1;
            background: #fff;
            border-radius: 15px;
            padding: 25px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
            margin-top: 20px;
        }

        .birthday-header {
            display: flex;
            align-items: center;
            margin-bottom: 20px;
            padding-bottom: 15px;
            border-bottom: 2px solid #e3e6f0;
        }

        .birthday-title {
            font-size: 1.3rem;
            font-weight: 700;
            color: #2c3e50;
            margin: 0;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .birthday-title i {
            color: #ffd700;
        }

        .birthday-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
            gap: 20px;
        }

        .birthday-month-card {
            background: linear-gradient(135deg, #ffffff 0%, #f8f9fa 100%);
            border: 2px solid #e3e6f0;
            border-radius: 12px;
            padding: 20px;
            transition: all 0.3s ease;
        }

        .birthday-month-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 30px rgba(0,0,0,0.15);
            border-color: #ffd700;
        }

        .month-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 15px;
            padding-bottom: 10px;
            border-bottom: 1px solid #e3e6f0;
        }

        .month-name {
            font-size: 1.1rem;
            font-weight: 600;
            color: #2c3e50;
            margin: 0;
        }

        .birthday-count {
            background: linear-gradient(135deg, #ffd700, #ffc107);
            color: #212121;
            padding: 5px 12px;
            border-radius: 15px;
            font-size: 0.85rem;
            font-weight: 600;
        }

        .birthday-person {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 8px 0;
            border-bottom: 1px solid #f1f3f4;
        }

        .birthday-person:last-child {
            border-bottom: none;
        }

        .person-photo {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-weight: 600;
            font-size: 1rem;
        }

        .person-info {
            flex: 1;
        }

        .person-name {
            font-weight: 600;
            color: #2c3e50;
            margin: 0 0 2px;
            font-size: 0.95rem;
        }

        .birthday-date {
            color: #6c757d;
            font-size: 0.85rem;
        }

        .no-birthdays {
            padding: 20px;
            text-align: center;
            color: #6c757d;
            font-style: italic;
            background: #f8f9fa;
            border-radius: 8px;
        }

        .loading-birthdays {
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 40px;
            color: #6c757d;
        }

        .loading-birthdays i {
            margin-right: 10px;
            font-size: 1.2rem;
        }
        }
        
        .user-search-container .btn {
            border-top-left-radius: 0;
            border-bottom-left-radius: 0;
        }
        
        /* Pagination Styling */
        .pagination-container {
            margin-top: 20px;
            display: flex;
            justify-content: center;
        }
        
        .pagination {
            display: flex;
            list-style: none;
            padding: 0;
            margin: 0;
        }
        
        .page-item {
            margin: 0 2px;
        }
        
        .page-link {
            display: block;
            padding: 8px 12px;
            border: 1px solid #ddd;
            color: #007bff;
            text-decoration: none;
            border-radius: 4px;
        }
        
        .page-item.active .page-link {
            background-color: #007bff;
            border-color: #007bff;
            color: white;
        }
        
        .page-item.disabled .page-link {
            color: #6c757d;
            pointer-events: none;
            border-color: #ddd;
        }
        
        /* Responsive Styling for User Management */
        @media (max-width: 768px) {
            .user-management-controls {
                flex-direction: column;
            }
            
            .user-search-container {
                max-width: 100%;
                margin-right: 0;
                margin-bottom: 15px;
            }
        }
        
        /* Data changes table */
        .changes-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 1rem;
        }
        
        .changes-table th, .changes-table td {
            padding: 0.75rem;
            border: 1px solid #dee2e6;
        }
        
        .changes-table thead th {
            background-color: #f8f9fa;
            border-bottom: 2px solid #dee2e6;
            text-align: left;
        }
        
        .changes-table tbody tr:hover {
            background-color: rgba(0, 0, 0, 0.03);
        }
        
        .field-old-value {
            text-decoration: line-through;
            color: #dc3545;
        }
        
        .field-new-value {
            color: #28a745;
            font-weight: 500;
        }
        
        /* Checkbox dan selection styles */
        .change-checkbox {
            width: 18px;
            height: 18px;
            cursor: pointer;
        }
        
        .selected-row {
            background-color: #e6f7ff !important;
        }
        
        .selection-actions {
            position: fixed;
            bottom: 0;
            left: 0;
            right: 0;
            background-color: #fff;
            border-top: 1px solid #dee2e6;
            padding: 1rem;
            display: flex;
            justify-content: space-between;
            align-items: center;
            box-shadow: 0 -2px 10px rgba(0,0,0,0.1);
            transform: translateY(100%);
            transition: transform 0.3s ease;
            z-index: 1040;
        }
        
        .selection-actions.show {
            transform: translateY(0);
        }
        
        .fade-out {
            opacity: 0;
            transition: opacity 1s;
        }
        
        .changes-table thead th {
            background-color: #f8f9fa;
            border-bottom: 2px solid #dee2e6;
            text-align: left;
        }
        
        .changes-table tbody tr:hover {
            background-color: rgba(0, 0, 0, 0.03);
        }
        
        .field-old-value {
            text-decoration: line-through;
            color: #dc3545;
        }
        
        .field-new-value {
            color: #28a745;
            font-weight: 500;
        }
        
        /* Checkbox dan selection styles */
        .change-checkbox {
            width: 18px;
            height: 18px;
            cursor: pointer;
        }
        
        .selected-row {
            background-color: #e6f7ff !important;
        }
        
        .selection-actions {
            position: fixed;
            bottom: 0;
            left: 0;
            right: 0;
            background-color: #fff;
            border-top: 1px solid #dee2e6;
            padding: 1rem;
            display: flex;
            justify-content: space-between;
            align-items: center;
            box-shadow: 0 -2px 10px rgba(0,0,0,0.1);
            transform: translateY(100%);
            transition: transform 0.3s ease;
            z-index: 1040;
        }
        
        .selection-actions.show {
            transform: translateY(0);
        }
        
        .fade-out {
            opacity: 0;
            transition: opacity 1s;
        }
    </style>
</head>
<body>
    <!-- Enhanced Professional Header -->
    <div class="header">
        <div class="header-content">
            <!-- Left Section: Logo & System Info -->
            <div class="logo-section">
                <div class="logo">
                    <img src="../../assets/images/logofix.jpg" 
                         alt="Logo TNI-POLRI" 
                         onerror="this.style.display='none'; this.nextElementSibling.style.display='flex';">
                    <i class="fas fa-shield-alt" style="display: none;"></i>
                </div>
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

    <!-- SweetAlert2 -->
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.all.min.js"></script>
    <link href="https://cdn.jsdelivr.net/npm/@sweetalert2/theme-bootstrap-4@5/bootstrap-4.css" rel="stylesheet">
    
    <script>
    // Fungsi untuk mengelola user
    async function handleUserAction(action, userId, username) {
        try {
            if (action === 'update-password') {
                const { value: formValues } = await Swal.fire({
                    title: 'Ganti Password',
                    html: `
                        <div class="mb-3">
                            <label class="form-label">Password Baru untuk ${username}</label>
                            <input type="password" id="swal-input-password" class="form-control">
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Konfirmasi Password</label>
                            <input type="password" id="swal-input-confirm" class="form-control">
                        </div>
                    `,
                    showCancelButton: true,
                    confirmButtonText: 'Update',
                    cancelButtonText: 'Batal',
                    preConfirm: () => {
                        const password = document.getElementById('swal-input-password').value;
                        const confirm = document.getElementById('swal-input-confirm').value;
                        
                        if (!password || !confirm) {
                            Swal.showValidationMessage('Semua field harus diisi');
                            return false;
                        }
                        
                        if (password !== confirm) {
                            Swal.showValidationMessage('Password tidak cocok');
                            return false;
                        }
                        
                        return { password };
                    }
                });

                if (!formValues) return;

                const formData = new FormData();
                formData.append('userId', userId);
                formData.append('newPassword', formValues.password);

                const response = await fetch('../../api/admin/update_user_password.php', {
                    method: 'POST',
                    body: formData
                });

                const result = await response.json();
                
                if (result.success) {
                    await Swal.fire({
                        icon: 'success',
                        title: 'Berhasil',
                        text: result.message,
                        timer: 1500
                    });
                    loadAllUsers();
                } else {
                    throw new Error(result.message);
                }
            } else if (action === 'delete') {
                const result = await Swal.fire({
                    title: 'Hapus User',
                    text: `Apakah Anda yakin ingin menghapus user "${username}"?`,
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonText: 'Ya, Hapus',
                    cancelButtonText: 'Batal',
                    confirmButtonColor: '#dc3545'
                });

                if (!result.isConfirmed) return;

                const formData = new FormData();
                formData.append('userId', userId);

                const response = await fetch('../../api/admin/delete_user.php', {
                    method: 'POST',
                    body: formData
                });

                const data = await response.json();
                
                if (data.success) {
                    await Swal.fire({
                        icon: 'success',
                        title: 'Berhasil',
                        text: data.message,
                        timer: 1500
                    });
                    loadAllUsers();
                } else {
                    throw new Error(data.message);
                }
            }
        } catch (error) {
            await Swal.fire({
                icon: 'error',
                title: 'Error',
                text: error.message || 'Terjadi kesalahan'
            });
        }
    }

    // Event delegation untuk tombol manajemen user
    document.addEventListener('click', function(e) {
        const btn = e.target.closest('.btn-manage-user');
        if (!btn) return;
        
        const action = btn.dataset.action;
        const userId = btn.dataset.userId;
        const username = btn.dataset.username;
        
        handleUserAction(action, userId, username);
    });
    </script>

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
            <?php include 'dashboard_components/export_chart.php'; ?>
            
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

                <!-- Statistik Ulang Tahun -->
                <div class="stat-card wide birthday-stats">
                    <div class="stat-header">
                        <div class="stat-icon">
                            <i class="fas fa-birthday-cake"></i>
                        </div>
                        <div class="stat-title">Statistik Ulang Tahun Personel</div>
                    </div>
                    <div class="birthday-filter">
                        <select id="birthdayMonthFilter">
                            <option value="all">Semua Bulan</option>
                            <option value="1">Januari</option>
                            <option value="2">Februari</option>
                            <option value="3">Maret</option>
                            <option value="4">April</option>
                            <option value="5">Mei</option>
                            <option value="6">Juni</option>
                            <option value="7">Juli</option>
                            <option value="8">Agustus</option>
                            <option value="9">September</option>
                            <option value="10">Oktober</option>
                            <option value="11">November</option>
                            <option value="12">Desember</option>
                        </select>
                        <span class="birthday-count-badge" id="birthdayCount">0 Personel</span>
                    </div>
                    <div id="birthdayStats">
                        <div class="loading">
                            <i class="fas fa-spinner fa-spin"></i> Memuat data...
                        </div>
                    </div>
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

            <!-- Bagian distribusi personel telah dihapus untuk mempercepat load website -->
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
                
                <div class="user-management-controls">
                    <div class="user-search-container">
                        <div class="form-group">
                            <label for="userSearchInput">Cari Pengguna</label>
                            <div class="input-group">
                                <input type="text" id="userSearchInput" class="form-control" placeholder="Masukkan username...">
                                <button class="btn btn-primary" id="userSearchBtn">
                                    <i class="fas fa-search"></i> Cari
                                </button>
                            </div>
                        </div>
                    </div>
                    
                    <div class="btn-group">
                        <button class="btn btn-primary" onclick="loadAllUsers()">
                            <i class="fas fa-refresh"></i> Muat Data Pengguna
                        </button>
                        <button class="btn btn-success" onclick="showAddUserModal()">
                            <i class="fas fa-plus"></i> Tambah Pengguna
                        </button>
                        <button class="btn btn-outline-secondary" onclick="loadAllUsers(1, '', true)" title="Gunakan API minimal tanpa paginasi">
                            <i class="fas fa-wrench"></i> Mode Dasar
                        </button>
                    </div>
                </div>
                
                <div id="usersTableContainer">
                    <div class="loading">Klik "Muat Data Pengguna" untuk melihat daftar pengguna</div>
                </div>
                
                <div id="usersPagination" class="pagination-container"></div>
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
        let matraChart = null; // Variable untuk menyimpan instance chart

        // Function untuk memuat statistik ulang tahun
        async function loadBirthdayStats() {
            const birthdayStatsContainer = document.getElementById('birthdayStats');
            const monthFilter = document.getElementById('birthdayMonthFilter');
            const countBadge = document.getElementById('birthdayCount');
            if (!birthdayStatsContainer) return;

            birthdayStatsContainer.innerHTML = '<div class="loading"><i class="fas fa-spinner fa-spin"></i> Memuat data...</div>';

            try {
                const response = await fetch('../../api/admin/get-birthday-statistics.php');
                if (!response.ok) throw new Error('Gagal memuat data: ' + response.statusText);
                
                const data = await response.json();
                if (!data.success) throw new Error(data.message);

                const today = new Date();
                const currentMonth = today.getMonth() + 1;
                const currentDate = today.getDate();

                let allPersonnel = [];
                data.months.forEach(month => {
                    if (month.personnel && Array.isArray(month.personnel)) {
                        allPersonnel = allPersonnel.concat(
                            month.personnel.map(person => ({
                                ...person,
                                month_name: month.month_name
                            }))
                        );
                    }
                });

                // Update total count
                countBadge.textContent = `${allPersonnel.length} Personel`;

                // Buat tabel
                let html = `
                    <table class="birthday-table">
                        <thead>
                            <tr>
                                <th>Nama</th>
                                <th>Pangkat</th>
                                <th>Matra</th>
                                <th>Tanggal Lahir</th>
                            </tr>
                        </thead>
                        <tbody>
                `;

                if (allPersonnel.length > 0) {
                    allPersonnel.forEach(person => {
                        const birthDate = new Date(person.tanggal_lahir);
                        const formattedDate = `${birthDate.getDate()} ${person.month_name}`;
                        const isToday = birthDate.getMonth() + 1 === currentMonth && 
                                      birthDate.getDate() === currentDate;
                        
                        html += `
                            <tr class="${isToday ? 'birthday-today' : ''}">
                                <td>${person.nama || '-'}</td>
                                <td>${person.pangkat || '-'}</td>
                                <td>${person.matra || '-'}</td>
                                <td>${formattedDate}</td>
                            </tr>`;
                    });
                } else {
                    html += `
                        <tr>
                            <td colspan="4" class="no-birthdays">Tidak ada data ulang tahun</td>
                        </tr>`;
                }
                
                html += '</tbody></table>';
                birthdayStatsContainer.innerHTML = html;

                // Add filter functionality
                monthFilter.addEventListener('change', function() {
                    const selectedMonth = this.value;
                    const rows = document.querySelectorAll('.birthday-table tbody tr');
                    let visibleCount = 0;

                    rows.forEach(row => {
                        if (selectedMonth === 'all' || row.cells[3].textContent.includes(data.months[selectedMonth - 1].month_name)) {
                            row.style.display = '';
                            visibleCount++;
                        } else {
                            row.style.display = 'none';
                        }
                    });

                    countBadge.textContent = `${visibleCount} Personel`;
                });
                
            } catch (error) {
                console.error('Error loading birthday stats:', error);
                birthdayStatsContainer.innerHTML = `
                    <div class="no-birthdays">
                        <i class="fas fa-exclamation-circle"></i>
                        Gagal memuat data ulang tahun: ${error.message}
                    </div>`;
            }
        }
        
        // Navigation function
        function showSection(section, clickedElement) {
            // Hide all sections
            document.querySelectorAll('.content-section').forEach(s => {
                s.classList.remove('active');
            });

            // Destroy chart if exists when switching sections
            if (matraChart) {
                matraChart.destroy();
                matraChart = null;
            }
            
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
            
            // Initialize specific section content
            if (section === 'overview') {
                initMatraChart();
                loadBirthdayStats();
                loadStatisticsCards();
            }
            
            // Load section-specific data
            if (section === 'overview') {
                initMatraChart();
            } else if (section === 'personnel') {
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

        // Fungsi untuk memeriksa apakah tabel perubahan data memiliki data aktif
        function hasActivePendingChanges() {
            const pendingUpdatesContainer = document.getElementById('pendingUpdates');
            if (!pendingUpdatesContainer) return false;
            
            // Periksa apakah container berisi tabel data perubahan (bukan pesan "tidak ada data")
            return pendingUpdatesContainer.innerHTML.includes('Perubahan Data Menunggu Persetujuan') && 
                   !pendingUpdatesContainer.innerHTML.includes('Tidak ada perubahan menunggu persetujuan') &&
                   pendingUpdatesContainer.querySelectorAll('tr').length > 1; // Pastikan tabel memiliki baris data
        }
        
        // Fungsi untuk menyembunyikan container yang kosong dan menampilkan yang berisi data
        function updateApprovalContainers() {
            const pendingUpdatesContainer = document.getElementById('pendingUpdates');
            const pendingApprovalsContainer = document.getElementById('pendingApprovals');
            
            if (!pendingUpdatesContainer || !pendingApprovalsContainer) return;
            
            // Jika ada data perubahan, sembunyikan container approval kosong
            if (hasActivePendingChanges()) {
                pendingApprovalsContainer.classList.add('empty-approval-container');
                console.log('Menyembunyikan tabel data persetujuan karena ada data perubahan');
            } else {
                // Jika tidak ada data perubahan, periksa apakah ada data approval
                const hasApprovalData = pendingApprovalsContainer.querySelector('.data-table') !== null;
                if (hasApprovalData) {
                    pendingApprovalsContainer.classList.remove('empty-approval-container');
                }
            }
        }
        
        function displayPendingApprovals(pendingData) {
            const container = document.getElementById('pendingApprovals');
            
            // Cek apakah ada data di tabel "Perubahan Data Menunggu Persetujuan"
            const hasChanges = hasActivePendingChanges();
            
            // Jika tidak ada data persetujuan, cek kondisi
            if (pendingData.length === 0) {
                // Jika ada data perubahan, sembunyikan tabel ini untuk menghindari duplikasi
                if (hasChanges) {
                    container.innerHTML = ''; // Kosongkan container
                    container.classList.add('empty-approval-container'); // Tambahkan class CSS untuk menyembunyikan
                } else {
                    container.innerHTML = '<div class="loading">Tidak ada data menunggu persetujuan</div>';
                    container.classList.remove('empty-approval-container'); // Hapus class CSS jika perlu ditampilkan
                }
                return;
            }
            
            // Jika ada data, pastikan container terlihat
            container.classList.remove('empty-approval-container');
            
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
                                        <button class="btn btn-info" onclick="showPersonnelDetails(${person.id})" style="margin-right: 5px;">
                                            <i class="fas fa-eye"></i> Detail
                                        </button>
                                        <button class="btn btn-success" onclick="approvePersonnel(${person.id})" style="margin-right: 5px;">
                                            <i class="fas fa-check"></i> Setujui
                                        </button>
                                        <button class="btn btn-danger" onclick="rejectPersonnelWithReason(${person.id}, '${person.nama}')">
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
        
        // Fungsi untuk menampilkan detail personel dan perubahan data dalam modal
        async function showPersonnelDetails(personnelId) {
            try {
                // Fetch regular personnel details
                const detailResponse = await fetch(`../../api/admin/get-personnel-detail.php?id=${personnelId}`);
                const detailData = await detailResponse.json();
                
                // Fetch pending changes
                const changesResponse = await fetch(`../../api/admin/get-pending-changes.php?id=${personnelId}`);
                const changesData = await changesResponse.json();
                
                if (detailData.success) {
                    const personnel = detailData.data.personnel;
                    const pendingChanges = changesData.success ? changesData.data.changes : [];
                    const hasPendingChanges = pendingChanges.length > 0;
                    
                    // Membuat konten modal dengan tab untuk perubahan data
                    const modalContent = `
                        <div class="modal fade" id="personnelDetailModal" tabindex="-1" aria-hidden="true">
                            <div class="modal-dialog modal-lg">
                                <div class="modal-content">
                                    <div class="modal-header">
                                        <h5 class="modal-title">Detail Data Personel</h5>
                                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                                    </div>
                                    <div class="modal-body">
                                        <div class="row mb-4">
                                            <div class="col-md-4 text-center">
                                                <img src="${personnel.foto ? '../../assets/uploads/' + personnel.foto : '../../assets/images/default-profile.jpg'}" 
                                                     alt="Foto Profil" class="img-fluid rounded" style="max-height: 200px;">
                                            </div>
                                            <div class="col-md-8">
                                                <h4>${personnel.pangkat} ${personnel.nama}</h4>
                                                <p class="mb-1"><strong>NRP:</strong> ${personnel.nrp}</p>
                                                <p class="mb-1"><strong>Matra:</strong> ${personnel.matra || '-'}</p>
                                                <p class="mb-1"><strong>Jabatan Satuan:</strong> ${personnel.jabatan_satuan || '-'}</p>
                                                <p class="mb-1"><strong>Satker:</strong> ${personnel.satker || '-'}</p>
                                            </div>
                                        </div>

                                        <!-- Tab Navigation -->
                                        <ul class="nav nav-tabs" id="personnelDetailTabs" role="tablist">
                                            <li class="nav-item" role="presentation">
                                                <button class="nav-link active" id="profile-tab" data-bs-toggle="tab" 
                                                    data-bs-target="#profile-tab-pane" type="button" role="tab" 
                                                    aria-controls="profile-tab-pane" aria-selected="true">Data Profil</button>
                                            </li>
                                            <li class="nav-item" role="presentation">
                                                <button class="nav-link ${hasPendingChanges ? 'position-relative' : ''}" id="changes-tab" data-bs-toggle="tab" 
                                                    data-bs-target="#changes-tab-pane" type="button" role="tab" 
                                                    aria-controls="changes-tab-pane" aria-selected="false">
                                                    Perubahan Data
                                                    ${hasPendingChanges ? 
                                                      `<span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger">
                                                        ${pendingChanges.length}
                                                      </span>` : ''}
                                                </button>
                                            </li>
                                        </ul>

                                        <!-- Tab Content -->
                                        <div class="tab-content pt-3" id="personnelDetailTabContent">
                                            <!-- Profile Tab -->
                                            <div class="tab-pane fade show active" id="profile-tab-pane" role="tabpanel" 
                                                aria-labelledby="profile-tab" tabindex="0">
                                                
                                                <h5 class="border-bottom pb-2">Data Pribadi</h5>
                                                <div class="row mb-4">
                                                    <div class="col-md-6">
                                                        <p><strong>Tanggal Lahir:</strong> ${personnel.tanggal_lahir_formatted || '-'}</p>
                                                        <p><strong>Jenis Kelamin:</strong> ${personnel.jenis_kelamin || '-'}</p>
                                                        <p><strong>Agama:</strong> ${personnel.agama || '-'}</p>
                                                        <p><strong>Status Kawin:</strong> ${personnel.status_kawin || '-'}</p>
                                                    </div>
                                                    <div class="col-md-6">
                                                        <p><strong>Alamat:</strong> ${personnel.alamat || '-'}</p>
                                                        <p><strong>No. Telepon:</strong> ${personnel.no_telp || '-'}</p>
                                                        <p><strong>Email:</strong> ${personnel.email || '-'}</p>
                                                    </div>
                                                </div>
                                                
                                                <h5 class="border-bottom pb-2">Data Kepegawaian</h5>
                                                <div class="row mb-4">
                                                    <div class="col-md-6">
                                                        <p><strong>Korp:</strong> ${personnel.korp || '-'}</p>
                                                        <p><strong>TMT Masuk TNI:</strong> ${personnel.tmt_masuk_tni_formatted || '-'}</p>
                                                        <p><strong>Sumber Masuk TNI:</strong> ${personnel.sumber_masuk_tni || '-'}</p>
                                                        <p><strong>Pendidikan Umum:</strong> ${personnel.pendidikan_umum || '-'}</p>
                                                    </div>
                                                    <div class="col-md-6">
                                                        <p><strong>Jabatan Setneg:</strong> ${personnel.jabatan_setneg || '-'}</p>
                                                        <p><strong>TMT KEP TNI:</strong> ${personnel.tmt_kep_tni_formatted || '-'}</p>
                                                        <p><strong>Nomor KEP TNI:</strong> ${personnel.nomor_kep_tni || '-'}</p>
                                                        <p><strong>TMT KEP MEN:</strong> ${personnel.tmt_kep_men_formatted || '-'}</p>
                                                    </div>
                                                </div>
                                            </div>
                                            
                                            <!-- Changes Tab -->
                                            <div class="tab-pane fade" id="changes-tab-pane" role="tabpanel" 
                                                aria-labelledby="changes-tab" tabindex="0">
                                                
                                                ${!hasPendingChanges ? 
                                                    `<div class="alert alert-info">
                                                        <i class="fas fa-info-circle me-2"></i>
                                                        Tidak ada perubahan data yang menunggu persetujuan.
                                                     </div>` 
                                                    : 
                                                    `<div class="alert alert-warning mb-3">
                                                        <i class="fas fa-exclamation-triangle me-2"></i>
                                                        Terdapat <strong>${pendingChanges.length}</strong> perubahan data yang menunggu persetujuan.
                                                        Anda dapat menyetujui atau menolak setiap perubahan secara individual, pilih beberapa sekaligus, atau proses semua sekaligus.
                                                     </div>
                                                     
                                                     <div class="table-responsive">
                                                        <table class="table table-bordered table-hover changes-table">
                                                            <thead class="table-light">
                                                                <tr>
                                                                    <th width="5%">
                                                                        <input type="checkbox" id="select-all-changes" class="form-check-input" onclick="toggleAllChanges()">
                                                                    </th>
                                                                    <th width="20%">Bidang</th>
                                                                    <th width="20%">Nilai Lama</th>
                                                                    <th width="20%">Nilai Baru</th>
                                                                    <th width="15%">Diajukan Oleh</th>
                                                                    <th width="10%">Tanggal</th>
                                                                    <th width="10%">Aksi</th>
                                                                </tr>
                                                            </thead>
                                                            <tbody>
                                                                ${pendingChanges.map(change => `
                                                                    <tr id="change-row-${change.id}">
                                                                        <td class="text-center">
                                                                            <input type="checkbox" data-id="${change.id}" class="form-check-input change-checkbox" onclick="updateSelectionStatus()">
                                                                        </td>
                                                                        <td><strong>${change.field_display_name}</strong></td>
                                                                        <td>${change.old_value_formatted || '<em>Kosong</em>'}</td>
                                                                        <td class="text-primary">${change.new_value_formatted || '<em>Kosong</em>'}</td>
                                                                        <td>${change.updated_by_name}</td>
                                                                        <td>${change.created_at_formatted}</td>
                                                                        <td>
                                                                            <div class="btn-group btn-group-sm" role="group">
                                                                                <button type="button" class="btn btn-success" 
                                                                                    onclick="approveFieldChange(${change.id})">
                                                                                    <i class="fas fa-check"></i>
                                                                                </button>
                                                                                <button type="button" class="btn btn-danger" 
                                                                                    onclick="rejectFieldChange(${change.id}, '${change.field_display_name}')">
                                                                                    <i class="fas fa-times"></i>
                                                                                </button>
                                                                            </div>
                                                                        </td>
                                                                    </tr>
                                                                `).join('')}
                                                            </tbody>
                                                        </table>
                                                     </div>

                                                     <div id="selection-actions" class="selection-actions">
                                                        <div class="selection-info">
                                                            <span id="selection-count">0</span> item dipilih
                                                        </div>
                                                        <div class="btn-group">
                                                            <button type="button" class="btn btn-success" onclick="processSelectedChanges('approve')">
                                                                <i class="fas fa-check me-1"></i> Setujui Terpilih
                                                            </button>
                                                            <button type="button" class="btn btn-danger ms-2" onclick="handleRejectSelected()">
                                                                <i class="fas fa-times me-1"></i> Tolak Terpilih
                                                            </button>
                                                            <button type="button" class="btn btn-secondary ms-2" onclick="clearSelection()">
                                                                <i class="fas fa-times me-1"></i> Batal
                                                            </button>
                                                        </div>
                                                     </div>
                                                     
                                                     <div class="d-flex justify-content-end mt-3">
                                                        <button type="button" class="btn btn-success me-2" onclick="approveAllChanges(${personnel.id})">
                                                            <i class="fas fa-check-double me-1"></i> Setujui Semua
                                                        </button>
                                                        <button type="button" class="btn btn-danger" onclick="rejectAllChanges(${personnel.id}, '${personnel.nama}')">
                                                            <i class="fas fa-times-circle me-1"></i> Tolak Semua
                                                        </button>
                                                     </div>`
                                                }
                                            </div>
                                        </div>
                                    </div>
                                    <div class="modal-footer">
                                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Tutup</button>
                                        ${!hasPendingChanges ? `
                                            <button type="button" class="btn btn-success" onclick="approvePersonnel(${personnel.id}); closeDetailModal();">
                                                <i class="fas fa-check"></i> Setujui Data
                                            </button>
                                            <button type="button" class="btn btn-danger" onclick="rejectPersonnelWithReason(${personnel.id}, '${personnel.nama}'); closeDetailModal();">
                                                <i class="fas fa-times"></i> Tolak Data
                                            </button>
                                        ` : ''}
                                    </div>
                                </div>
                            </div>
                        </div>
                    `;
                    
                    // Hapus modal lama jika ada
                    const oldModal = document.getElementById('personnelDetailModal');
                    if (oldModal) {
                        oldModal.remove();
                    }
                    
                    // Tambahkan modal ke body
                    document.body.insertAdjacentHTML('beforeend', modalContent);
                    
                    // Tampilkan modal
                    const modal = new bootstrap.Modal(document.getElementById('personnelDetailModal'));
                    modal.show();
                } else {
                    showToast('Gagal memuat detail personel: ' + data.message, 'error');
                }
            } catch (error) {
                console.error('Error loading personnel details:', error);
                showToast('Terjadi kesalahan saat memuat detail personel', 'error');
            }
        }
        
        // Fungsi untuk memuat perubahan data tertunda
        async function loadPendingChanges(personnelId) {
            try {
                const response = await fetch(`../../api/admin/get-pending-changes.php?id=${personnelId}`);
                const data = await response.json();
                
                if (data.success) {
                    displayPendingChanges(data.data.changes, data.data.personnel);
                    return data.data;
                } else {
                    console.error('Error loading pending changes:', data.message);
                    return { changes: [] };
                }
            } catch (error) {
                console.error('Error loading pending changes:', error);
                return { changes: [] };
            }
        }
        
        // Fungsi untuk menampilkan perubahan data tertunda dalam tabel
        function displayPendingChanges(changes, personnel) {
            const container = document.getElementById('changes-tab-pane');
            
            if (!changes || changes.length === 0) {
                container.innerHTML = `
                    <div class="alert alert-info">
                        <i class="fas fa-info-circle me-2"></i>
                        Tidak ada perubahan data yang menunggu persetujuan.
                    </div>
                `;
                return;
            }
            
            // Panel untuk menampilkan informasi
            const infoPanel = `
                <div class="alert alert-warning mb-3">
                    <i class="fas fa-exclamation-triangle me-2"></i>
                    Terdapat <strong>${changes.length}</strong> perubahan data yang menunggu persetujuan.
                    Anda dapat menyetujui atau menolak setiap perubahan secara individual atau memilih beberapa perubahan sekaligus.
                </div>
            `;
            
            // Tabel untuk menampilkan perubahan data
            const tableHTML = `
                <div class="table-responsive">
                    <table class="table table-bordered table-hover changes-table">
                        <thead class="table-light">
                            <tr>
                                <th width="5%">
                                    <input type="checkbox" id="select-all-changes" class="form-check-input" onclick="toggleAllChanges()">
                                </th>
                                <th width="20%">Bidang</th>
                                <th width="20%">Nilai Lama</th>
                                <th width="20%">Nilai Baru</th>
                                <th width="15%">Diajukan Oleh</th>
                                <th width="10%">Tanggal</th>
                                <th width="10%">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            ${changes.map(change => `
                                <tr id="change-row-${change.id}">
                                    <td class="text-center">
                                        <input type="checkbox" data-id="${change.id}" class="form-check-input change-checkbox" onclick="updateSelectionStatus()">
                                    </td>
                                    <td><strong>${change.field_display_name}</strong></td>
                                    <td>${change.old_value_formatted || '<em>Kosong</em>'}</td>
                                    <td class="text-primary">${change.new_value_formatted || '<em>Kosong</em>'}</td>
                                    <td>${change.updated_by_name}</td>
                                    <td>${change.created_at_formatted}</td>
                                    <td>
                                        <div class="btn-group btn-group-sm" role="group">
                                            <button type="button" class="btn btn-success" 
                                                onclick="approveFieldChange(${change.id})">
                                                <i class="fas fa-check"></i>
                                            </button>
                                            <button type="button" class="btn btn-danger" 
                                                onclick="rejectFieldChange(${change.id}, '${change.field_display_name}')">
                                                <i class="fas fa-times"></i>
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                            `).join('')}
                        </tbody>
                    </table>
                </div>
                
                <div class="d-flex justify-content-end mt-3">
                    <button type="button" class="btn btn-success me-2" onclick="approvePersonnel(${personnel.id})">
                        <i class="fas fa-check-double me-1"></i> Setujui Semua
                    </button>
                    <button type="button" class="btn btn-danger" onclick="rejectPersonnelWithReason(${personnel.id}, '${personnel.nama}')">
                        <i class="fas fa-times-circle me-1"></i> Tolak Semua
                    </button>
                </div>
                
                <div id="selection-actions" class="selection-actions">
                    <div class="selection-info">
                        <span id="selection-count">0</span> item dipilih
                    </div>
                    <div class="btn-group">
                        <button type="button" class="btn btn-success" onclick="processSelectedChanges('approve')">
                            <i class="fas fa-check me-1"></i> Setujui Terpilih
                        </button>
                        <button type="button" class="btn btn-danger ms-2" onclick="handleRejectSelected()">
                            <i class="fas fa-times me-1"></i> Tolak Terpilih
                        </button>
                        <button type="button" class="btn btn-secondary ms-2" onclick="clearSelection()">
                            <i class="fas fa-times me-1"></i> Batal
                        </button>
                    </div>
                </div>
            `;
            
            container.innerHTML = infoPanel + tableHTML;
        }
        
        // Fungsi untuk memproses beberapa perubahan sekaligus
        // Fungsi ini dihapus karena duplikat dengan async function processSelectedChanges di bawah
        
        // Fungsi untuk toggle semua checkbox
        function toggleAllChanges() {
            const selectAllCheckbox = document.getElementById('select-all-changes');
            const checkboxes = document.querySelectorAll('.change-checkbox');
            
            checkboxes.forEach(checkbox => {
                checkbox.checked = selectAllCheckbox.checked;
                const row = checkbox.closest('tr');
                if (selectAllCheckbox.checked) {
                    row.classList.add('selected-row');
                } else {
                    row.classList.remove('selected-row');
                }
            });
            
            updateSelectionStatus();
        }
        
        // Fungsi untuk memperbarui status seleksi
        function updateSelectionStatus() {
            const selectedCheckboxes = document.querySelectorAll('.change-checkbox:checked');
            const selectionCount = document.getElementById('selection-count');
            const selectionActions = document.getElementById('selection-actions');
            const selectAllCheckbox = document.getElementById('select-all-changes');
            const allCheckboxes = document.querySelectorAll('.change-checkbox');
            
            // Update row styling
            allCheckboxes.forEach(checkbox => {
                const row = checkbox.closest('tr');
                if (checkbox.checked) {
                    row.classList.add('selected-row');
                } else {
                    row.classList.remove('selected-row');
                }
            });
            
            // Update selection count
            if (selectionCount) {
                selectionCount.textContent = selectedCheckboxes.length;
            }
            
            // Show/hide action bar
            if (selectionActions) {
                if (selectedCheckboxes.length > 0) {
                    selectionActions.classList.add('show');
                } else {
                    selectionActions.classList.remove('show');
                }
            }
            
            // Update select all checkbox
            if (selectAllCheckbox) {
                selectAllCheckbox.checked = allCheckboxes.length > 0 && selectedCheckboxes.length === allCheckboxes.length;
                selectAllCheckbox.indeterminate = selectedCheckboxes.length > 0 && selectedCheckboxes.length < allCheckboxes.length;
            }
        }
        
        // Fungsi untuk menangani penolakan massal
        // Fungsi ini dihapus karena duplikat dengan function handleRejectSelected di bawah
        
        // Fungsi untuk membersihkan seleksi
        function clearSelection() {
            const checkboxes = document.querySelectorAll('.change-checkbox:checked');
            checkboxes.forEach(checkbox => {
                checkbox.checked = false;
                checkbox.closest('tr').classList.remove('selected-row');
            });
            
            // Update select all checkbox
            const selectAllCheckbox = document.getElementById('select-all-changes');
            if (selectAllCheckbox) {
                selectAllCheckbox.checked = false;
                selectAllCheckbox.indeterminate = false;
            }
            
            updateSelectionStatus();
        }
        
        // Fungsi untuk toggle semua checkbox
        function toggleAllChanges() {
            const selectAllCheckbox = document.getElementById('select-all-changes');
            const checkboxes = document.querySelectorAll('.change-checkbox');
            
            checkboxes.forEach(checkbox => {
                checkbox.checked = selectAllCheckbox.checked;
                const row = checkbox.closest('tr');
                if (selectAllCheckbox.checked) {
                    row.classList.add('selected-row');
                } else {
                    row.classList.remove('selected-row');
                }
            });
            
            updateSelectionStatus();
        }
        
        // Fungsi untuk memperbarui status seleksi
        function updateSelectionStatus() {
            const selectedCheckboxes = document.querySelectorAll('.change-checkbox:checked');
            const selectionCount = document.getElementById('selection-count');
            const selectionActions = document.getElementById('selection-actions');
            const selectAllCheckbox = document.getElementById('select-all-changes');
            const allCheckboxes = document.querySelectorAll('.change-checkbox');
            
            // Update row styling
            allCheckboxes.forEach(checkbox => {
                const row = checkbox.closest('tr');
                if (checkbox.checked) {
                    row.classList.add('selected-row');
                } else {
                    row.classList.remove('selected-row');
                }
            });
            
            // Update selection count
            if (selectionCount) {
                selectionCount.textContent = selectedCheckboxes.length;
            }
            
            // Show/hide action bar
            if (selectionActions) {
                if (selectedCheckboxes.length > 0) {
                    selectionActions.classList.add('show');
                } else {
                    selectionActions.classList.remove('show');
                }
            }
            
            // Update select all checkbox
            if (selectAllCheckbox) {
                selectAllCheckbox.checked = allCheckboxes.length > 0 && selectedCheckboxes.length === allCheckboxes.length;
                selectAllCheckbox.indeterminate = selectedCheckboxes.length > 0 && selectedCheckboxes.length < allCheckboxes.length;
            }
        }
        
        // Fungsi untuk membersihkan seleksi
        function clearSelection() {
            const checkboxes = document.querySelectorAll('.change-checkbox:checked');
            checkboxes.forEach(checkbox => {
                checkbox.checked = false;
                checkbox.closest('tr').classList.remove('selected-row');
            });
            
            // Update select all checkbox
            const selectAllCheckbox = document.getElementById('select-all-changes');
            if (selectAllCheckbox) {
                selectAllCheckbox.checked = false;
                selectAllCheckbox.indeterminate = false;
            }
            
            updateSelectionStatus();
        }
        
        // Fungsi untuk memproses beberapa perubahan sekaligus
        // Fungsi ini dihapus karena duplikat dengan async function processSelectedChanges di bawah
        
        // Fungsi untuk menangani penolakan massal
        // Fungsi ini dihapus karena duplikat dengan function handleRejectSelected di bawah
        
        function closeDetailModal() {
            const modal = bootstrap.Modal.getInstance(document.getElementById('personnelDetailModal'));
            if (modal) {
                modal.hide();
            }
        }

        // Fungsi untuk menyetujui perubahan bidang tertentu
        async function approveFieldChange(changeId) {
            try {
                const response = await fetch('../../api/admin/approve-field-change.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ 
                        change_id: changeId, 
                        action: 'approve' 
                    })
                });
                
                const data = await response.json();
                if (data.success) {
                    // Tandai baris perubahan sebagai disetujui
                    const row = document.getElementById(`change-row-${changeId}`);
                    if (row) {
                        row.classList.add('table-success', 'fade-out');
                        setTimeout(() => {
                            row.remove();
                            updateSelectionStatus();
                        }, 1000);
                    }
                    
                    // Tampilkan notifikasi
                    showToast('Perubahan berhasil disetujui', 'success');
                    
                    // Jika semua perubahan telah diproses, refresh data
                    if (data.data.all_processed) {
                        setTimeout(() => {
                            loadPendingApprovals();
                            closeDetailModal();
                        }, 1500);
                    }
                } else {
                    showToast('Gagal menyetujui perubahan: ' + data.message, 'error');
                }
            } catch (error) {
                console.error('Error approving field change:', error);
                showToast('Terjadi kesalahan saat menyetujui perubahan', 'error');
            }
        }
        
        // Fungsi untuk menolak perubahan bidang tertentu
        async function rejectFieldChange(changeId, fieldName) {
            // Gunakan SweetAlert2 untuk form input alasan
            Swal.fire({
                title: `Tolak perubahan bidang "${fieldName}"?`,
                input: 'textarea',
                inputLabel: 'Alasan penolakan:',
                inputPlaceholder: 'Masukkan alasan penolakan...',
                inputAttributes: {
                    required: 'required',
                    'aria-required': 'true'
                },
                inputValidator: (value) => {
                    if (!value || !value.trim()) {
                        return 'Alasan penolakan wajib diisi!';
                    }
                    return null;
                },
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#d33',
                cancelButtonColor: '#6c757d',
                confirmButtonText: 'Tolak Perubahan',
                cancelButtonText: 'Batal',
                preConfirm: (reason) => {
                    if (!reason || !reason.trim()) {
                        return false;
                    }
                    return reason;
                }
            }).then(async (result) => {
                if (result.isConfirmed) {
                    const rejectReason = result.value;
                    
                    try {
                        const response = await fetch('../../api/admin/approve-field-change.php', {
                            method: 'POST',
                            headers: { 'Content-Type': 'application/json' },
                            body: JSON.stringify({ 
                                change_id: changeId, 
                                action: 'reject',
                                comment: rejectReason
                            })
                        });
                        
                        const data = await response.json();
                        if (data.success) {
                            // Tandai baris perubahan sebagai ditolak
                            const row = document.getElementById(`change-row-${changeId}`);
                            if (row) {
                                row.classList.add('table-danger', 'fade-out');
                                setTimeout(() => {
                                    row.remove();
                                    updateSelectionStatus();
                                }, 1000);
                            }
                            
                            // Tampilkan notifikasi
                            showToast('Perubahan berhasil ditolak', 'success');
                            
                            // Jika semua perubahan telah diproses, refresh data
                            if (data.data.all_processed) {
                                setTimeout(() => {
                                    loadPendingApprovals();
                                    closeDetailModal();
                                }, 1500);
                            }
                        } else {
                            showToast('Gagal menolak perubahan: ' + data.message, 'error');
                        }
                    } catch (error) {
                        console.error('Error rejecting field change:', error);
                        showToast('Terjadi kesalahan saat menolak perubahan', 'error');
                    }
                }
            });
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
            
            // Untuk tabel "Perubahan Data", kita selalu menampilkannya jika ada data
            // Tidak peduli apakah tabel lain memiliki data atau tidak
            
            if (!updates || updates.length === 0) {
                container.innerHTML = '<div class="loading">Tidak ada perubahan menunggu persetujuan</div>';
                
                // Setelah menetapkan tidak ada perubahan, periksa apakah tabel Data Menunggu Persetujuan perlu ditampilkan
                setTimeout(() => {
                    const pendingApprovalsContainer = document.getElementById('pendingApprovals');
                    if (pendingApprovalsContainer) {
                        pendingApprovalsContainer.style.display = ''; // Tampilkan container data persetujuan
                    }
                }, 100);
                
                return;
            }
            
            // Jika ada perubahan data, sembunyikan tabel Data Menunggu Persetujuan
            setTimeout(() => {
                const pendingApprovalsContainer = document.getElementById('pendingApprovals');
                if (pendingApprovalsContainer && (pendingApprovalsContainer.querySelector('.data-table') === null || updates.length > 0)) {
                    pendingApprovalsContainer.classList.add('empty-approval-container');
                    console.log('Menyembunyikan tabel Data Menunggu Persetujuan karena ada data perubahan');
                }
            }, 100);
            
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
                <div class="data-table-container">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>NRP</th>
                                <th>Nama</th>
                                <th>Pangkat</th>
                                <th>Jumlah Perubahan</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            ${Object.values(groupedUpdates).map(group => `
                                <tr>
                                    <td>${group.personnel.nrp}</td>
                                    <td>${group.personnel.nama}</td>
                                    <td>${group.personnel.pangkat}</td>
                                    <td>${group.updates.length} perubahan</td>
                                    <td>
                                        <button class="btn btn-info" onclick="showUpdateDetails(${group.updates[0].personnel_id})" style="margin-right: 5px;">
                                            <i class="fas fa-eye"></i> Detail
                                        </button>
                                        <button class="btn btn-success" onclick="approveUpdates(${group.updates[0].personnel_id})" style="margin-right: 5px;">
                                            <i class="fas fa-check"></i> Setujui
                                        </button>
                                        <button class="btn btn-danger" onclick="rejectUpdatesWithReason(${group.updates[0].personnel_id}, '${group.personnel.nama}')">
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
        
        // Fungsi untuk menampilkan detail perubahan data
        async function showUpdateDetails(personnelId) {
            try {
                const response = await fetch('../../api/admin/get-dashboard-stats.php');
                const data = await response.json();
                
                if (data.success && data.data && data.data.pending_updates) {
                    // Filter hanya perubahan untuk personel yang dipilih
                    const personnelUpdates = data.data.pending_updates.filter(update => 
                        update.personnel_id == personnelId
                    );
                    
                    if (personnelUpdates.length === 0) {
                        showToast('Tidak ada perubahan data ditemukan', 'warning');
                        return;
                    }
                    
                    // Dapatkan informasi personel
                    const personnelInfo = {
                        nama: personnelUpdates[0].nama || 'N/A',
                        pangkat: personnelUpdates[0].pangkat || 'N/A',
                        nrp: personnelUpdates[0].nrp || 'N/A'
                    };
                    
                    // Buat isi modal
                    const modalContent = `
                        <div class="modal fade" id="updateDetailModal" tabindex="-1" aria-hidden="true">
                            <div class="modal-dialog modal-lg">
                                <div class="modal-content">
                                    <div class="modal-header">
                                        <h5 class="modal-title">Detail Perubahan Data</h5>
                                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                                    </div>
                                    <div class="modal-body">
                                        <div class="mb-4">
                                            <h5>${personnelInfo.pangkat} ${personnelInfo.nama} (${personnelInfo.nrp})</h5>
                                            <p class="text-muted">Total ${personnelUpdates.length} perubahan menunggu persetujuan</p>
                                        </div>
                                        
                                        <div class="mb-3">
                                            <div class="form-check">
                                                <input class="form-check-input" type="checkbox" id="selectAllChanges" onchange="toggleAllChanges()">
                                                <label class="form-check-label" for="selectAllChanges">
                                                    Pilih Semua
                                                </label>
                                            </div>
                                        </div>
                                        <div class="mb-3" id="selectedActionsBar" style="display: none;">
                                            <button class="btn btn-sm btn-success me-2" onclick="processSelectedChanges('approve')">
                                                <i class="fas fa-check"></i> Setujui yang Dipilih
                                            </button>
                                            <button class="btn btn-sm btn-danger" onclick="handleRejectSelected()">
                                                <i class="fas fa-times"></i> Tolak yang Dipilih
                                            </button>
                                            <span class="ms-3 text-muted" id="selectedCountInfo"></span>
                                        </div>
                                        <div class="table-responsive">
                                            <table class="table table-bordered table-hover">
                                                <thead class="table-light">
                                                    <tr>
                                                        <th width="40px" class="text-center">
                                                            <i class="fas fa-check-square"></i>
                                                        </th>
                                                        <th>Field</th>
                                                        <th>Nilai Lama</th>
                                                        <th>Nilai Baru</th>
                                                        <th>Waktu Perubahan</th>
                                                        <th width="150px" class="text-center">Aksi</th>
                                                    </tr>
                                                </thead>
                                                <tbody>
                                                    ${personnelUpdates.map(update => `
                                                        <tr id="change-row-${update.id}">
                                                            <td class="text-center">
                                                                <input class="form-check-input change-checkbox" type="checkbox" 
                                                                    value="${update.id}" 
                                                                    onchange="updateSelectionStatus()">
                                                            </td>
                                                            <td><strong>${update.field_name || 'N/A'}</strong></td>
                                                            <td><span class="text-danger">${update.old_value || 'kosong'}</span></td>
                                                            <td><span class="text-success">${update.new_value || 'kosong'}</span></td>
                                                            <td>${new Date(update.created_at).toLocaleString('id-ID')}</td>
                                                            <td class="text-center">
                                                                <button class="btn btn-sm btn-outline-success me-1" 
                                                                    onclick="approveFieldChange(${update.id})">
                                                                    <i class="fas fa-check"></i>
                                                                </button>
                                                                <button class="btn btn-sm btn-outline-danger" 
                                                                    onclick="rejectFieldChange(${update.id})">
                                                                    <i class="fas fa-times"></i>
                                                                </button>
                                                            </td>
                                                        </tr>
                                                    `).join('')}
                                                </tbody>
                                            </table>
                                        </div>
                                    </div>
                                    <div class="modal-footer">
                                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Tutup</button>
                                        <button type="button" class="btn btn-success" onclick="approveAllChanges(${personnelId}); closeUpdateModal();">
                                            <i class="fas fa-check"></i> Setujui Semua
                                        </button>
                                        <button type="button" class="btn btn-danger" onclick="rejectAllChanges(${personnelId}, '${personnelInfo.nama}'); closeUpdateModal();">
                                            <i class="fas fa-times"></i> Tolak Semua
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>
                    `;
                    
                    // Hapus modal lama jika ada
                    const oldModal = document.getElementById('updateDetailModal');
                    if (oldModal) {
                        oldModal.remove();
                    }
                    
                    // Tambahkan modal ke body
                    document.body.insertAdjacentHTML('beforeend', modalContent);
                    
                    // Tampilkan modal
                    const modal = new bootstrap.Modal(document.getElementById('updateDetailModal'));
                    modal.show();
                } else {
                    showToast('Gagal memuat detail perubahan: ' + (data.message || 'Unknown error'), 'error');
                }
            } catch (error) {
                console.error('Error loading update details:', error);
                showToast('Terjadi kesalahan saat memuat detail perubahan', 'error');
            }
        }
        
        function closeUpdateModal() {
            const modal = bootstrap.Modal.getInstance(document.getElementById('updateDetailModal'));
            if (modal) {
                modal.hide();
            }
        }

        // Users management
        // Variabel global untuk menyimpan state pagination dan search
        let currentUserPage = 1;
        let userSearchTerm = '';

        // Flag to use minimal API as fallback
        let useMinimalAPI = false;
        
        async function loadAllUsers(page = 1, search = '', useMinimal = false) {
            try {
                // Update variabel global
                currentUserPage = page;
                userSearchTerm = search;
                useMinimalAPI = useMinimal;
                
                console.log(`Loading users - Page: ${page}, Search: "${search}", UseMinimal: ${useMinimal}`);
                
                // Build the URL with query parameters
                let url;
                
                if (useMinimal) {
                    // Use minimal API endpoint without pagination
                    url = new URL('../../api/admin/get-users-minimal.php', window.location.origin);
                } else {
                    // Use full API with pagination
                    url = new URL('../../api/admin/get-all-users.php', window.location.origin);
                    url.searchParams.set('page', page.toString());
                    url.searchParams.set('limit', '10'); // 10 users per page
                    
                    if (search.trim() !== '') {
                        url.searchParams.set('search', search);
                    }
                }
                
                console.log(`Requesting URL: ${url.toString()}`);
                
                // Show loading indicator
                document.getElementById('usersTableContainer').innerHTML = '<div class="loading">Memuat data pengguna...</div>';
                
                const response = await fetch(url);
                
                // Check if response is OK
                if (!response.ok) {
                    throw new Error(`Server responded with status: ${response.status}`);
                }
                
                // Check if response has content
                const contentType = response.headers.get("content-type");
                if (!contentType || !contentType.includes("application/json")) {
                    const text = await response.text();
                    console.error('Server returned non-JSON response:', text);
                    throw new Error('Server returned non-JSON response');
                }
                
                const data = await response.json();
                console.log('Response data:', data);
                
                if (data.success) {
                    displayUsersTable(data.data);
                    
                    // Only show pagination when using full API
                    if (!useMinimalAPI && data.pagination) {
                        displayPagination(data.pagination);
                    } else if (useMinimalAPI) {
                        // Show notice when using minimal API
                        document.getElementById('usersPagination').innerHTML = `
                            <div class="alert alert-info mt-3">
                                <i class="fas fa-info-circle"></i> 
                                Menggunakan mode dasar (tanpa paginasi dan pencarian). 
                                <button class="btn btn-sm btn-outline-primary ml-2" onclick="loadAllUsers(1, '', false)">
                                    Coba Mode Lengkap
                                </button>
                            </div>`;
                    }
                } else {
                    showToast('Gagal memuat data pengguna: ' + data.message, 'error');
                    document.getElementById('usersTableContainer').innerHTML = `
                        <div class="alert alert-danger">
                            Gagal memuat data pengguna: ${data.message}
                            ${data.error ? '<br>Detail error: ' + data.error : ''}
                        </div>`;
                }
            } catch (error) {
                console.error('Error loading users:', error);
                showToast('Terjadi kesalahan saat memuat data pengguna: ' + error.message, 'error');
                
                // If we're already using the minimal API or if this is a second failure, show error
                if (useMinimalAPI) {
                    document.getElementById('usersTableContainer').innerHTML = `
                        <div class="alert alert-danger">
                            <h5>Terjadi kesalahan saat memuat data</h5>
                            <p>Detail error: ${error.message}</p>
                            <hr>
                            <p class="mb-0">Silakan coba salah satu opsi berikut:</p>
                            <div class="mt-2">
                                <button class="btn btn-sm btn-primary btn-retry" data-page="${currentUserPage}" data-search="${userSearchTerm}">
                                    <i class="fas fa-sync-alt"></i> Coba Lagi
                                </button>
                                <button class="btn btn-sm btn-secondary" onclick="loadAllUsers(1, '')">
                                    <i class="fas fa-times"></i> Reset Filter
                                </button>
                            </div>
                            <div class="mt-3">
                                <a href="../../debug/check-session.php" class="btn btn-sm btn-info" target="_blank">
                                    <i class="fas fa-bug"></i> Debug Session
                                </a>
                            </div>
                        </div>`;
                } else {
                    // Try minimal API as fallback
                    document.getElementById('usersTableContainer').innerHTML = `
                        <div class="alert alert-warning">
                            <h5>Terjadi kesalahan saat memuat data</h5>
                            <p>Mencoba metode alternatif untuk memuat data...</p>
                            <div class="progress mt-2">
                                <div class="progress-bar progress-bar-striped progress-bar-animated" style="width: 100%"></div>
                            </div>
                        </div>`;
                    
                    // Wait a second and try minimal API
                    setTimeout(() => {
                        loadAllUsers(1, '', true);
                    }, 1000);
                }
            }
        }
        
        function displayPagination(pagination) {
            const paginationContainer = document.getElementById('usersPagination');
            
            if (!pagination || pagination.totalPages <= 1) {
                paginationContainer.innerHTML = '';
                return;
            }
            
            // Generate pagination links
            let paginationHtml = '<ul class="pagination">';
            
            // Escape search term for JavaScript
            const escapedSearchTerm = userSearchTerm.replace(/'/g, "\\'");
            
            // Previous button
            paginationHtml += `
                <li class="page-item ${pagination.currentPage <= 1 ? 'disabled' : ''}">
                    <a class="page-link" href="#" onclick="event.preventDefault(); ${pagination.currentPage > 1 ? 'loadAllUsers(' + (pagination.currentPage - 1) + ', \'' + escapedSearchTerm + '\')' : ''}" aria-label="Previous">
                        <span aria-hidden="true">&laquo;</span>
                    </a>
                </li>
            `;
            
            // Page numbers
            const maxVisiblePages = 5;
            let startPage = Math.max(1, pagination.currentPage - Math.floor(maxVisiblePages / 2));
            let endPage = Math.min(pagination.totalPages, startPage + maxVisiblePages - 1);
            
            // Adjust start page if we're near the end
            if (endPage - startPage + 1 < maxVisiblePages) {
                startPage = Math.max(1, endPage - maxVisiblePages + 1);
            }
            
            // First page if not in range
            if (startPage > 1) {
                paginationHtml += `
                    <li class="page-item">
                        <a class="page-link" href="#" onclick="event.preventDefault(); loadAllUsers(1, '${escapedSearchTerm}')">1</a>
                    </li>
                `;
                
                if (startPage > 2) {
                    paginationHtml += '<li class="page-item disabled"><span class="page-link">...</span></li>';
                }
            }
            
            // Page numbers
            for (let i = startPage; i <= endPage; i++) {
                paginationHtml += `
                    <li class="page-item ${i === pagination.currentPage ? 'active' : ''}">
                        <a class="page-link" href="#" onclick="event.preventDefault(); loadAllUsers(${i}, '${escapedSearchTerm}')">${i}</a>
                    </li>
                `;
            }
            
            // Last page if not in range
            if (endPage < pagination.totalPages) {
                if (endPage < pagination.totalPages - 1) {
                    paginationHtml += '<li class="page-item disabled"><span class="page-link">...</span></li>';
                }
                
                paginationHtml += `
                    <li class="page-item">
                        <a class="page-link" href="#" onclick="event.preventDefault(); loadAllUsers(${pagination.totalPages}, '${escapedSearchTerm}')">${pagination.totalPages}</a>
                    </li>
                `;
            }
            
            // Next button
            paginationHtml += `
                <li class="page-item ${pagination.currentPage >= pagination.totalPages ? 'disabled' : ''}">
                    <a class="page-link" href="#" onclick="event.preventDefault(); ${pagination.currentPage < pagination.totalPages ? 'loadAllUsers(' + (pagination.currentPage + 1) + ', \'' + escapedSearchTerm + '\')' : ''}" aria-label="Next">
                        <span aria-hidden="true">&raquo;</span>
                    </a>
                </li>
            `;
            
            paginationHtml += '</ul>';
            
            paginationContainer.innerHTML = paginationHtml;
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
                                <th>Aksi</th>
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
                                    <td>
                                        ${user.role !== 'admin' ? `
                                            <button data-user-id="${user.id}" 
                                                    data-username="${user.username.replace(/"/g, '&quot;')}" 
                                                    class="btn btn-warning btn-sm me-2 btn-update-password">
                                                <i class="fas fa-key"></i> Ganti Password
                                            </button>
                                            <button data-user-id="${user.id}" 
                                                    data-username="${user.username.replace(/"/g, '&quot;')}" 
                                                    class="btn btn-danger btn-sm btn-delete-user">
                                                <i class="fas fa-trash"></i> Hapus
                                            </button>
                                        ` : ''}
                                    </td>
                                </tr>
                            `).join('')}
                        </tbody>
                    </table>
                </div>
            `;
            
            container.innerHTML = tableHtml;
            
            // Tambahkan event listeners untuk tombol-tombol
            container.querySelectorAll('.btn-update-password').forEach(button => {
                button.addEventListener('click', async function() {
                    const userId = this.dataset.userId;
                    const username = this.dataset.username;
                    
                    const { value: formValues } = await Swal.fire({
                        title: `Update Password - ${username}`,
                        html: `
                            <div class="mb-3">
                                <input type="password" id="newPassword" class="swal2-input" placeholder="Password Baru">
                            </div>
                            <div class="mb-3">
                                <input type="password" id="confirmNewPassword" class="swal2-input" placeholder="Konfirmasi Password">
                            </div>
                        `,
                        focusConfirm: false,
                        showCancelButton: true,
                        cancelButtonText: 'Batal',
                        confirmButtonText: 'Update',
                        preConfirm: () => {
                            const newPassword = document.getElementById('newPassword').value;
                            const confirmNewPassword = document.getElementById('confirmNewPassword').value;
                            
                            if (!newPassword || !confirmNewPassword) {
                                Swal.showValidationMessage('Semua field harus diisi');
                                return false;
                            }
                            
                            if (newPassword !== confirmNewPassword) {
                                Swal.showValidationMessage('Password tidak cocok');
                                return false;
                            }
                            
                            return { newPassword };
                        }
                    });

                    if (!formValues) return;

                    const loadingSpinner = showLoadingSpinner();
                    
                    try {
                        const formData = new FormData();
                        formData.append('userId', userId);
                        formData.append('newPassword', formValues.newPassword);

                        const response = await fetch('../../api/admin/update_user_password.php', {
                            method: 'POST',
                            body: formData
                        });

                        await handleApiResponse(response, () => {
                            loadAllUsers(); // Refresh data setelah berhasil
                        });
                    } catch (error) {
                        console.error('Error:', error);
                        Swal.fire({
                            icon: 'error',
                            title: 'Error',
                            text: 'Terjadi kesalahan saat mengupdate password'
                        });
                    } finally {
                        loadingSpinner.close();
                    }
                });
            });

            container.querySelectorAll('.btn-delete-user').forEach(button => {
                button.addEventListener('click', async function() {
                    const userId = this.dataset.userId;
                    const username = this.dataset.username;
                    
                    const result = await Swal.fire({
                        title: 'Hapus User',
                        html: `Apakah Anda yakin ingin menghapus user <strong>${username}</strong>?<br>Tindakan ini tidak dapat dibatalkan.`,
                        icon: 'warning',
                        showCancelButton: true,
                        confirmButtonText: 'Ya, Hapus',
                        cancelButtonText: 'Batal',
                        confirmButtonColor: '#dc3545',
                        reverseButtons: true
                    });

                    if (!result.isConfirmed) return;

                    const loadingSpinner = showLoadingSpinner();
                    
                    try {
                        const formData = new FormData();
                        formData.append('user_id', userId);

                        const response = await fetch('../../api/admin/delete_user.php', {
                            method: 'POST',
                            body: formData
                        });

                        const result = await handleApiResponse(response, () => {
                            loadAllUsers(); // Refresh data setelah berhasil
                        });
                        
                        // Log untuk debugging
                        console.log('API Response:', result);
                        
                        // Jika operasi gagal, tampilkan pesan error yang lebih detail
                        if (!result.success && result.debug) {
                            console.error('Debug info:', result.debug);
                        }
                    } catch (error) {
                        console.error('Error:', error);
                        Swal.fire({
                            icon: 'error',
                            title: 'Error',
                            text: 'Terjadi kesalahan saat menghapus user: ' + error.message
                        });
                    } finally {
                        loadingSpinner.close();
                    }
                });
            });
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
        
        // Fungsi untuk menampilkan loading spinner menggunakan SweetAlert
        function showLoadingSpinner(message = 'Memproses...') {
            return Swal.fire({
                title: message,
                allowOutsideClick: false,
                allowEscapeKey: false,
                showConfirmButton: false,
                didOpen: () => {
                    Swal.showLoading();
                },
                // Agar fungsi close() dapat dipanggil
                close: function() {
                    Swal.close();
                }
            });
        }
        
        // Fungsi untuk menangani respons API
        async function handleApiResponse(response, successCallback) {
            const responseData = await response.json();
            
            if (response.ok && responseData.success === true) {
                Swal.fire({
                    icon: 'success',
                    title: 'Berhasil',
                    text: responseData.message || 'Operasi berhasil dilakukan',
                    timer: 2000,
                    showConfirmButton: false
                });
                
                if (typeof successCallback === 'function') {
                    successCallback(responseData);
                }
            } else {
                Swal.fire({
                    icon: 'error',
                    title: 'Error',
                    text: responseData.message || 'Terjadi kesalahan'
                });
            }
            
            return responseData;
        }

        // Approval functions
        // Fungsi untuk menyetujui data personel
        async function approvePersonnel(personnelId) {
            // Gunakan SweetAlert2 untuk konfirmasi
            Swal.fire({
                title: 'Setujui semua perubahan data?',
                html: `
                    <div class="alert alert-info text-left mb-3">
                        <i class="fas fa-info-circle me-2"></i>
                        Tindakan ini akan <strong>menyetujui SEMUA perubahan data</strong> untuk personel ini.
                        Pastikan Anda yakin sebelum melanjutkan.
                    </div>
                `,
                icon: 'question',
                showCancelButton: true,
                confirmButtonColor: '#28a745',
                cancelButtonColor: '#6c757d',
                confirmButtonText: '<i class="fas fa-check-circle"></i> Setujui Semua',
                cancelButtonText: 'Batal',
                showClass: {
                    popup: 'animate__animated animate__fadeInDown'
                },
                hideClass: {
                    popup: 'animate__animated animate__fadeOutUp'
                }
            }).then(async (result) => {
                if (result.isConfirmed) {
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
                            showToast('Semua perubahan data personel berhasil disetujui', 'success');
                            loadPendingApprovals();
                            closeDetailModal();
                        } else {
                            showToast('Gagal menyetujui data: ' + data.message, 'error');
                        }
                    } catch (error) {
                        console.error('Error approving personnel:', error);
                        showToast('Terjadi kesalahan saat menyetujui data', 'error');
                    }
                }
            });
        }
        
        // Alias untuk pendekatan yang konsisten dengan UI
        function approveAllChanges(personnelId) {
            approvePersonnel(personnelId);
        }
        
        function rejectAllChanges(personnelId, personnelName) {
            rejectPersonnelWithReason(personnelId, personnelName);
        }
        
        // Fungsi untuk menolak data dengan alasan wajib diisi
        async function rejectPersonnelWithReason(personnelId, personnelName) {
            // Gunakan SweetAlert2 untuk form input alasan
            Swal.fire({
                title: `Tolak SEMUA perubahan data personel?`,
                html: `
                    <div class="alert alert-warning text-left mb-3">
                        <i class="fas fa-exclamation-triangle me-2"></i>
                        Tindakan ini akan <strong>menolak SEMUA perubahan data</strong> untuk personel <strong>${personnelName}</strong>. 
                        Pastikan Anda yakin sebelum melanjutkan.
                    </div>
                    <div class="form-group">
                        <label for="reject-reason" class="swal2-label">Alasan penolakan <span class="text-danger">*</span></label>
                        <textarea id="reject-reason" class="form-control" rows="3" placeholder="Masukkan alasan penolakan" required></textarea>
                        <small class="form-text text-muted">Alasan ini akan diterapkan ke semua perubahan data.</small>
                    </div>
                `,
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#d33',
                cancelButtonColor: '#6c757d',
                confirmButtonText: '<i class="fas fa-times-circle"></i> Tolak Semua Data',
                cancelButtonText: 'Batal',
                focusConfirm: false,
                showClass: {
                    popup: 'animate__animated animate__fadeInDown'
                },
                hideClass: {
                    popup: 'animate__animated animate__fadeOutUp'
                },
                preConfirm: () => {
                    const reason = document.getElementById('reject-reason').value;
                    if (!reason.trim()) {
                        Swal.showValidationMessage('Alasan penolakan wajib diisi!');
                        return false;
                    }
                    return reason;
                }
            }).then(async (result) => {
                if (result.isConfirmed) {
                    const rejectReason = result.value;
                    
                    try {
                        const response = await fetch('../../api/admin/approve-personnel.php', {
                            method: 'POST',
                            headers: { 'Content-Type': 'application/json' },
                            body: JSON.stringify({ 
                                personnel_id: personnelId, 
                                action: 'reject',
                                comment: rejectReason
                            })
                        });
                        
                        const data = await response.json();
                        if (data.success) {
                            showToast('Semua perubahan data personel berhasil ditolak', 'success');
                            loadPendingApprovals();
                        } else {
                            showToast('Gagal menolak data: ' + data.message, 'error');
                        }
                    } catch (error) {
                        console.error('Error rejecting personnel:', error);
                        showToast('Terjadi kesalahan saat menolak data', 'error');
                    }
                }
            });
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
        
        // Fungsi untuk menolak perubahan data dengan alasan wajib diisi
        async function rejectUpdatesWithReason(personnelId, personnelName) {
            // Gunakan SweetAlert2 untuk form input alasan
            Swal.fire({
                title: `Tolak perubahan data ${personnelName}?`,
                input: 'textarea',
                inputLabel: 'Alasan penolakan:',
                inputPlaceholder: 'Masukkan alasan penolakan...',
                inputAttributes: {
                    'aria-label': 'Alasan penolakan',
                    'style': 'height: 100px'
                },
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#d33',
                cancelButtonColor: '#6c757d',
                confirmButtonText: 'Tolak Perubahan',
                cancelButtonText: 'Batal',
                showLoaderOnConfirm: true,
                preConfirm: (reason) => {
                    if (!reason || reason.trim() === '') {
                        Swal.showValidationMessage('Alasan penolakan wajib diisi!');
                        return false;
                    }
                    return reason;
                }
            }).then(async (result) => {
                if (result.isConfirmed) {
                    const rejectReason = result.value;
                    
                    try {
                        const response = await fetch('../../api/admin/manage-updates.php', {
                            method: 'POST',
                            headers: { 'Content-Type': 'application/json' },
                            body: JSON.stringify({ 
                                personnel_id: personnelId, 
                                action: 'reject',
                                comment: rejectReason
                            })
                        });
                        
                        const data = await response.json();
                        if (data.success) {
                            showToast('Perubahan data berhasil ditolak', 'success');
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
            });
        }

        function refreshDocuments() {
            loadDocumentStats();
            loadDocuments();
            showToast('Data dokumen telah diperbarui', 'success');
        }

        // Modal Tambah Pengguna
        const addUserModal = `
        <div class="modal fade" id="addUserModal" tabindex="-1">
            <div class="modal-dialog">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title">Tambah Pengguna Baru</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <form id="addUserForm">
                            <div class="mb-3">
                                <label for="username" class="form-label">Username</label>
                                <input type="text" class="form-control" id="username" name="username" required>
                            </div>
                            <div class="mb-3">
                                <label for="password" class="form-label">Password</label>
                                <input type="password" class="form-control" id="password" name="password" required>
                            </div>
                            <div class="mb-3">
                                <label for="confirmPassword" class="form-label">Konfirmasi Password</label>
                                <input type="password" class="form-control" id="confirmPassword" name="confirmPassword" required>
                                <div class="invalid-feedback">Password tidak cocok</div>
                            </div>
                        </form>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                        <button type="button" class="btn btn-primary" onclick="submitAddUser()">Simpan</button>
                    </div>
                </div>
            </div>
        </div>`;

        // Tambahkan modal ke body
        document.body.insertAdjacentHTML('beforeend', addUserModal);

        function showAddUserModal() {
            const modal = new bootstrap.Modal(document.getElementById('addUserModal'));
            modal.show();
        }

        async function submitAddUser() {
            const form = document.getElementById('addUserForm');
            const password = document.getElementById('password').value;
            const confirmPassword = document.getElementById('confirmPassword').value;
            
            // Reset validasi sebelumnya
            document.getElementById('confirmPassword').classList.remove('is-invalid');
            
            // Validasi password match
            if (password !== confirmPassword) {
                document.getElementById('confirmPassword').classList.add('is-invalid');
                return;
            }

            if (!form.checkValidity()) {
                form.reportValidity();
                return;
            }

            const formData = new FormData(form);
            try {
                const response = await fetch('../../api/admin/add_user.php', {
                    method: 'POST',
                    body: formData
                });
                
                // Log response status untuk debugging
                console.log('Response status:', response.status);
                
                const data = await response.json();
                console.log('Response data:', data);  // Log response data
                
                if (data.success) {
                    // Tampilkan pesan sukses
                    showToast(data.message || 'Pengguna berhasil ditambahkan', 'success');
                    
                    // Tutup modal
                    const modal = bootstrap.Modal.getInstance(document.getElementById('addUserModal'));
                    modal.hide();
                    
                    // Reset form
                    form.reset();
                    
                    // Reload halaman setelah delay singkat
                    setTimeout(() => {
                        location.reload();
                    }, 1500);
                } else {
                    // Tampilkan pesan error dari server
                    showToast(data.message || 'Gagal menambahkan pengguna', 'error');
                }
            } catch (error) {
                console.error('Error details:', error);
                
                // Cek apakah error terjadi karena masalah parsing JSON
                if (error instanceof SyntaxError) {
                    showToast('Terjadi kesalahan pada respons server', 'error');
                } else {
                    showToast('Terjadi kesalahan saat menambahkan pengguna. Silakan coba lagi.', 'error');
                }
            }
        }

        // Fungsi untuk update password
        async function updatePassword(userId, username) {
            const { value: formValues } = await Swal.fire({
                title: `Update Password - ${username}`,
                html: `
                    <input type="password" id="newPassword" class="swal2-input" placeholder="Password Baru">
                    <input type="password" id="confirmNewPassword" class="swal2-input" placeholder="Konfirmasi Password">
                `,
                focusConfirm: false,
                showCancelButton: true,
                cancelButtonText: 'Batal',
                confirmButtonText: 'Update',
                preConfirm: () => {
                    const newPassword = document.getElementById('newPassword').value;
                    const confirmNewPassword = document.getElementById('confirmNewPassword').value;
                    
                    if (!newPassword || !confirmNewPassword) {
                        Swal.showValidationMessage('Semua field harus diisi');
                        return false;
                    }
                    
                    if (newPassword !== confirmNewPassword) {
                        Swal.showValidationMessage('Password tidak cocok');
                        return false;
                    }
                    
                    return { newPassword };
                }
            });

            if (!formValues) return;

            const formData = new FormData();
            formData.append('userId', userId);
            formData.append('newPassword', formValues.newPassword);

            try {
                const response = await fetch('../../api/admin/update_user_password.php', {
                    method: 'POST',
                    body: formData
                });
                const data = await response.json();
                
                if (data.success) {
                    showToast(data.message, 'success');
                } else {
                    showToast(data.message, 'error');
                }
            } catch (error) {
                console.error('Error:', error);
                showToast('Terjadi kesalahan saat mengupdate password', 'error');
            }
        }

        // Fungsi untuk menghapus user
        async function deleteUser(userId, username) {
            const result = await Swal.fire({
                title: 'Hapus User',
                text: `Apakah Anda yakin ingin menghapus user "${username}"?`,
                icon: 'warning',
                showCancelButton: true,
                confirmButtonText: 'Ya, Hapus',
                cancelButtonText: 'Batal',
                confirmButtonColor: '#d33'
            });

            if (!result.isConfirmed) return;

            const formData = new FormData();
            formData.append('userId', userId);

            try {
                const response = await fetch('../../api/admin/delete_user.php', {
                    method: 'POST',
                    body: formData
                });
                const data = await response.json();
                
                if (data.success) {
                    showToast(data.message, 'success');
                    setTimeout(() => {
                        location.reload();
                    }, 1500);
                } else {
                    showToast(data.message, 'error');
                }
            } catch (error) {
                console.error('Error:', error);
                showToast('Terjadi kesalahan saat menghapus user', 'error');
            }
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
                                    `<img src="../../assets/uploads/${person.foto}" alt="${person.nama}" onerror="this.style.display='none'; this.parentElement.innerHTML='${initials.toUpperCase()}';">` :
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

        // Initialize export modal handler
        function initExportHandlers() {
            // Always show matra filter for both export types
            document.getElementById('matraFilter').style.display = 'block';
            
            // For backwards compatibility, keep the event listeners
            document.querySelectorAll('input[name="export_type"]').forEach(radio => {
                radio.addEventListener('change', function() {
                    // Always keep the filter visible regardless of export type
                    document.getElementById('matraFilter').style.display = 'block';
                });
            });
        }

        // Initialize matra distribution chart
        async function initMatraChart() {
            const canvas = document.getElementById('matraChart');
            if (!canvas) return; // Keluar jika elemen tidak ditemukan
            
            try {
                const response = await fetch('../../api/get_matra_distribution.php');
                if (!response.ok) throw new Error('Failed to fetch data');
                
                const data = await response.json();
                if (!data || !Array.isArray(data)) throw new Error('Invalid data format');
                
                if (matraChart) {
                    matraChart.destroy();
                }

                const ctx = canvas.getContext('2d');
                matraChart = new Chart(ctx, {
                    type: 'pie',
                    data: {
                        labels: data.map(item => item.matra),
                        datasets: [{
                            data: data.map(item => item.count),
                            backgroundColor: [
                                '#4e73df', // TNI AD
                                '#1cc88a', // TNI AU
                                '#36b9cc', // TNI AL
                                '#f6c23e'  // POLRI
                            ]
                        }]
                    },
                    options: {
                        maintainAspectRatio: false,
                        plugins: {
                            legend: {
                                position: 'right'
                            }
                        }
                    }
                });
            } catch (error) {
                console.error('Error initializing matra chart:', error);
                // Tampilkan pesan error yang user-friendly
                const errorMessage = `
                    <div class="alert alert-danger text-center">
                        <i class="fas fa-exclamation-circle"></i>
                        Gagal memuat grafik distribusi matra. 
                        <br>
                        Silakan refresh halaman atau hubungi administrator.
                    </div>`;
                canvas.insertAdjacentHTML('afterend', errorMessage);
            }
        }
        
        // Initialize
        document.addEventListener('DOMContentLoaded', function() {
            // Load initial data - memuat updates terlebih dahulu agar logic pengecekan berfungsi
            loadPendingUpdates();     // Memuat perubahan data terlebih dahulu
            loadPendingApprovals();   // Kemudian memuat data persetujuan (akan disembunyikan jika ada perubahan data)
            loadStatisticsCards();
            loadBirthdayStats();      // Memuat statistik ulang tahun
            
            // Pastikan container diupdate setelah semua data dimuat
            setTimeout(updateApprovalContainers, 500);
            
            // Initialize new components
            initExportHandlers();
            initMatraChart();
            
            // Initialize user search and pagination
            initUserSearch();
            
            // Auto-refresh every 30 seconds
            setInterval(() => {
                if (currentSection === 'overview') {
                    loadPendingUpdates();     // Memuat perubahan data terlebih dahulu
                    loadPendingApprovals();   // Kemudian memuat data persetujuan
                    loadStatisticsCards();
                    initMatraChart();
                } else if (currentSection === 'personnel') {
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
        
        // Initialize user search functionality
        function initUserSearch() {
            // Get search input and button
            const searchInput = document.getElementById('userSearchInput');
            const searchBtn = document.getElementById('userSearchBtn');
            
            if (!searchInput || !searchBtn) {
                console.error('Search elements not found');
                return;
            }
            
            // Add click event listener to search button
            searchBtn.addEventListener('click', function() {
                const searchTerm = searchInput.value.trim();
                loadAllUsers(1, searchTerm);
            });
            
            // Add enter key press event listener to search input
            searchInput.addEventListener('keypress', function(event) {
                if (event.key === 'Enter') {
                    event.preventDefault();
                    const searchTerm = searchInput.value.trim();
                    loadAllUsers(1, searchTerm);
                }
            });
            
            // Add retry button functionality for error cases
            document.getElementById('usersTableContainer').addEventListener('click', function(e) {
                if (e.target && e.target.classList.contains('btn-retry')) {
                    e.preventDefault();
                    loadAllUsers(currentUserPage, userSearchTerm);
                }
            });
        }

        // Fungsi untuk modal perubahan data
        function toggleAllChanges() {
            const selectAllCheckbox = document.getElementById('selectAllChanges');
            if (!selectAllCheckbox) return;
            
            const checkboxes = document.querySelectorAll('.change-checkbox');
            checkboxes.forEach(checkbox => {
                checkbox.checked = selectAllCheckbox.checked;
            });
            
            updateSelectionStatus();
        }

        function updateSelectionStatus() {
            const selectedCheckboxes = document.querySelectorAll('.change-checkbox:checked');
            const selectedCount = selectedCheckboxes.length;
            const actionsBar = document.getElementById('selectedActionsBar');
            const countInfo = document.getElementById('selectedCountInfo');
            
            if (selectedCount > 0) {
                actionsBar.style.display = 'block';
                countInfo.textContent = `${selectedCount} item dipilih`;
            } else {
                actionsBar.style.display = 'none';
            }
        }

        async function processSelectedChanges(action, reason = '') {
            const selectedCheckboxes = document.querySelectorAll('.change-checkbox:checked');
            if (selectedCheckboxes.length === 0) {
                showToast('Pilih perubahan yang ingin diproses terlebih dahulu', 'warning');
                return;
            }
            
            // Validasi alasan penolakan jika actionnya adalah reject
            if (action === 'reject' && (!reason || reason.trim() === '')) {
                showToast('Alasan penolakan wajib diisi!', 'error');
                return;
            }
            
            const changeIds = Array.from(selectedCheckboxes).map(cb => cb.value);
            
            try {
                console.log(`Mengirim ${action} dengan alasan: "${reason}"`); // Debugging
                const response = await fetch('../../api/admin/approve-bulk-changes.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ 
                        change_ids: changeIds, 
                        action: action,
                        comment: reason
                    })
                });
                
                const data = await response.json();
                if (data.success) {
                    // Tandai baris perubahan sebagai disetujui/ditolak
                    changeIds.forEach(id => {
                        const row = document.getElementById(`change-row-${id}`);
                        if (row) {
                            row.classList.add(action === 'approve' ? 'table-success' : 'table-danger', 'fade-out');
                            setTimeout(() => {
                                row.remove();
                                updateSelectionStatus();
                            }, 1000);
                        }
                    });
                    
                    // Tampilkan notifikasi
                    const actionText = action === 'approve' ? 'disetujui' : 'ditolak';
                    showToast(`${changeIds.length} perubahan berhasil ${actionText}`, 'success');
                    
                    // Periksa apakah masih ada perubahan tersisa
                    const remainingChanges = document.querySelectorAll('.change-checkbox');
                    if (remainingChanges.length === 0) {
                        setTimeout(() => {
                            closeUpdateModal();
                            loadPendingChanges(); // Refresh daftar perubahan
                        }, 1500);
                    }
                } else {
                    showToast(`Gagal ${action === 'approve' ? 'menyetujui' : 'menolak'} perubahan: ${data.message}`, 'error');
                }
            } catch (error) {
                console.error('Error processing changes:', error);
                showToast('Terjadi kesalahan saat memproses perubahan', 'error');
            }
        }

        function handleRejectSelected() {
            const selectedCheckboxes = document.querySelectorAll('.change-checkbox:checked');
            if (selectedCheckboxes.length === 0) {
                showToast('Tidak ada perubahan yang dipilih', 'warning');
                return;
            }
            
            Swal.fire({
                title: 'Tolak Perubahan yang Dipilih',
                input: 'textarea',
                inputLabel: 'Masukkan alasan penolakan:',
                inputPlaceholder: 'Alasan penolakan...',
                inputAttributes: {
                    'aria-label': 'Alasan penolakan',
                    'style': 'height: 100px',
                    required: 'required',
                    'aria-required': 'true'
                },
                inputValidator: (value) => {
                    if (!value || !value.trim()) {
                        return 'Alasan penolakan wajib diisi!';
                    }
                    return null;
                },
                showCancelButton: true,
                confirmButtonText: 'Tolak',
                cancelButtonText: 'Batal',
                confirmButtonColor: '#d33',
                showLoaderOnConfirm: true,
                preConfirm: (reason) => {
                    if (!reason || reason.trim() === '') {
                        Swal.showValidationMessage('Alasan penolakan harus diisi!');
                        return false;
                    }
                    return reason;
                }
            }).then((result) => {
                if (result.isConfirmed) {
                    console.log('Input alasan penolakan:', result.value);
                    processSelectedChanges('reject', result.value);
                }
            });
        }

        // Alias functions for backward compatibility
        function approveAllChanges(personnelId) {
            Swal.fire({
                title: 'Setujui Semua Perubahan',
                text: 'Anda yakin ingin menyetujui semua perubahan data ini?',
                icon: 'question',
                showCancelButton: true,
                confirmButtonColor: '#28a745',
                cancelButtonColor: '#6c757d',
                confirmButtonText: 'Ya, Setujui',
                cancelButtonText: 'Batal'
            }).then((result) => {
                if (result.isConfirmed) {
                    approveUpdates(personnelId);
                }
            });
        }

        // Fungsi ini dihapus karena duplikat dengan function rejectAllChanges di atas

        // Fungsi ini telah diintegrasikan langsung ke dalam rejectFieldChange()
        // dan tidak digunakan lagi untuk menghindari duplikasi kode
    </script>
</body>
</html>
