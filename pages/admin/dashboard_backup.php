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

// Also get MySQLi connection for compatibility
$conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);

// Check MySQLi connection
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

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
    $stmt = $pdo->query("SELECT COUNT(*) as total FROM activity_log WHERE created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)");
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

        /* Custom styles for pending changes section */
        .pending-changes-section {
            background: linear-gradient(135deg, #fff3cd 0%, #ffeeba 100%);
            border: 1px solid #ffc107;
            border-radius: 8px;
            padding: 15px;
            margin-top: 15px;
        }

        /* Additional styles for better UI */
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

        .btn-warning {
            background: linear-gradient(135deg, #ffc107, #e0a800);
            color: #212529;
        }

        .btn-danger {
            background: linear-gradient(135deg, #dc3545, #c82333);
            color: white;
        }

        .btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(0,0,0,0.15);
        }

        .loading {
            text-align: center;
            padding: 40px;
            color: #6c757d;
            font-style: italic;
        }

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

        .action-buttons {
            display: flex;
            gap: 5px;
        }

        .btn-sm {
            padding: 6px 12px;
            font-size: 0.875rem;
            border-radius: 6px;
            border: none;
            cursor: pointer;
            transition: all 0.3s ease;
        }

        .btn-download {
            background: #28a745;
            color: white;
        }

        .btn-delete {
            background: #dc3545;
            color: white;
        }

        .btn-sm:hover {
            transform: translateY(-1px);
            box-shadow: 0 3px 10px rgba(0,0,0,0.2);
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

        .pending-changes-section h4 {
            color: #856404;
            margin-bottom: 15px;
            font-size: 1.1rem;
        }

        .pending-changes-list {
            display: flex;
            flex-direction: column;
            gap: 10px;
        }

        .pending-change-item {
            background: rgba(255, 255, 255, 0.7);
            border-radius: 6px;
            padding: 12px;
            border-left: 3px solid #ffc107;
        }

        .change-field-name {
            font-weight: 600;
            color: #495057;
            margin-bottom: 5px;
            font-size: 0.9rem;
        }

        .change-comparison {
            display: flex;
            align-items: center;
            gap: 8px;
            flex-wrap: wrap;
        }

        .old-value {
            color: #dc3545;
            text-decoration: line-through;
            opacity: 0.8;
            font-size: 0.85rem;
        }

        .new-value {
            color: #28a745;
            font-weight: 500;
            font-size: 0.85rem;
        }

        .change-arrow {
            color: #6c757d;
            font-size: 0.7rem;
            margin: 0 2px;
        }

        /* User Group Styles */
        .user-group-header {
            background: linear-gradient(135deg, #e3f2fd 0%, #bbdefb 100%);
            border-left: 4px solid #2196f3 !important;
        }

        .user-group-header-cell {
            padding: 12px 15px !important;
            border: none !important;
            vertical-align: middle !important;
        }

        .user-group-info {
            display: flex;
            align-items: center;
            gap: 8px;
            font-size: 0.95rem;
        }

        .user-group-info i {
            color: #2196f3;
            width: 16px;
        }

        .user-personnel-row {
            border-left: 2px solid #e0e0e0;
        }

        .user-personnel-row:hover {
            background-color: rgba(0, 123, 255, 0.05) !important;
        }

        .user-personnel-row td:first-child {
            border-left: 2px solid #e3f2fd;
        }

        .text-warning {
            color: #ffc107 !important;
        }

        /* Real-time updates styling */
        .realtime-badge {
            background: linear-gradient(45deg, #28a745, #20c997);
            color: white;
            padding: 2px 8px;
            border-radius: 12px;
            font-size: 0.7rem;
            font-weight: 600;
            margin-left: 10px;
            animation: pulse-green 2s infinite;
        }

        @keyframes pulse-green {
            0% { box-shadow: 0 0 0 0 rgba(40, 167, 69, 0.7); }
            70% { box-shadow: 0 0 0 10px rgba(40, 167, 69, 0); }
            100% { box-shadow: 0 0 0 0 rgba(40, 167, 69, 0); }
        }

        .realtime-indicator {
            position: fixed;
            top: 80px;
            right: 20px;
            background: white;
            padding: 10px 15px;
            border-radius: 8px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            border-left: 4px solid #28a745;
            font-size: 0.85rem;
            z-index: 1000;
        }

        .realtime-indicator .status-dot {
            display: inline-block;
            width: 8px;
            height: 8px;
            background: #28a745;
            border-radius: 50%;
            margin-right: 8px;
            animation: blink 1.5s infinite;
        }

        @keyframes blink {
            0%, 50% { opacity: 1; }
            51%, 100% { opacity: 0.3; }
        }

        .stats-updated {
            animation: stats-pulse 2s ease-in-out;
        }

        @keyframes stats-pulse {
            0% { transform: scale(1); }
            50% { transform: scale(1.05); background-color: rgba(40, 167, 69, 0.1); }
            100% { transform: scale(1); }
        }

        .recent-submission {
            animation: highlight-new 3s ease-in-out;
        }

        @keyframes highlight-new {
            0% { background-color: rgba(40, 167, 69, 0.2); }
            100% { background-color: transparent; }
        }

        .badge {
            display: inline-block;
            padding: 0.25em 0.6em;
            font-size: 0.75em;
            font-weight: 700;
            line-height: 1;
            text-align: center;
            white-space: nowrap;
            vertical-align: baseline;
            border-radius: 0.25rem;
        }

        .badge-warning {
            color: #212529;
            background-color: #ffc107;
        }

        .action-buttons {
            display: flex;
            gap: 5px;
            align-items: center;
        }

        .submission-info {
            line-height: 1.3;
        }

        .submission-info small {
            display: block;
            font-size: 0.7rem;
        }

        .empty-state, .error-state {
            padding: 2rem;
            text-align: center;
        }

        .empty-state i, .error-state i {
            display: block;
            margin-bottom: 1rem;
        }

        .total-changes-count {
            font-size: 0.85rem;
            color: #6c757d;
            margin-top: 5px;
        }

        /* Responsive improvements for modal */
        @media (max-width: 768px) {
            .change-comparison {
                flex-direction: column;
                align-items: flex-start;
                gap: 4px;
            }
            
            .change-arrow {
                transform: rotate(90deg);
            }
        }

        /* Document Management Styles */
        .document-filters {
            display: flex;
            gap: 15px;
            margin: 20px 0;
            flex-wrap: wrap;
            align-items: center;
        }

        .document-filters select {
            padding: 8px 12px;
            border: 1px solid #ddd;
            border-radius: 6px;
            background: white;
            min-width: 150px;
        }

        .search-box {
            position: relative;
            max-width: 300px;
        }

        .search-box input {
            padding: 8px 35px 8px 12px;
            border: 1px solid #ddd;
            border-radius: 6px;
            width: 100%;
        }

        .search-box i {
            position: absolute;
            right: 12px;
            top: 50%;
            transform: translateY(-50%);
            color: #6c757d;
        }

        .documents-table-container {
            background: white;
            border-radius: 8px;
            overflow: hidden;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            margin: 20px 0;
        }

        .data-table {
            width: 100%;
            border-collapse: collapse;
        }

        .data-table th {
            background: #f8f9fa;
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

        .file-info {
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .file-icon {
            width: 32px;
            height: 32px;
            border-radius: 4px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 14px;
            color: white;
        }

        .file-icon.pdf { background: #dc3545; }
        .file-icon.jpg, .file-icon.jpeg, .file-icon.png { background: #28a745; }
        .file-icon.doc, .file-icon.docx { background: #007bff; }
        .file-icon.default { background: #6c757d; }

        .file-details h5 {
            margin: 0;
            font-size: 14px;
            font-weight: 500;
        }

        .file-details small {
            color: #6c757d;
            font-size: 12px;
        }

        .personnel-info {
            line-height: 1.4;
        }

        .personnel-name {
            font-weight: 500;
            color: #495057;
        }

        .personnel-details {
            font-size: 12px;
            color: #6c757d;
        }

        .doc-type-badge {
            display: inline-block;
            padding: 4px 8px;
            border-radius: 12px;
            font-size: 11px;
            font-weight: 500;
            text-transform: uppercase;
        }

        .doc-type-badge.identitas { background: #e3f2fd; color: #1976d2; }
        .doc-type-badge.pendidikan { background: #f3e5f5; color: #7b1fa2; }
        .doc-type-badge.sertifikat { background: #fff3e0; color: #f57c00; }
        .doc-type-badge.kepangkatan { background: #e8f5e8; color: #388e3c; }
        .doc-type-badge.keluarga { background: #fce4ec; color: #c2185b; }
        .doc-type-badge.administrasi { background: #f1f8e9; color: #689f38; }

        .action-buttons {
            display: flex;
            gap: 5px;
        }

        .btn-sm {
            padding: 4px 8px;
            font-size: 12px;
            border-radius: 4px;
            border: none;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 4px;
            text-decoration: none;
        }

        .btn-download {
            background: #28a745;
            color: white;
        }

        .btn-delete {
            background: #dc3545;
            color: white;
        }

        .btn-sm:hover {
            opacity: 0.8;
        }

        .pagination-container {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 15px 20px;
            background: #f8f9fa;
            border-top: 1px solid #dee2e6;
        }

        .pagination-info {
            font-size: 14px;
            color: #6c757d;
        }

        .pagination-buttons {
            display: flex;
            gap: 5px;
        }

        .pagination-btn {
            padding: 6px 12px;
            border: 1px solid #dee2e6;
            background: white;
            border-radius: 4px;
            cursor: pointer;
            text-decoration: none;
            color: #495057;
        }

        .pagination-btn:hover {
            background: #e9ecef;
        }

        .pagination-btn.active {
            background: #007bff;
            color: white;
            border-color: #007bff;
        }

        .pagination-btn:disabled {
            opacity: 0.5;
            cursor: not-allowed;
        }

        /* Modal Styles */
        .modal {
            display: none;
            position: fixed;
            z-index: 1000;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0,0,0,0.5);
        }

        .modal-content {
            background-color: white;
            margin: 5% auto;
            padding: 0;
            border-radius: 8px;
            width: 90%;
            max-width: 500px;
            box-shadow: 0 4px 20px rgba(0,0,0,0.3);
        }

        .modal-header {
            padding: 20px;
            border-bottom: 1px solid #dee2e6;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .modal-header h3 {
            margin: 0;
            color: #495057;
        }

        .close {
            font-size: 24px;
            cursor: pointer;
            color: #6c757d;
        }

        .close:hover {
            color: #000;
        }

        .modal-body {
            padding: 20px;
        }

        .form-group {
            margin-bottom: 15px;
        }

        .form-group label {
            display: block;
            margin-bottom: 5px;
            font-weight: 500;
            color: #495057;
        }

        .form-group input, .form-group select {
            width: 100%;
            padding: 8px 12px;
            border: 1px solid #ddd;
            border-radius: 4px;
            font-size: 14px;
        }

        .form-group small {
            color: #6c757d;
            font-size: 12px;
        }

        .form-actions {
            display: flex;
            gap: 10px;
            justify-content: flex-end;
            margin-top: 20px;
        }

        .form-actions button {
            padding: 8px 16px;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            font-size: 14px;
        }

        .form-actions button[type="submit"] {
            background: #007bff;
            color: white;
        }

        .form-actions button[type="button"] {
            background: #6c757d;
            color: white;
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
                
                <!-- Statistics -->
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
                
                <!-- Pending Approvals -->
                <div class="pending-changes-section">
                    <h4><i class="fas fa-clock"></i> Data Menunggu Persetujuan</h4>
                    <div id="pendingApprovals">
                        <div class="loading">Memuat data...</div>
                    </div>
                </div>
                
                <!-- Pending Updates -->
                <div class="pending-changes-section">
                    <h4><i class="fas fa-edit"></i> Perubahan Data Menunggu Persetujuan</h4>
                    <div id="pendingUpdates">
                        <div class="loading">Memuat data...</div>
                    </div>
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
                
                <div style="margin-top: 20px;">
                    <div class="btn-group">
                        <button class="btn btn-primary" onclick="loadAllUsers()">
                            <i class="fas fa-refresh"></i> Muat Data Pengguna
                        </button>
                        <button class="btn btn-success" onclick="showAddUserModal()">
                            <i class="fas fa-plus"></i> Tambah Pengguna
                        </button>
                    </div>
                    
                    <div id="usersTableContainer" style="margin-top: 20px;">
                        <div class="loading">Klik "Muat Data Pengguna" untuk melihat daftar pengguna</div>
                    </div>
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
                
                <!-- Document Controls -->
                <div class="btn-group">
                    <button class="btn btn-primary" onclick="refreshDocuments()">
                        <i class="fas fa-sync"></i> Refresh Data
                    </button>
                    <button class="btn btn-warning" onclick="exportDocuments()">
                        <i class="fas fa-download"></i> Export Data
                    </button>
                </div>
                
                <!-- Document Statistics -->
                <div class="stats-grid" id="documentStats">
                    <div class="stat-card">
                        <div class="stat-icon">
                            <i class="fas fa-spinner fa-spin"></i>
                        </div>
                        <div class="stat-number">Loading...</div>
                        <div class="stat-label">Memuat Statistik</div>
                    </div>
                </div>
                
                <!-- Document Filters -->
                <div class="document-filters">
                    <div class="search-box">
                        <input type="text" id="documentSearch" placeholder="Cari dokumen atau personel..." onkeyup="searchDocuments()">
                        <i class="fas fa-search"></i>
                    </div>
                    <select id="typeFilter" onchange="filterDocuments()">
                        <option value="">Semua Jenis</option>
                        <option value="KTP">KTP</option>
                        <option value="KK">Kartu Keluarga</option>
                        <option value="IJAZAH_UMUM">Ijazah Umum</option>
                        <option value="IJAZAH_MILITER">Ijazah Militer</option>
                        <option value="SERTIFIKAT_KURSUS">Sertifikat Kursus</option>
                        <option value="FOTO">Foto</option>
                    </select>
                    <select id="sortBy" onchange="filterDocuments()">
                        <option value="uploaded_at">Tanggal Upload</option>
                        <option value="file_name">Nama File</option>
                    </select>
                    <select id="sortOrder" onchange="filterDocuments()">
                        <option value="DESC">Terbaru</option>
                        <option value="ASC">Terlama</option>
                    </select>
                </div>
                
                <!-- Documents Table -->
                <div class="data-table-container">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Personel</th>
                                <th>Jenis Dokumen</th>
                                <th>File</th>
                                <th>Ukuran</th>
                                <th>Tanggal Upload</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody id="documentsTableBody">
                            <tr>
                                <td colspan="6" class="loading">Memuat data dokumen...</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
                
                <!-- Pagination -->
                <div id="documentsPagination" class="pagination-container">
                    <!-- Pagination will be loaded here -->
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
                
                <div style="margin-top: 20px;">
                    <div class="btn-group">
                        <button class="btn btn-primary" onclick="loadActivityLog()">
                            <i class="fas fa-refresh"></i> Muat Log Aktivitas
                        </button>
                        <button class="btn btn-warning" onclick="exportActivityLog()">
                            <i class="fas fa-download"></i> Export Log
                        </button>
                    </div>
                    
                    <div id="activityLogContainer" style="margin-top: 20px;">
                        <div class="loading">Klik "Muat Log Aktivitas" untuk melihat aktivitas sistem</div>
                    </div>
                </div>
            </div>
        </div>
    </div>
                                        COALESCE(CONCAT(p.pangkat, ' ', p.nama), u.full_name, u.username) as user_name,
                                        CONCAT('memperbarui ', uh.field_name) as action,
                                        uh.created_at as activity_time
                                    FROM update_history uh
                                    JOIN personnel p ON uh.personnel_id = p.id
                                    LEFT JOIN users u ON p.user_id = u.id
                                    ORDER BY uh.created_at DESC
                                    LIMIT 8
                                ";
                                
                                $activities = [];
                                $activity_result = $conn->query($activity_query);
                                if ($activity_result && $activity_result->num_rows > 0) {
                                    while ($row = $activity_result->fetch_assoc()) {
                                        $activities[] = $row;
                                    }
                                }
                                
                                // If no real activities, create some sample activities
                                if (empty($activities)) {
                                    $activities = [
                                        [
                                            'type' => 'system',
                                            'user_name' => 'Admin System',
                                            'action' => 'sistem dimulai',
                                            'activity_time' => date('Y-m-d H:i:s')
                                        ],
                                        [
                                            'type' => 'info',
                                            'user_name' => 'Database',
                                            'action' => 'koneksi berhasil',
                                            'activity_time' => date('Y-m-d H:i:s', strtotime('-5 minutes'))
                                        ]
                                    ];
                                }
                                ?>
                                
                                <?php if (!empty($activities)): ?>
                                    <?php foreach ($activities as $activity): ?>
                                        <div class="activity-item">
                                            <div class="activity-avatar">
                                                <i class="fas fa-<?php 
                                                    switch($activity['type']) {
                                                        case 'upload': echo 'file-upload';
                                                            break;
                                                        case 'profile': echo 'edit';
                                                            break;
                                                        case 'photo': echo 'camera';
                                                            break;
                                                        case 'update': echo 'edit';
                                                            break;
                                                        case 'system': echo 'cog';
                                                            break;
                                                        case 'info': echo 'info-circle';
                                                            break;
                                                        default: echo 'activity';
                                                    }
                                                ?>"></i>
                                            </div>
                                            <div class="activity-info">
                                                <p><strong><?php echo ucfirst($activity['action']); ?>:</strong> <?php echo htmlspecialchars($activity['user_name']); ?></p>
                                                <span>
                                                    <?php
                                                    $time_diff = time() - strtotime($activity['activity_time']);
                                                    if ($time_diff < 60) {
                                                        echo "Baru saja";
                                                    } elseif ($time_diff < 3600) {
                                                        echo floor($time_diff / 60) . " menit yang lalu";
                                                    } elseif ($time_diff < 86400) {
                                                        echo floor($time_diff / 3600) . " jam yang lalu";
                                                    } else {
                                                        echo floor($time_diff / 86400) . " hari yang lalu";
                                                    }
                                                    ?>
                                                </span>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <div class="activity-item">
                                        <div class="activity-avatar">
                                            <i class="fas fa-info-circle"></i>
                                        </div>
                                        <div class="activity-info">
                                            <p><strong>Sistem siap:</strong> Belum ada aktivitas terbaru</p>
                                            <span>Siap untuk digunakan</span>
                                        </div>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Personnel Management Section -->
                <div id="personnel" class="section">
                    <div class="section-header">
                        <h2>Data Personel</h2>
                        <div class="header-actions">
                            <button class="btn btn-outline" onclick="refreshPersonnelData()">
                                <i class="fas fa-sync"></i> Refresh
                            </button>
                            <button class="btn btn-primary" onclick="exportPersonnel()">
                                <i class="fas fa-download"></i> Export
                            </button>
                        </div>
                    </div>
                    
                    <div class="personnel-stats">
                        <div class="stat-card">
                            <div class="stat-number"><?php echo $total_personnel; ?></div>
                            <div class="stat-label">Total Personel</div>
                        </div>
                        <div class="stat-card">
                            <div class="stat-number"><?php echo $pending_approvals; ?></div>
                            <div class="stat-label">Menunggu Persetujuan</div>
                        </div>
                        <div class="stat-card">
                            <div class="stat-number"><?php echo $pending_updates; ?></div>
                            <div class="stat-label">Update Pending</div>
                        </div>
                    </div>

                    <div class="table-container">
                        <table class="data-table">
                            <thead>
                                <tr>
                                    <th>NRP</th>
                                    <th>Nama</th>
                                    <th>Pangkat</th>
                                    <th>Matra</th>
                                    <th>Status</th>
                                    <th>Aksi</th>
                                </tr>
                            </thead>
                            <tbody id="personnelTableBody">
                                <?php
                                $personnel_query = "SELECT * FROM personnel WHERE status_data = 'pending' ORDER BY created_at DESC LIMIT 10";
                                $personnel_result = $conn->query($personnel_query);
                                
                                if ($personnel_result && $personnel_result->num_rows > 0) {
                                    while ($personnel = $personnel_result->fetch_assoc()) {
                                        echo "<tr>";
                                        echo "<td>" . htmlspecialchars($personnel['nrp']) . "</td>";
                                        echo "<td>" . htmlspecialchars($personnel['nama']) . "</td>";
                                        echo "<td>" . htmlspecialchars($personnel['pangkat']) . "</td>";
                                        echo "<td>" . htmlspecialchars($personnel['matra']) . "</td>";
                                        echo "<td><span class='status-badge pending'>" . ucfirst($personnel['status_data']) . "</span></td>";
                                        echo "<td>
                                            <button class='btn-sm btn-success' onclick='approvePersonnel(" . $personnel['id'] . ")'>
                                                <i class='fas fa-check'></i> Setujui
                                            </button>
                                            <button class='btn-sm btn-danger' onclick='rejectPersonnel(" . $personnel['id'] . ")'>
                                                <i class='fas fa-times'></i> Tolak
                                            </button>
                                        </td>";
                                        echo "</tr>";
                                    }
                                } else {
                                    echo "<tr><td colspan='6' class='text-center'>Belum ada data personel untuk disetujui</td></tr>";
                                }
                                ?>
                            </tbody>
                        </table>
                    </div>
                </div>
                                <option value="admin">Admin</option>
                            </select>
                            <select class="filter-select">
                                <option value="">Semua Status</option>
                                <option value="active">Aktif</option>
                                <option value="inactive">Tidak Aktif</option>
                            </select>
                        </div>
                        
                        <table class="data-table">
                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>Username</th>
                                    <th>Nama Lengkap</th>
                                    <th>Role</th>
                                    <th>Status</th>
                                    <th>Terdaftar</th>
                                    <th>Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php
                                // Get all users from database
                                $users_query = "
                                    SELECT 
                                        u.id, 
                                        u.username, 
                                        u.full_name,
                                        p.pangkat,
                                        p.nama,
                                        u.role, 
                                        u.created_at, 
                                        u.is_active 
                                    FROM users u
                <!-- JavaScript -->
                <script>
                    // Ambil JavaScript dari bagian sebelumnya yang sudah lengkap
                </script>
            </div>
        </div>
    </body>
    </html>
                        <div class="header-actions">
                            <select class="filter-select">
                                <option value="">Semua Status</option>
                                <option value="pending">Menunggu</option>
                                <option value="approved">Disetujui</option>
                                <option value="rejected">Ditolak</option>
                            </select>
                        </div>
                    </div>
                    
                    <div class="approval-stats">
                        <?php
                        // Get approval statistics
                        $pending_count = $conn->query("SELECT COUNT(*) as count FROM personnel WHERE status_data = 'pending'")->fetch_assoc()['count'];
                        $approved_count = $conn->query("SELECT COUNT(*) as count FROM personnel WHERE status_data = 'approved'")->fetch_assoc()['count'];
                        $rejected_count = $conn->query("SELECT COUNT(*) as count FROM personnel WHERE status_data = 'rejected'")->fetch_assoc()['count'];
                        ?>
                        <div class="approval-card pending">
                            <i class="fas fa-clock"></i>
                            <div class="approval-info">
                                <h4><?php echo $pending_count; ?></h4>
                                <span>Menunggu Persetujuan</span>
                            </div>
                        </div>
                        <div class="approval-card approved">
                            <i class="fas fa-check-circle"></i>
                            <div class="approval-info">
                                <h4><?php echo $approved_count; ?></h4>
                                <span>Disetujui</span>
                            </div>
                        </div>
                        <div class="approval-card rejected">
                            <i class="fas fa-times-circle"></i>
                            <div class="approval-info">
                                <h4><?php echo $rejected_count; ?></h4>
                                <span>Ditolak</span>
                            </div>
                        </div>
                    </div>
                    
                    <div class="table-container">
                        <table class="data-table">
                            <thead>
                                <tr>
                                    <th>NRP</th>
                                    <th>Nama</th>
                                    <th>Pangkat</th>
                                    <th>Matra</th>
                                    <th>Tanggal Pengajuan</th>
                                    <th>Status</th>
                                    <th>Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php
                                // Get personnel data requiring approval
                                $approval_query = "
                                    SELECT 
                                        p.id,
                                        p.nrp,
                                        p.nama,
                                        p.pangkat,
                                        p.matra,
                                        p.status_data,
                                        p.created_at,
                                        p.admin_comment,
                                        u.username
                                    FROM personnel p
                                    LEFT JOIN users u ON p.user_id = u.id
                                    ORDER BY 
                                        CASE p.status_data 
                                            WHEN 'pending' THEN 1 
                                            WHEN 'approved' THEN 2 
                                            WHEN 'rejected' THEN 3 
                                        END,
                                        p.created_at DESC
                                ";
                                
                                $approval_result = $conn->query($approval_query);
                                if ($approval_result && $approval_result->num_rows > 0) {
                                    while ($personnel = $approval_result->fetch_assoc()) {
                                        $status_class = '';
                                        $status_text = '';
                                        switch ($personnel['status_data']) {
                                            case 'pending':
                                                $status_class = 'status-pending';
                                                $status_text = 'Menunggu';
                                                break;
                                            case 'approved':
                                                $status_class = 'status-approved';
                                                $status_text = 'Disetujui';
                                                break;
                                            case 'rejected':
                                                $status_class = 'status-rejected';
                                                $status_text = 'Ditolak';
                                                break;
                                        }
                                        
                                        echo "<tr data-personnel-id='" . $personnel['id'] . "'>";
                                        echo "<td>" . htmlspecialchars($personnel['nrp']) . "</td>";
                                        echo "<td>" . htmlspecialchars($personnel['nama']) . "</td>";
                                        echo "<td>" . htmlspecialchars($personnel['pangkat']) . "</td>";
                                        echo "<td>" . htmlspecialchars($personnel['matra']) . "</td>";
                                        echo "<td>" . date('d M Y', strtotime($personnel['created_at'])) . "</td>";
                                        echo "<td><span class='status $status_class'>$status_text</span></td>";
                                        echo "<td>";
                                        echo "<button class='btn-icon' title='Lihat Detail' onclick='viewPersonnelDetail(" . $personnel['id'] . ")'>";
                                        echo "<i class='fas fa-eye'></i>";
                                        echo "</button>";
                                        
                                        if ($personnel['status_data'] == 'pending') {
                                            echo "<button class='btn-icon btn-success' title='Setujui' onclick='approvePersonnel(" . $personnel['id'] . ")'>";
                                            echo "<i class='fas fa-check'></i>";
                                            echo "</button>";
                                            echo "<button class='btn-icon btn-danger' title='Tolak' onclick='rejectPersonnel(" . $personnel['id'] . ")'>";
                                            echo "<i class='fas fa-times'></i>";
                                            echo "</button>";
                                        }
                                        echo "</td>";
                                        echo "</tr>";
                                    }
                                } else {
                                    echo "<tr><td colspan='7' class='text-center'>Belum ada data personel untuk disetujui</td></tr>";
                                }
                                ?>
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- Documents Section -->
                <div id="documents" class="section">
                    <div class="section-header">
                        <h2>Manajemen Dokumen</h2>
                        <div class="header-actions">
                            <button class="btn btn-outline" onclick="exportDocuments()">
                                <i class="fas fa-download"></i> Export
                            </button>
                            <button class="btn btn-outline" onclick="refreshDocuments()">
                                <i class="fas fa-sync"></i> Refresh
                            </button>
                            <div class="search-box">
                                <input type="text" id="documentSearch" placeholder="Cari dokumen..." onkeyup="searchDocuments()">
                                <i class="fas fa-search"></i>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Document Statistics -->
                    <div class="documents-overview" id="documentStats">
                        <div class="doc-type-card">
                            <i class="fas fa-spinner fa-spin"></i>
                            <div class="doc-info">
                                <h4>Loading...</h4>
                                <span>Memuat statistik</span>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Document Filters -->
                    <div class="document-filters">
                        <select id="typeFilter" onchange="filterDocuments()">
                            <option value="">Semua Jenis</option>
                            <option value="KTP">KTP</option>
                            <option value="KK">Kartu Keluarga</option>
                            <option value="AKTE_KELAHIRAN">Akte Kelahiran</option>
                            <option value="IJAZAH_UMUM">Ijazah</option>
                            <option value="SKEP_PANGKAT">SK Pangkat</option>
                            <option value="SKEP_JABATAN">SK Jabatan</option>
                            <option value="FOTO">Foto</option>
                        </select>
                        
                        <select id="sortBy" onchange="filterDocuments()">
                            <option value="uploaded_at">Tanggal Upload</option>
                            <option value="file_name">Nama File</option>
                            <option value="file_size">Ukuran File</option>
                            <option value="personnel_name">Nama Personel</option>
                        </select>
                        
                        <select id="sortOrder" onchange="filterDocuments()">
                            <option value="DESC">Terbaru</option>
                            <option value="ASC">Terlama</option>
                        </select>
                    </div>
                    
                    <!-- Documents Table -->
                    <div class="documents-table-container">
                        <table class="data-table" id="documentsTable">
                            <thead>
                                <tr>
                                    <th>Personel</th>
                                    <th>Jenis Dokumen</th>
                                    <th>Nama File</th>
                                    <th>Ukuran</th>
                                    <th>Upload</th>
                                    <th>Aksi</th>
                                </tr>
                            </thead>
                            <tbody id="documentsTableBody">
                                <tr>
                                    <td colspan="6" class="text-center">
                                        <i class="fas fa-spinner fa-spin"></i> Memuat data dokumen...
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                    
                    <!-- Pagination -->
                    <div class="pagination-container" id="documentsPagination">
                        <!-- Pagination will be loaded here -->
                    </div>
                    
                    <!-- Document Upload Modal -->
                    <div id="uploadModal" class="modal">
                        <div class="modal-content">
                            <div class="modal-header">
                                <h3>Upload Dokumen</h3>
                                <span class="close" onclick="closeUploadModal()">&times;</span>
                            </div>
                            <div class="modal-body">
                                <form id="uploadForm" enctype="multipart/form-data">
                                    <div class="form-group">
                                        <label>Pilih Personel</label>
                                        <select name="personnel_id" required>
                                            <option value="">Pilih Personel...</option>
                                        </select>
                                    </div>
                                    <div class="form-group">
                                        <label>Jenis Dokumen</label>
                                        <select name="document_type" required>
                                            <option value="">Pilih Jenis...</option>
                                            <option value="KTP">KTP</option>
                                            <option value="KK">Kartu Keluarga</option>
                                            <option value="AKTE_KELAHIRAN">Akte Kelahiran</option>
                                            <option value="IJAZAH_UMUM">Ijazah</option>
                                            <option value="SKEP_PANGKAT">SK Pangkat</option>
                                            <option value="SKEP_JABATAN">SK Jabatan</option>
                                            <option value="FOTO">Foto</option>
                                        </select>
                                    </div>
                                    <div class="form-group">
                                        <label>File Dokumen</label>
                                        <input type="file" name="document" accept=".pdf,.jpg,.jpeg,.png" required>
                                        <small>Format: PDF, JPG, PNG. Max: 5MB</small>
                                    </div>
                                    <div class="form-actions">
                                        <button type="button" onclick="closeUploadModal()">Batal</button>
                                        <button type="submit">Upload</button>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Reports Section -->
                <div id="reports" class="section">
                    <div class="section-header">
                        <h2>Laporan dan Analitik</h2>
                    </div>
                    
                    <div class="reports-grid">
                        <div class="report-card">
                            <i class="fas fa-users"></i>
                            <h4>Laporan User</h4>
                            <p>Statistik pengguna sistem dan aktivitas login</p>
                            <button class="btn btn-outline">Generate</button>
                        </div>
                        <div class="report-card">
                            <i class="fas fa-chart-line"></i>
                            <h4>Analitik Aktivitas</h4>
                            <p>Analisis penggunaan sistem dan performa</p>
                            <button class="btn btn-outline">Generate</button>
                        </div>
                        <div class="report-card">
                            <i class="fas fa-file-alt"></i>
                            <h4>Laporan Dokumen</h4>
                            <p>Status dan statistik dokumen personel</p>
                            <button class="btn btn-outline">Generate</button>
                        </div>
                        <div class="report-card">
                            <i class="fas fa-shield-alt"></i>
                            <h4>Audit Security</h4>
                            <p>Log keamanan dan akses unauthorized</p>
                            <button class="btn btn-outline">Generate</button>
                        </div>
                    </div>
                </div>

                <!-- Settings Section -->
                <div id="settings" class="section">
                    <div class="section-header">
                        <h2>Pengaturan Sistem</h2>
                    </div>
                    
                    <div class="settings-groups">
                        <div class="settings-group">
                            <h3>Umum</h3>
                            <div class="setting-item">
                                <div class="setting-info">
                                    <h4>Nama Sistem</h4>
                                    <p>Sistem Personel TNI-POLRI</p>
                                </div>
                                <button class="btn btn-outline">Edit</button>
                            </div>
                            <div class="setting-item">
                                <div class="setting-info">
                                    <h4>Timezone</h4>
                                    <p>Asia/Jakarta (GMT+7)</p>
                                </div>
                                <button class="btn btn-outline">Edit</button>
                            </div>
                        </div>
                        
                        <div class="settings-group">
                            <h3>Keamanan</h3>
                            <div class="setting-item">
                                <div class="setting-info">
                                    <h4>Password Policy</h4>
                                    <p>Minimum 8 karakter, kombinasi huruf dan angka</p>
                                </div>
                                <button class="btn btn-outline">Edit</button>
                            </div>
                            <div class="setting-item">
                                <div class="setting-info">
                                    <h4>Session Timeout</h4>
                                    <p>30 menit</p>
                                </div>
                                <button class="btn btn-outline">Edit</button>
                            </div>
                        </div>
                        
                        <div class="settings-group">
                            <h3>Notifikasi</h3>
                            <div class="setting-item">
                                <div class="setting-info">
                                    <h4>Email Notifications</h4>
                                    <p>Kirim notifikasi untuk aktivitas penting</p>
                                </div>
                                <label class="switch">
                                    <input type="checkbox" checked>
                                    <span class="slider"></span>
                                </label>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Logs Section -->
                <div id="logs" class="section">
                    <div class="section-header">
                        <h2>Log Aktivitas Sistem</h2>
                        <div class="header-actions">
                            <input type="date" class="date-input">
                            <select class="filter-select">
                                <option value="">Semua Aktivitas</option>
                                <option value="login">Login</option>
                                <option value="logout">Logout</option>
                                <option value="create">Create</option>
                                <option value="update">Update</option>
                                <option value="delete">Delete</option>
                            </select>
                        </div>
                    </div>
                    
                    <div class="logs-container">
                        <div class="log-item">
                            <div class="log-time">14:30:25</div>
                            <div class="log-user">admin</div>
                            <div class="log-action login">LOGIN</div>
                            <div class="log-description">Administrator login dari IP 192.168.1.100</div>
                        </div>
                        <div class="log-item">
                            <div class="log-time">14:25:12</div>
                            <div class="log-user">budisantoso</div>
                            <div class="log-action update">UPDATE</div>
                            <div class="log-description">User memperbarui profil</div>
                        </div>
                        <div class="log-item">
                            <div class="log-time">14:20:08</div>
                            <div class="log-user">system</div>
                            <div class="log-action system">SYSTEM</div>
                            <div class="log-description">Backup database berhasil</div>
                        </div>
                        <div class="log-item">
                            <div class="log-time">14:15:33</div>
                            <div class="log-user">saridewi</div>
                            <div class="log-action upload">UPLOAD</div>
                            <div class="log-description">Upload dokumen sertifikat.pdf</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Add User Modal -->
    <div id="addUserModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3>Tambah User Baru</h3>
                <button class="modal-close" onclick="hideAddUserModal()">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            <div class="modal-body">
                <form id="addUserForm">
                    <div class="form-group">
                        <label for="username">Username</label>
                        <input type="text" id="username" name="username" required>
                    </div>
                    <div class="form-group">
                        <label for="full_name">Nama Lengkap</label>
                        <input type="text" id="full_name" name="full_name" required>
                    </div>
                    <div class="form-group">
                        <label for="password">Password</label>
                        <input type="password" id="password" name="password" required>
                    </div>
                    <div class="form-group">
                        <label for="role">Role</label>
                        <select id="role" name="role" required>
                            <option value="">Pilih Role</option>
                            <option value="user">User</option>
                            <option value="admin">Admin</option>
                        </select>
                    </div>
                    <div class="form-actions">
                        <button type="button" class="btn btn-outline" onclick="hideAddUserModal()">Batal</button>
                        <button type="submit" class="btn btn-primary">Simpan</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script>
        // Toggle sidebar
        function toggleSidebar() {
            const sidebar = document.querySelector('.sidebar');
            const mainContent = document.querySelector('.main-content');
            
            sidebar.classList.toggle('collapsed');
            mainContent.classList.toggle('expanded');
        }

        // Show section
        function showSection(sectionId) {
            // Hide all sections
            const sections = document.querySelectorAll('.section');
            sections.forEach(section => {
                section.classList.remove('active');
            });
            
            // Show selected section
            const targetSection = document.getElementById(sectionId);
            if (targetSection) {
                targetSection.classList.add('active');
            }
            
            // Update sidebar navigation
            const navItems = document.querySelectorAll('.sidebar-nav li');
            navItems.forEach(item => {
                item.classList.remove('active');
            });
            
            // Find and activate the corresponding nav item
            const activeNavItem = document.querySelector(`[href="#${sectionId}"]`).parentElement;
            if (activeNavItem) {
                activeNavItem.classList.add('active');
            }
            
            // Update page title
            const pageTitles = {
                'dashboard': 'Admin Dashboard',
                'users': 'Kelola User',
                'personnel': 'Data Personel',
                'documents': 'Manajemen Dokumen',
                'reports': 'Laporan dan Analitik',
                'settings': 'Pengaturan Sistem',
                'logs': 'Log Aktivitas Sistem'
            };
            
            const pageTitle = document.querySelector('.page-title');
            if (pageTitle && pageTitles[sectionId]) {
                pageTitle.textContent = pageTitles[sectionId];
            }
        }

        // Modal functions
        function showAddUserModal() {
            document.getElementById('addUserModal').style.display = 'flex';
        }

        function hideAddUserModal() {
            document.getElementById('addUserModal').style.display = 'none';
            document.getElementById('addUserForm').reset();
        }

        // Dropdown toggle
        document.addEventListener('DOMContentLoaded', function() {
            console.log('Dashboard loaded, initializing components...');
            
            // Initialize real-time updates system
            initializeRealTimeUpdates();
            
            const dropdownToggle = document.querySelector('.dropdown-toggle');
            const dropdownMenu = document.querySelector('.dropdown-menu');
            
            console.log('Dropdown elements:', dropdownToggle, dropdownMenu);
            
            if (dropdownToggle && dropdownMenu) {
                dropdownToggle.addEventListener('click', function(e) {
                    console.log('Dropdown clicked');
                    e.preventDefault();
                    e.stopPropagation();
                    dropdownMenu.classList.toggle('show');
                    console.log('Dropdown classes:', dropdownMenu.classList.toString());
                });
                
                // Close dropdown when clicking outside
                document.addEventListener('click', function(e) {
                    if (!dropdownToggle.contains(e.target) && !dropdownMenu.contains(e.target)) {
                        dropdownMenu.classList.remove('show');
                    }
                });
            } else {
                console.error('Dropdown elements not found');
            }

            // Close modal when clicking outside
            window.addEventListener('click', function(e) {
                const modal = document.getElementById('addUserModal');
                if (e.target === modal) {
                    hideAddUserModal();
                }
            });

            // Initialize real-time features
            initializeRealTimeUpdates();

            // Simple chart simulation
            simulateChart();
        });

        // Initialize real-time updates for admin dashboard
        function initializeRealTimeUpdates() {
            console.log('Initializing real-time updates for admin dashboard...');
            
            // Load pending personnel data immediately
            loadPendingPersonnelData();
            
            // Set up auto-refresh every 5 seconds for real-time experience (same as activities)
            setInterval(() => {
                console.log('Auto-refreshing data...');
                loadPendingPersonnelData();
                updateApprovalStats();
            }, 5000);
            
            // Add visual indicator for real-time updates
            addRealTimeIndicator();
            
            // Add manual refresh button
            addManualRefreshButton();
        }

        // Load pending personnel data from API
        async function loadPendingPersonnelData() {
            try {
                console.log('Loading pending personnel data...');
                const response = await fetch('../../api/admin/get-pending-personnel.php', {
                    method: 'GET',
                    credentials: 'same-origin',
                    headers: {
                        'Accept': 'application/json',
                        'Content-Type': 'application/json'
                    }
                });
                
                if (!response.ok) {
                    throw new Error(`HTTP error! status: ${response.status}`);
                }
                
                const data = await response.json();
                
                if (data.success && data.data) {
                    console.log('Pending personnel data loaded successfully:', data.data);
                    updatePersonnelTable(data.data.pending_personnel || []);
                    updateApprovalStatsFromData(data.data.statistics || {});
                    
                    // Update last refresh time indicator
                    updateLastRefreshTime();
                    
                    // Show system status
                    updateSystemStatus(data.data.system_status, data.data.message);
                } else {
                    console.log('API returned no data or error:', data.message);
                    // Show empty state or error message
                    showEmptyDataState();
                }
            } catch (error) {
                console.error('Error loading pending personnel data:', error);
                showErrorState();
            }
        }

        // Update last refresh time indicator
        function updateLastRefreshTime() {
            const indicator = document.querySelector('.realtime-indicator .last-update');
            if (indicator) {
                const now = new Date();
                const timeString = now.toLocaleTimeString('id-ID', { 
                    hour: '2-digit', 
                    minute: '2-digit', 
                    second: '2-digit' 
                });
                indicator.textContent = `Terakhir diperbarui: ${timeString}`;
                
                // Add flash animation to show update
                const statusDot = document.querySelector('.realtime-indicator .status-dot');
                if (statusDot) {
                    statusDot.style.background = '#00ff00';
                    statusDot.style.boxShadow = '0 0 10px #00ff00';
                    setTimeout(() => {
                        statusDot.style.background = '#28a745';
                        statusDot.style.boxShadow = 'none';
                    }, 500);
                }
            }
        }

        // Show empty data state
        function showEmptyDataState() {
            const tableBody = document.querySelector('#approvals tbody');
            if (tableBody) {
                tableBody.innerHTML = `
                    <tr>
                        <td colspan="6" class="text-center py-4">
                            <div class="empty-state">
                                <i class="fas fa-inbox text-muted" style="font-size: 3rem; margin-bottom: 1rem;"></i>
                                <h5 class="text-muted">Tidak ada data pending</h5>
                                <p class="text-muted">Belum ada data personel yang menunggu persetujuan.</p>
                            </div>
                        </td>
                    </tr>
                `;
            }
        }

        // Show error state
        function showErrorState() {
            const tableBody = document.querySelector('#approvals tbody');
            if (tableBody) {
                tableBody.innerHTML = `
                    <tr>
                        <td colspan="6" class="text-center py-4">
                            <div class="error-state">
                                <i class="fas fa-exclamation-triangle text-warning" style="font-size: 3rem; margin-bottom: 1rem;"></i>
                                <h5 class="text-warning">Error memuat data</h5>
                                <p class="text-muted">Terjadi kesalahan saat memuat data. Silakan refresh halaman.</p>
                                <button class="btn btn-primary btn-sm" onclick="loadPendingPersonnelData()">
                                    <i class="fas fa-refresh"></i> Muat Ulang
                                </button>
                            </div>
                        </td>
                    </tr>
                `;
            }
        }

        // Update personnel table with real-time data (grouped by user)
        function updatePersonnelTable(personnelData) {
            const tableBody = document.querySelector('#approvals tbody');
            if (!tableBody) return;
            
            // Check if this is new data compared to what's currently displayed
            const currentRows = tableBody.querySelectorAll('tr[data-personnel-id]').length;
            const isNewData = personnelData.length !== currentRows;
            
            // Clear existing rows
            tableBody.innerHTML = '';
            
            if (!personnelData || personnelData.length === 0) {
                showEmptyDataState();
                return;
            }
            
            // Show new data notification
            if (isNewData && personnelData.length > 0) {
                showNewDataNotification(personnelData.length);
            }
            
            // Group personnel data by user
            const userGroups = {};
            personnelData.forEach(person => {
                const userId = person.user_id || person.user_group_info?.user_id || 'unknown';
                const userFullName = person.user_full_name || person.user_group_info?.user_full_name || 'Unknown User';
                const username = person.username || person.user_group_info?.username || 'unknown';
                
                if (!userGroups[userId]) {
                    userGroups[userId] = {
                        user_id: userId,
                        user_full_name: userFullName,
                        username: username,
                        personnel: []
                    };
                }
                userGroups[userId].personnel.push(person);
            });
            
            // Render data grouped by user
            Object.values(userGroups).forEach((userGroup, userIndex) => {
                // Add user header row
                const userHeaderRow = document.createElement('tr');
                userHeaderRow.className = 'user-group-header';
                userHeaderRow.innerHTML = `
                    <td colspan="7" class="user-group-header-cell">
                        <div class="user-group-info">
                            <i class="fas fa-user"></i>
                            <strong>${userGroup.user_full_name}</strong> 
                            <span class="text-muted">(@${userGroup.username})</span>
                            <span class="badge badge-info ml-2">${userGroup.personnel.length} data pending</span>
                        </div>
                    </td>
                `;
                tableBody.appendChild(userHeaderRow);
                
                // Add personnel rows for this user
                userGroup.personnel.forEach((person, personIndex) => {
                    const row = document.createElement('tr');
                    row.setAttribute('data-personnel-id', person.id);
                    row.setAttribute('data-user-id', userGroup.user_id);
                    row.setAttribute('data-last-modified', person.last_modified || person.submission_date);
                    row.className = 'user-personnel-row';
                    
                    const statusClass = getStatusClass(person.status_data);
                    const statusText = getStatusText(person.status_data);
                    
                    // Calculate pending changes indicator
                    const pendingChangesCount = person.pending_changes_count || (person.pending_changes ? person.pending_changes.length : 0);
                    const changesIndicator = pendingChangesCount > 0 ? 
                        `<span class="badge badge-warning">${pendingChangesCount} perubahan</span>` : '';
                    
                    row.innerHTML = `
                        <td style="padding-left: 2rem;">
                            ${person.nrp || 'N/A'}
                            ${changesIndicator}
                        </td>
                        <td>${person.nama || 'N/A'}</td>
                        <td>${person.pangkat || 'N/A'}</td>
                        <td>${person.matra || 'N/A'}</td>
                        <td>
                            <div class="submission-info">
                                <div>${person.submission_date_formatted || person.time_since_submission || 'N/A'}</div>
                                ${person.time_since_submission ? `<small class="text-muted">${person.time_since_submission}</small>` : ''}
                            </div>
                        </td>
                        <td><span class="status ${statusClass}">${statusText}</span></td>
                        <td>
                            <div class="action-buttons">
                                <button class="btn-icon" title="Lihat Detail" onclick="viewPersonnelDetail(${person.id})">
                                    <i class="fas fa-eye"></i>
                                </button>
                                ${person.status_data === 'pending' ? `
                                    <button class="btn-icon btn-success" title="Setujui" onclick="approvePersonnel(${person.id})">
                                        <i class="fas fa-check"></i>
                                    </button>
                                    <button class="btn-icon btn-danger" title="Tolak" onclick="rejectPersonnel(${person.id})">
                                        <i class="fas fa-times"></i>
                                    </button>
                                ` : ''}
                            </div>
                        </td>
                    `;
                    
                    // Add visual indication for new/recent submissions
                    if (person.time_since_submission) {
                        if (person.time_since_submission.includes('menit') || person.time_since_submission === 'Baru saja') {
                            row.classList.add('recent-submission');
                            row.style.background = 'rgba(40, 167, 69, 0.1)';
                            row.style.borderLeft = '3px solid #28a745';
                        } else if (person.time_since_submission.includes('jam') && !person.time_since_submission.includes('hari')) {
                            row.style.background = 'rgba(255, 193, 7, 0.1)';
                            row.style.borderLeft = '3px solid #ffc107';
                        }
                    }
                    
                    // Add indication for many pending changes
                    if (pendingChangesCount > 5) {
                        row.style.borderLeft = '3px solid #dc3545';
                        row.style.background = 'rgba(220, 53, 69, 0.05)';
                    }
                    
                    // Add staggered animation for new rows
                    if (isNewData) {
                        row.style.opacity = '0';
                        row.style.transform = 'translateY(-10px)';
                        setTimeout(() => {
                            row.style.transition = 'all 0.3s ease';
                            row.style.opacity = '1';
                            row.style.transform = 'translateY(0)';
                        }, (userIndex * userGroup.personnel.length + personIndex) * 100);
                    }
                    
                    tableBody.appendChild(row);
                });
            });
            
            console.log(`Updated personnel table with ${personnelData.length} records grouped by user`);
            
            // Update table header with count
            updateTableHeader(personnelData.length);
        }

        // Show notification for new data
        function showNewDataNotification(count) {
            const notification = document.createElement('div');
            notification.className = 'new-data-notification';
            notification.innerHTML = `
                <i class="fas fa-bell"></i>
                Data persetujuan diperbarui! ${count} item pending.
            `;
            notification.style.cssText = `
                position: fixed;
                top: 120px;
                right: 20px;
                background: linear-gradient(45deg, #28a745, #20c997);
                color: white;
                padding: 12px 20px;
                border-radius: 8px;
                box-shadow: 0 4px 15px rgba(40, 167, 69, 0.3);
                z-index: 1001;
                font-size: 0.9rem;
                font-weight: 500;
                animation: slideInRight 0.5s ease, fadeOut 0.5s ease 3s forwards;
            `;
            
            // Add animation CSS if not exists
            if (!document.getElementById('notificationAnimation')) {
                const style = document.createElement('style');
                style.id = 'notificationAnimation';
                style.textContent = `
                    @keyframes slideInRight {
                        from { transform: translateX(100%); opacity: 0; }
                        to { transform: translateX(0); opacity: 1; }
                    }
                    @keyframes fadeOut {
                        from { opacity: 1; }
                        to { opacity: 0; }
                    }
                `;
                document.head.appendChild(style);
            }
            
            document.body.appendChild(notification);
            
            // Remove notification after animation
            setTimeout(() => {
                if (notification.parentNode) {
                    notification.parentNode.removeChild(notification);
                }
            }, 4000);
        }

        // Update table header with current count
        function updateTableHeader(count) {
            const headerElement = document.querySelector('.section-header h2');
            if (headerElement) {
                const baseText = 'Persetujuan Data Personel';
                const countText = count > 0 ? ` (${count} pending)` : '';
                headerElement.innerHTML = `${baseText}${countText} <span class="realtime-badge">real-time</span>`;
            }
        }

        // Enhanced statistics update function
        function updateApprovalStatsFromData(stats) {
            if (!stats) return;
            
            // Update pending count
            const pendingElement = document.querySelector('.stats-card:nth-child(1) .stats-number');
            if (pendingElement && stats.total_pending !== undefined) {
                pendingElement.textContent = stats.total_pending;
                
                // Add pulsing animation for new data
                pendingElement.parentElement.classList.add('stats-updated');
                setTimeout(() => {
                    pendingElement.parentElement.classList.remove('stats-updated');
                }, 2000);
            }
            
            // Update total changes count if available
            const changesElement = document.querySelector('.total-changes-count');
            if (changesElement && stats.total_changes !== undefined) {
                changesElement.textContent = `${stats.total_changes} perubahan pending`;
            }
            
            console.log('Updated approval statistics:', stats);
        }

        // Helper functions for status
        function getStatusClass(status) {
            switch(status) {
                case 'pending': return 'status-pending';
                case 'approved': return 'status-approved';
                case 'rejected': return 'status-rejected';
                default: return '';
            }
        }

        function getStatusText(status) {
            switch(status) {
                case 'pending': return 'Menunggu';
                case 'approved': return 'Disetujui';
                case 'rejected': return 'Ditolak';
                default: return 'Unknown';
            }
        }

        // Update approval statistics
        function updateApprovalStatsFromData(stats) {
            if (!stats) return;
            
            // Update the stats cards
            const pendingCard = document.querySelector('.approval-card.pending h4');
            const approvedCard = document.querySelector('.approval-card.approved h4');
            const rejectedCard = document.querySelector('.approval-card.rejected h4');
            
            if (pendingCard) pendingCard.textContent = stats.total_pending || 0;
            // Note: approved and rejected counts would need to be added to the API
        }

        // Add real-time indicator
        function addRealTimeIndicator() {
            // Remove existing indicator if present
            const existingIndicator = document.getElementById('realTimeIndicator');
            if (existingIndicator) {
                existingIndicator.remove();
            }
            
            // Create real-time status indicator
            const indicator = document.createElement('div');
            indicator.id = 'realTimeIndicator';
            indicator.className = 'realtime-indicator';
            indicator.innerHTML = `
                <div style="display: flex; align-items: center;">
                    <span class="status-dot"></span>
                    <div>
                        <div style="font-weight: 600; color: #28a745;">Real-time Updates</div>
                        <div class="last-update" style="color: #6c757d; font-size: 0.75rem;">
                            Menginisialisasi...
                        </div>
                    </div>
                </div>
            `;
            document.body.appendChild(indicator);
            
            // Add badge to section header
            const sectionHeader = document.querySelector('#approvals .section-header h2');
            if (sectionHeader && !sectionHeader.querySelector('.realtime-badge')) {
                const badge = document.createElement('span');
                badge.className = 'realtime-badge';
                badge.textContent = 'real-time';
                sectionHeader.appendChild(badge);
            }
            
            console.log('Real-time indicator added successfully');
        }

        // Update system status indicator
        function updateSystemStatus(status, message) {
            const indicator = document.querySelector('.realtime-indicator');
            if (indicator) {
                const statusElement = indicator.querySelector('.system-status');
                if (statusElement) {
                    statusElement.remove();
                }
                
                if (status === 'demo_mode') {
                    const demoIndicator = document.createElement('div');
                    demoIndicator.className = 'system-status';
                    demoIndicator.style.cssText = `
                        margin-top: 8px;
                        padding: 4px 8px;
                        background: rgba(255, 193, 7, 0.2);
                        border: 1px solid #ffc107;
                        border-radius: 4px;
                        font-size: 0.7rem;
                        color: #856404;
                    `;
                    demoIndicator.innerHTML = `
                        <i class="fas fa-info-circle"></i>
                        Mode Demo
                    `;
                    demoIndicator.title = message;
                    indicator.appendChild(demoIndicator);
                }
            }
        }

        // Add manual refresh button
        function addManualRefreshButton() {
            const approvalsSection = document.getElementById('approvals');
            const sectionHeader = approvalsSection?.querySelector('.section-header');
            
            if (sectionHeader && !document.getElementById('manualRefreshBtn')) {
                const refreshBtn = document.createElement('button');
                refreshBtn.id = 'manualRefreshBtn';
                refreshBtn.className = 'btn btn-outline-primary btn-sm';
                refreshBtn.style.cssText = 'margin-left: auto; display: flex; align-items: center; gap: 5px;';
                refreshBtn.innerHTML = `
                    <i class="fas fa-sync-alt"></i>
                    <span>Refresh</span>
                `;
                
                refreshBtn.addEventListener('click', function() {
                    this.querySelector('i').style.animation = 'spin 1s linear infinite';
                    loadPendingPersonnelData().then(() => {
                        setTimeout(() => {
                            this.querySelector('i').style.animation = '';
                        }, 1000);
                    });
                });
                
                // Add refresh button to header
                if (!sectionHeader.style.display) {
                    sectionHeader.style.display = 'flex';
                    sectionHeader.style.alignItems = 'center';
                    sectionHeader.style.justifyContent = 'space-between';
                }
                sectionHeader.appendChild(refreshBtn);
                
                // Add spin animation CSS
                if (!document.getElementById('spinAnimation')) {
                    const style = document.createElement('style');
                    style.id = 'spinAnimation';
                    style.textContent = `
                        @keyframes spin {
                            from { transform: rotate(0deg); }
                            to { transform: rotate(360deg); }
                        }
                    `;
                    document.head.appendChild(style);
                }
            }
        }

        // Update existing approval stats (fallback)
        function updateApprovalStats() {
            // This function can be enhanced to fetch updated stats
            console.log('Updating approval statistics...');
        }

        // Chart with real data
        function simulateChart() {
            const canvas = document.getElementById('userChart');
            if (canvas) {
                const ctx = canvas.getContext('2d');
                
                // Get real data from PHP
                const totalUsers = <?php echo $total_users; ?>;
                const activeUsers = <?php echo $active_sessions; ?>;
                const inactiveUsers = totalUsers - activeUsers;
                
                // Clear canvas
                ctx.clearRect(0, 0, canvas.width, canvas.height);
                
                // Simple pie chart
                const centerX = canvas.width / 2;
                const centerY = canvas.height / 2;
                const radius = 60;
                
                // Calculate angles
                const activeAngle = (activeUsers / totalUsers) * 2 * Math.PI;
                
                // Draw active users slice
                ctx.beginPath();
                ctx.moveTo(centerX, centerY);
                ctx.arc(centerX, centerY, radius, 0, activeAngle);
                ctx.closePath();
                ctx.fillStyle = '#3498db';
                ctx.fill();
                
                // Draw inactive users slice
                ctx.beginPath();
                ctx.moveTo(centerX, centerY);
                ctx.arc(centerX, centerY, radius, activeAngle, 2 * Math.PI);
                ctx.closePath();
                ctx.fillStyle = '#e74c3c';
                ctx.fill();
                
                // Add labels
                ctx.fillStyle = '#333';
                ctx.font = 'bold 14px Arial';
                ctx.textAlign = 'center';
                ctx.fillText('User Online: ' + activeUsers, centerX, centerY - 10);
                ctx.fillText('Total User: ' + totalUsers, centerX, centerY + 10);
            }
        }

        // Personnel approval functions
        let currentPersonnelId = null;

        function viewPersonnelDetail(personnelId) {
            currentPersonnelId = personnelId;
            
            // Show modal
            document.getElementById('personnelDetailModal').style.display = 'block';
            
            // Reset modal content
            document.getElementById('personnelDetailContent').innerHTML = `
                <div class="loading">
                    <i class="fas fa-spinner fa-spin"></i>
                    <span>Memuat data...</span>
                </div>
            `;
            
            // Hide approval actions initially
            document.getElementById('modalApprovalActions').style.display = 'none';
            
            // Fetch data from API for all personnel (no special handling for sample data)
            fetch('../../api/admin/get-personnel-detail.php?id=' + personnelId)
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        displayPersonnelDetail(data.data);
                    } else {
                        document.getElementById('personnelDetailContent').innerHTML = 
                            '<div class="error">Error: ' + data.message + '</div>';
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    document.getElementById('personnelDetailContent').innerHTML = 
                        '<div class="error">Terjadi kesalahan saat memuat data</div>';
                });
        }

        // Display personnel detail
        function displayPersonnelDetail(personnel) {
            const statusClass = personnel.status_data;
            const statusText = {
                'pending': 'Menunggu Persetujuan',
                'approved': 'Disetujui',
                'rejected': 'Ditolak'
            }[statusClass] || statusClass;

            let html = `
                <div class="personnel-detail-grid">
                    <div class="detail-section">
                        <h4><i class="fas fa-user"></i> Data Pribadi</h4>
                        <div class="detail-item">
                            <span class="detail-label">NRP:</span>
                            <span class="detail-value">${personnel.nrp || '-'}</span>
                        </div>
                        <div class="detail-item">
                            <span class="detail-label">Nama:</span>
                            <span class="detail-value">${personnel.nama || '-'}</span>
                        </div>
                        <div class="detail-item">
                            <span class="detail-label">Pangkat:</span>
                            <span class="detail-value">${personnel.pangkat || '-'}</span>
                        </div>
                        <div class="detail-item">
                            <span class="detail-label">Korps:</span>
                            <span class="detail-value">${personnel.korp || '-'}</span>
                        </div>
                        <div class="detail-item">
                            <span class="detail-label">Jenis Kelamin:</span>
                            <span class="detail-value">${personnel.jenis_kelamin || '-'}</span>
                        </div>
                        <div class="detail-item">
                            <span class="detail-label">Tanggal Lahir:</span>
                            <span class="detail-value">${personnel.tanggal_lahir || '-'}</span>
                        </div>
                        <div class="detail-item">
                            <span class="detail-label">Status Kawin:</span>
                            <span class="detail-value">${personnel.status_kawin || '-'}</span>
                        </div>
                    </div>

                    <div class="detail-section">
                        <h4><i class="fas fa-shield-alt"></i> Data Dinas</h4>
                        <div class="detail-item">
                            <span class="detail-label">Matra:</span>
                            <span class="detail-value">${personnel.matra || '-'}</span>
                        </div>
                        <div class="detail-item">
                            <span class="detail-label">Jabatan Setneg:</span>
                            <span class="detail-value">${personnel.jabatan_setneg || '-'}</span>
                        </div>
                        <div class="detail-item">
                            <span class="detail-label">Jabatan Satuan:</span>
                            <span class="detail-value">${personnel.jabatan_satuan || '-'}</span>
                        </div>
                        <div class="detail-item">
                            <span class="detail-label">Satker:</span>
                            <span class="detail-value">${personnel.satker || '-'}</span>
                        </div>
                        <div class="detail-item">
                            <span class="detail-label">Riil Tempat Dinas:</span>
                            <span class="detail-value">${personnel.riil_tempat_dinas || '-'}</span>
                        </div>
                        <div class="detail-item">
                            <span class="detail-label">Pendidikan Umum:</span>
                            <span class="detail-value">${personnel.pendidikan_umum || '-'}</span>
                        </div>
                        <div class="detail-item">
                            <span class="detail-label">Jurusan:</span>
                            <span class="detail-value">${personnel.jurusan || '-'}</span>
                        </div>
                    </div>

                    ${personnel.pending_changes && personnel.pending_changes.length > 0 ? `
                    <div class="detail-section pending-changes-section">
                        <h4><i class="fas fa-clock text-warning"></i> Perubahan Data Pending</h4>
                        <div class="pending-changes-list">
                            ${personnel.pending_changes.map(change => `
                                <div class="pending-change-item">
                                    <div class="change-field-name">${getFieldLabel(change.field_name)}:</div>
                                    <div class="change-comparison">
                                        <span class="old-value">"${change.old_value || 'kosong'}"</span>
                                        <i class="fas fa-arrow-right change-arrow"></i>
                                        <span class="new-value">"${change.new_value || 'kosong'}"</span>
                                    </div>
                                </div>
                            `).join('')}
                        </div>
                    </div>
                    ` : ''}

                    <div class="detail-section">
                        <h4><i class="fas fa-info-circle"></i> Informasi Sistem</h4>
                        <div class="detail-item">
                            <span class="detail-label">Username:</span>
                            <span class="detail-value">${personnel.username || '-'}</span>
                        </div>
                        <div class="detail-item">
                            <span class="detail-label">Nama User:</span>
                            <span class="detail-value">${personnel.user_full_name || '-'}</span>
                        </div>
                        <div class="detail-item">
                            <span class="detail-label">Status:</span>
                            <span class="detail-value status ${statusClass}">${statusText}</span>
                        </div>
                        <div class="detail-item">
                            <span class="detail-label">Tanggal Pengajuan:</span>
                            <span class="detail-value">${new Date(personnel.created_at).toLocaleDateString('id-ID')}</span>
                        </div>
                        ${personnel.admin_comment ? `
                            <div class="detail-item">
                                <span class="detail-label">Komentar Admin:</span>
                                <span class="detail-value">${personnel.admin_comment}</span>
                            </div>
                        ` : ''}
                        ${personnel.approved_by ? `
                            <div class="detail-item">
                                <span class="detail-label">Diproses Oleh:</span>
                                <span class="detail-value">Admin ID: ${personnel.approved_by}</span>
                            </div>
                        ` : ''}
                        ${personnel.approved_at ? `
                            <div class="detail-item">
                                <span class="detail-label">Tanggal Diproses:</span>
                                <span class="detail-value">${new Date(personnel.approved_at).toLocaleDateString('id-ID')}</span>
                            </div>
                        ` : ''}
                    </div>
                </div>
            `;            // Add photo if available
            if (personnel.foto) {
                html = `
                    <div class="photo-preview">
                        <img src="../../assets/uploads/${personnel.foto}" alt="Foto ${personnel.nama}" 
                             onerror="this.src='../../assets/images/default-avatar.png'">
                    </div>
                ` + html;
            }

            document.getElementById('personnelDetailContent').innerHTML = html;

            // Show approval actions if status is pending
            if (personnel.status_data === 'pending') {
                document.getElementById('modalApprovalActions').style.display = 'block';
            }
        }

        function closePersonnelDetailModal() {
            document.getElementById('personnelDetailModal').style.display = 'none';
            currentPersonnelId = null;
        }

        function approveFromModal() {
            if (currentPersonnelId) {
                approvePersonnel(currentPersonnelId);
                closePersonnelDetailModal();
            }
        }

        function rejectFromModal() {
            if (currentPersonnelId) {
                rejectPersonnel(currentPersonnelId);
                closePersonnelDetailModal();
            }
        }

        // Close modal when clicking outside
        window.onclick = function(event) {
            const modal = document.getElementById('personnelDetailModal');
            if (event.target === modal) {
                closePersonnelDetailModal();
            }
        }

        // Helper function to get field labels
        function getFieldLabel(fieldName) {
            const labels = {
                'nrp': 'NRP',
                'nama': 'Nama Lengkap',
                'pangkat': 'Pangkat',
                'korp': 'Korps',
                'matra': 'Matra',
                'jabatan_setneg': 'Jabatan Setneg',
                'jabatan_satuan': 'Jabatan Satuan',
                'tanggal_lahir': 'Tanggal Lahir',
                'jenis_kelamin': 'Jenis Kelamin',
                'satker': 'Satuan Kerja',
                'pendidikan_umum': 'Pendidikan Umum',
                'status_kawin': 'Status Kawin',
                'tmt_masuk_tni': 'TMT Masuk TNI',
                'tmt_kep_tni': 'TMT Kep TNI',
                'tmt_kep_men': 'TMT Kep Men',
                'sumber_masuk_tni': 'Sumber Masuk TNI',
                'nomor_kep_tni': 'Nomor Kep TNI',
                'nomor_kep_men': 'Nomor Kep Men',
                'riil_tempat_dinas': 'Riil Tempat Dinas',
                'jurusan': 'Jurusan'
            };
            return labels[fieldName] || fieldName.replace(/_/g, ' ').toUpperCase();
        }

        function approvePersonnel(personnelId) {
            if (confirm('Apakah Anda yakin ingin menyetujui data personel ini?')) {
                // Show loading state
                const approveBtn = document.querySelector(`button[onclick="approvePersonnel(${personnelId})"]`);
                if (approveBtn) {
                    approveBtn.disabled = true;
                    approveBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i>';
                }
                
                fetch('../../api/admin/approve-personnel.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json'
                    },
                    credentials: 'same-origin',
                    body: JSON.stringify({
                        personnel_id: personnelId,
                        action: 'approve'
                    })
                })
                .then(response => {
                    if (!response.ok) {
                        throw new Error(`HTTP error! status: ${response.status}`);
                    }
                    return response.json();
                })
                .then(data => {
                    if (data.success) {
                        // Show success message
                        showNotification('success', 'Data personel berhasil disetujui');
                        
                        // Remove the row from table or update status
                        const row = document.querySelector(`tr[data-personnel-id="${personnelId}"]`);
                        if (row) {
                            row.style.transition = 'opacity 0.5s ease-out';
                            row.style.opacity = '0.5';
                            setTimeout(() => {
                                // Refresh data to get updated list
                                loadPendingPersonnelData();
                                updateApprovalStats();
                            }, 500);
                        }
                    } else {
                        throw new Error(data.message || 'Unknown error occurred');
                    }
                })
                .catch(error => {
                    console.error('Approval error:', error);
                    showNotification('error', 'Error: ' + error.message);
                    
                    // Reset button state
                    if (approveBtn) {
                        approveBtn.disabled = false;
                        approveBtn.innerHTML = '<i class="fas fa-check"></i>';
                    }
                });
            }
        }

        function rejectPersonnel(personnelId) {
            const reason = prompt('Masukkan alasan penolakan:');
            if (reason !== null && reason.trim() !== '') {
                // Show loading state
                const rejectBtn = document.querySelector(`button[onclick="rejectPersonnel(${personnelId})"]`);
                if (rejectBtn) {
                    rejectBtn.disabled = true;
                    rejectBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i>';
                }
                
                fetch('../../api/admin/approve-personnel.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json'
                    },
                    credentials: 'same-origin',
                    body: JSON.stringify({
                        personnel_id: personnelId,
                        action: 'reject',
                        comment: reason
                    })
                })
                .then(response => {
                    if (!response.ok) {
                        throw new Error(`HTTP error! status: ${response.status}`);
                    }
                    return response.json();
                })
                .then(data => {
                    if (data.success) {
                        // Show success message
                        showNotification('success', 'Data personel berhasil ditolak');
                        
                        // Remove the row from table or update status
                        const row = document.querySelector(`tr[data-personnel-id="${personnelId}"]`);
                        if (row) {
                            row.style.transition = 'opacity 0.5s ease-out';
                            row.style.opacity = '0.5';
                            setTimeout(() => {
                                // Refresh data to get updated list
                                loadPendingPersonnelData();
                                updateApprovalStats();
                            }, 500);
                        }
                    } else {
                        throw new Error(data.message || 'Unknown error occurred');
                    }
                })
                .catch(error => {
                    console.error('Rejection error:', error);
                    showNotification('error', 'Error: ' + error.message);
                    
                    // Reset button state
                    if (rejectBtn) {
                        rejectBtn.disabled = false;
                        rejectBtn.innerHTML = '<i class="fas fa-times"></i>';
                    }
                });
            }
        }

        // Notification system
        function showNotification(type, message) {
            // Remove existing notifications
            const existing = document.querySelectorAll('.notification');
            existing.forEach(notif => notif.remove());
            
            // Create notification element
            const notification = document.createElement('div');
            notification.className = `notification notification-${type}`;
            notification.style.cssText = `
                position: fixed;
                top: 20px;
                right: 20px;
                padding: 15px 20px;
                border-radius: 8px;
                color: white;
                font-weight: 500;
                z-index: 10000;
                max-width: 400px;
                box-shadow: 0 4px 12px rgba(0,0,0,0.15);
                transform: translateX(100%);
                transition: transform 0.3s ease-out;
            `;
            
            // Set background color based on type
            if (type === 'success') {
                notification.style.background = 'linear-gradient(135deg, #28a745, #20c997)';
            } else if (type === 'error') {
                notification.style.background = 'linear-gradient(135deg, #dc3545, #e83e8c)';
            } else {
                notification.style.background = 'linear-gradient(135deg, #17a2b8, #6f42c1)';
            }
            
            notification.innerHTML = `
                <div style="display: flex; align-items: center; gap: 10px;">
                    <i class="fas fa-${type === 'success' ? 'check-circle' : type === 'error' ? 'exclamation-circle' : 'info-circle'}"></i>
                    <span>${message}</span>
                    <button onclick="this.parentElement.parentElement.remove()" style="background: none; border: none; color: white; margin-left: auto; cursor: pointer;">
                        <i class="fas fa-times"></i>
                    </button>
                </div>
            `;
            
            document.body.appendChild(notification);
            
            // Animate in
            setTimeout(() => {
                notification.style.transform = 'translateX(0)';
            }, 100);
            
            // Auto remove after 5 seconds
            setTimeout(() => {
                notification.style.transform = 'translateX(100%)';
                setTimeout(() => {
                    if (notification.parentNode) {
                        notification.remove();
                    }
                }, 300);
            }, 5000);
        }

        // Auto-hide alerts after 5 seconds
        setTimeout(function() {
            const alerts = document.querySelectorAll('.alert');
            alerts.forEach(alert => {
                alert.style.opacity = '0';
                setTimeout(() => alert.remove(), 300);
            });
        }, 5000);

        // Logout function
        function confirmLogout() {
            if (confirm('Apakah Anda yakin ingin keluar dari sistem?')) {
                performLogout();
            }
        }

        function performLogout() {
            fetch('../../api/auth/logout.php', {
                method: 'GET',
                headers: {
                    'Accept': 'application/json',
                }
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    // Show success message
                    alert('Logout berhasil. Anda akan diarahkan ke halaman login.');
                    // Redirect to login page
                    window.location.href = '../../auth/login.php';
                } else {
                    alert('Terjadi kesalahan saat logout: ' + data.message);
                }
            })
            .catch(error => {
                console.error('Logout error:', error);
                // Even if there's an error, redirect to login page
                alert('Logout berhasil.');
                window.location.href = '../../auth/login.php';
            });
        }

        // Document Management Functions
        let currentDocumentPage = 1;
        let documentFilters = {
            search: '',
            type: '',
            sort_by: 'uploaded_at',
            sort_order: 'DESC'
        };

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
                    <div class="doc-type-card">
                        <i class="fas fa-folder-open"></i>
                        <div class="doc-info">
                            <h4>Tidak Ada Data</h4>
                            <span>0 dokumen</span>
                        </div>
                    </div>
                `;
                return;
            }

            const iconMapping = {
                'Identitas': 'fas fa-id-card',
                'Pendidikan': 'fas fa-graduation-cap',
                'Sertifikat': 'fas fa-certificate',
                'Kepangkatan': 'fas fa-star',
                'Keluarga': 'fas fa-heart',
                'Administrasi': 'fas fa-file-alt',
                'Lainnya': 'fas fa-folder'
            };

            container.innerHTML = stats.category_stats.map(category => `
                <div class="doc-type-card" onclick="filterByCategory('${category.category}')">
                    <i class="${iconMapping[category.category] || 'fas fa-folder'}"></i>
                    <div class="doc-info">
                        <h4>${category.category}</h4>
                        <span>${category.count} dokumen</span>
                        <small>${formatFileSize(category.total_size)}</small>
                    </div>
                </div>
            `).join('');
        }

        async function loadDocuments() {
            try {
                const params = new URLSearchParams({
                    page: currentDocumentPage,
                    limit: 20,
                    ...documentFilters
                });

                const response = await fetch(`../../api/admin/get-documents.php?${params}`);
                const data = await response.json();
                
                if (data.success) {
                    updateDocumentsTable(data.data.documents);
                    updateDocumentsPagination(data.data.pagination);
                } else {
                    console.error('Error loading documents:', data.message);
                    showDocumentsError('Gagal memuat data dokumen');
                }
            } catch (error) {
                console.error('Error loading documents:', error);
                showDocumentsError('Terjadi kesalahan saat memuat data');
            }
        }

        function updateDocumentsTable(documents) {
            const tbody = document.getElementById('documentsTableBody');
            
            if (!documents || documents.length === 0) {
                tbody.innerHTML = `
                    <tr>
                        <td colspan="6" class="text-center">
                            <div class="empty-state">
                                <i class="fas fa-folder-open fa-2x"></i>
                                <p>Tidak ada dokumen ditemukan</p>
                            </div>
                        </td>
                    </tr>
                `;
                return;
            }

            tbody.innerHTML = documents.map(doc => `
                <tr>
                    <td>
                        <div class="personnel-info">
                            <div class="personnel-name">${doc.personnel_name}</div>
                            <div class="personnel-details">
                                ${doc.personnel_nrp} • ${doc.personnel_rank} • ${doc.personnel_branch}
                            </div>
                        </div>
                    </td>
                    <td>
                        <span class="doc-type-badge ${getDocTypeClass(doc.document_type)}">
                            ${doc.document_type_label}
                        </span>
                    </td>
                    <td>
                        <div class="file-info">
                            <div class="file-icon ${doc.file_extension}">
                                <i class="fas fa-file"></i>
                            </div>
                            <div class="file-details">
                                <h5>${doc.file_name}</h5>
                                <small>${doc.time_ago}</small>
                            </div>
                        </div>
                    </td>
                    <td>${doc.file_size}</td>
                    <td>${doc.uploaded_at_formatted}</td>
                    <td>
                        <div class="action-buttons">
                            <a href="../../api/admin/download-document.php?id=${doc.id}" 
                               class="btn-sm btn-download" title="Download">
                                <i class="fas fa-download"></i>
                            </a>
                            <button class="btn-sm btn-delete" 
                                    onclick="deleteDocument(${doc.id}, '${doc.file_name}')" 
                                    title="Hapus">
                                <i class="fas fa-trash"></i>
                            </button>
                        </div>
                    </td>
                </tr>
            `).join('');
        }

        function updateDocumentsPagination(pagination) {
            const container = document.getElementById('documentsPagination');
            
            if (pagination.total_pages <= 1) {
                container.innerHTML = `
                    <div class="pagination-info">
                        Menampilkan ${pagination.total_records} dokumen
                    </div>
                `;
                return;
            }

            let paginationHtml = `
                <div class="pagination-info">
                    Halaman ${pagination.current_page} dari ${pagination.total_pages} 
                    (${pagination.total_records} dokumen)
                </div>
                <div class="pagination-buttons">
            `;

            // Previous button
            if (pagination.has_prev) {
                paginationHtml += `
                    <button class="pagination-btn" onclick="goToDocumentPage(${pagination.current_page - 1})">
                        <i class="fas fa-chevron-left"></i>
                    </button>
                `;
            }

            // Page numbers
            const startPage = Math.max(1, pagination.current_page - 2);
            const endPage = Math.min(pagination.total_pages, pagination.current_page + 2);

            for (let i = startPage; i <= endPage; i++) {
                const activeClass = i === pagination.current_page ? 'active' : '';
                paginationHtml += `
                    <button class="pagination-btn ${activeClass}" onclick="goToDocumentPage(${i})">
                        ${i}
                    </button>
                `;
            }

            // Next button
            if (pagination.has_next) {
                paginationHtml += `
                    <button class="pagination-btn" onclick="goToDocumentPage(${pagination.current_page + 1})">
                        <i class="fas fa-chevron-right"></i>
                    </button>
                `;
            }

            paginationHtml += '</div>';
            container.innerHTML = paginationHtml;
        }

        // Event handlers
        function searchDocuments() {
            const searchInput = document.getElementById('documentSearch');
            documentFilters.search = searchInput.value;
            currentDocumentPage = 1;
            loadDocuments();
        }

        function filterDocuments() {
            const typeFilter = document.getElementById('typeFilter');
            const sortBy = document.getElementById('sortBy');
            const sortOrder = document.getElementById('sortOrder');
            
            documentFilters.type = typeFilter.value;
            documentFilters.sort_by = sortBy.value;
            documentFilters.sort_order = sortOrder.value;
            currentDocumentPage = 1;
            loadDocuments();
        }

        function refreshDocuments() {
            loadDocumentStats();
            loadDocuments();
            showToast('Data dokumen telah diperbarui', 'success');
        }

        async function deleteDocument(documentId, fileName) {
            if (!confirm(`Hapus dokumen "${fileName}"?\\nTindakan ini tidak dapat dibatalkan.`)) {
                return;
            }

            try {
                const response = await fetch('../../api/admin/delete-document.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                    },
                    body: JSON.stringify({
                        document_id: documentId
                    })
                });

                const data = await response.json();
                
                if (data.success) {
                    showToast('Dokumen berhasil dihapus', 'success');
                    loadDocuments();
                    loadDocumentStats();
                } else {
                    showToast('Gagal menghapus dokumen: ' + data.message, 'error');
                }
            } catch (error) {
                console.error('Error deleting document:', error);
                showToast('Terjadi kesalahan saat menghapus dokumen', 'error');
            }
        }

        function exportDocuments() {
            showToast('Fitur export akan segera tersedia', 'info');
        }

        function goToDocumentPage(page) {
            currentDocumentPage = page;
            loadDocuments();
        }

        function getDocTypeClass(type) {
            const typeMapping = {
                'KTP': 'identitas',
                'KK': 'identitas',
                'AKTE_KELAHIRAN': 'identitas',
                'FOTO': 'identitas',
                'IJAZAH_UMUM': 'pendidikan',
                'IJAZAH_MILITER': 'pendidikan',
                'SERTIFIKAT_KURSUS': 'sertifikat',
                'SERTIFIKAT_KEAHLIAN': 'sertifikat',
                'SKEP_PANGKAT': 'kepangkatan',
                'SKEP_JABATAN': 'kepangkatan',
                'BUKU_NIKAH': 'keluarga',
                'RH': 'administrasi'
            };
            
            return typeMapping[type] || 'identitas';
        }

        function formatFileSize(bytes) {
            if (typeof bytes === 'string') return bytes;
            if (bytes >= 1073741824) {
                return (bytes / 1073741824).toFixed(2) + ' GB';
            } else if (bytes >= 1048576) {
                return (bytes / 1048576).toFixed(2) + ' MB';
            } else if (bytes >= 1024) {
                return (bytes / 1024).toFixed(2) + ' KB';
            } else {
                return bytes + ' bytes';
            }
        }

        function showToast(message, type = 'info') {
            const toast = document.createElement('div');
            toast.className = `toast toast-${type}`;
            toast.innerHTML = `
                <i class="fas fa-${type === 'success' ? 'check' : type === 'error' ? 'times' : 'info'}"></i>
                <span>${message}</span>
            `;
            
            toast.style.cssText = `
                position: fixed;
                top: 20px;
                right: 20px;
                padding: 12px 20px;
                border-radius: 6px;
                color: white;
                font-weight: 500;
                z-index: 9999;
                display: flex;
                align-items: center;
                gap: 8px;
                background: ${type === 'success' ? '#28a745' : type === 'error' ? '#dc3545' : '#17a2b8'};
                box-shadow: 0 4px 12px rgba(0,0,0,0.2);
                transform: translateX(400px);
                transition: transform 0.3s ease;
            `;
            
            document.body.appendChild(toast);
            
            setTimeout(() => {
                toast.style.transform = 'translateX(0)';
            }, 100);
            
            setTimeout(() => {
                toast.style.transform = 'translateX(400px)';
                setTimeout(() => {
                    document.body.removeChild(toast);
                }, 300);
            }, 300);
        }

        // Initialize document management when section is shown
        const originalShowSection = showSection;
        showSection = function(section) {
            originalShowSection(section);
            if (section === 'documents') {
                setTimeout(() => {
                    loadDocumentStats();
                    loadDocuments();
                }, 100);
            }
        };

        // Auto-refresh for document management
        setInterval(() => {
            if (currentSection === 'documents') {
                loadDocumentStats();
            }
        }, 30000);
    </script>

    <!-- Personnel Detail Modal -->
    <div id="personnelDetailModal" class="modal">
        <div class="modal-content large">
            <div class="modal-header">
                <h3>Detail Data Personel</h3>
                <span class="close" onclick="closePersonnelDetailModal()">&times;</span>
            </div>
            <div class="modal-body">
                <div id="personnelDetailContent">
                    <div class="loading">
                        <i class="fas fa-spinner fa-spin"></i>
                        <span>Memuat data...</span>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
        });

        // Include document management functions from original code
        let currentDocumentPage = 1;
        let documentFilters = {
            search: '',
            type: '',
            sort_by: 'uploaded_at',
            sort_order: 'DESC'
        };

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
                    <div class="stat-card">
                        <div class="stat-icon">
                            <i class="fas fa-folder-open"></i>
                        </div>
                        <div class="stat-number">0</div>
                        <div class="stat-label">Tidak Ada Data</div>
                    </div>
                `;
                return;
            }

            const iconMapping = {
                'Identitas': 'fas fa-id-card',
                'Pendidikan': 'fas fa-graduation-cap',
                'Sertifikat': 'fas fa-certificate',
                'Kepangkatan': 'fas fa-star',
                'Keluarga': 'fas fa-heart',
                'Administrasi': 'fas fa-file-alt',
                'Lainnya': 'fas fa-folder'
            };

            container.innerHTML = stats.category_stats.map(category => `
                <div class="stat-card">
                    <div class="stat-icon">
                        <i class="${iconMapping[category.category] || 'fas fa-folder'}"></i>
                    </div>
                    <div class="stat-number">${category.count}</div>
                    <div class="stat-label">${category.category}</div>
                </div>
            `).join('');
        }

        async function loadDocuments() {
            try {
                const params = new URLSearchParams({
                    page: currentDocumentPage,
                    limit: 20,
                    ...documentFilters
                });

                const response = await fetch(`../../api/admin/get-documents.php?${params}`);
                const data = await response.json();
                
                if (data.success) {
                    updateDocumentsTable(data.data.documents);
                    updateDocumentsPagination(data.data.pagination);
                } else {
                    console.error('Error loading documents:', data.message);
                }
            } catch (error) {
                console.error('Error loading documents:', error);
            }
        }

        function updateDocumentsTable(documents) {
            const tbody = document.getElementById('documentsTableBody');
            
            if (!documents || documents.length === 0) {
                tbody.innerHTML = `
                    <tr>
                        <td colspan="6" class="text-center">
                            <div class="loading">Tidak ada dokumen ditemukan</div>
                        </td>
                    </tr>
                `;
                return;
            }

            tbody.innerHTML = documents.map(doc => `
                <tr>
                    <td>
                        <div>
                            <div style="font-weight: 500;">${doc.personnel_name}</div>
                            <div style="font-size: 12px; color: #6c757d;">
                                ${doc.personnel_nrp} • ${doc.personnel_rank} • ${doc.personnel_branch}
                            </div>
                        </div>
                    </td>
                    <td>
                        <span class="doc-type-badge">
                            ${doc.document_type_label}
                        </span>
                    </td>
                    <td>
                        <div style="display: flex; align-items: center; gap: 10px;">
                            <div style="width: 32px; height: 32px; background: #007bff; border-radius: 4px; display: flex; align-items: center; justify-content: center; color: white;">
                                <i class="fas fa-file"></i>
                            </div>
                            <div>
                                <div style="font-weight: 500; font-size: 14px;">${doc.file_name}</div>
                                <div style="font-size: 12px; color: #6c757d;">${doc.time_ago}</div>
                            </div>
                        </div>
                    </td>
                    <td>${doc.file_size}</td>
                    <td>${doc.uploaded_at_formatted}</td>
                    <td>
                        <div class="action-buttons">
                            <a href="../../api/admin/download-document.php?id=${doc.id}" 
                               class="btn-sm btn-download" title="Download">
                                <i class="fas fa-download"></i>
                            </a>
                            <button class="btn-sm btn-delete" 
                                    onclick="deleteDocument(${doc.id}, '${doc.file_name}')" 
                                    title="Hapus">
                                <i class="fas fa-trash"></i>
                            </button>
                        </div>
                    </td>
                </tr>
            `).join('');
        }

        function updateDocumentsPagination(pagination) {
            const container = document.getElementById('documentsPagination');
            
            if (pagination.total_pages <= 1) {
                container.innerHTML = `
                    <div style="text-align: center; padding: 10px; color: #6c757d;">
                        Menampilkan ${pagination.total_records} dokumen
                    </div>
                `;
                return;
            }

            let paginationHtml = `
                <div style="display: flex; justify-content: space-between; align-items: center; padding: 15px;">
                    <div>
                        Halaman ${pagination.current_page} dari ${pagination.total_pages} 
                        (${pagination.total_records} dokumen)
                    </div>
                    <div style="display: flex; gap: 5px;">
            `;

            if (pagination.has_prev) {
                paginationHtml += `
                    <button class="btn btn-primary" onclick="goToDocumentPage(${pagination.current_page - 1})">
                        <i class="fas fa-chevron-left"></i>
                    </button>
                `;
            }

            const startPage = Math.max(1, pagination.current_page - 2);
            const endPage = Math.min(pagination.total_pages, pagination.current_page + 2);

            for (let i = startPage; i <= endPage; i++) {
                const activeClass = i === pagination.current_page ? 'btn-success' : 'btn-primary';
                paginationHtml += `
                    <button class="btn ${activeClass}" onclick="goToDocumentPage(${i})">
                        ${i}
                    </button>
                `;
            }

            if (pagination.has_next) {
                paginationHtml += `
                    <button class="btn btn-primary" onclick="goToDocumentPage(${pagination.current_page + 1})">
                        <i class="fas fa-chevron-right"></i>
                    </button>
                `;
            }

            paginationHtml += '</div></div>';
            container.innerHTML = paginationHtml;
        }

        function searchDocuments() {
            const searchInput = document.getElementById('documentSearch');
            documentFilters.search = searchInput.value;
            currentDocumentPage = 1;
            loadDocuments();
        }

        function filterDocuments() {
            const typeFilter = document.getElementById('typeFilter');
            const sortBy = document.getElementById('sortBy');
            const sortOrder = document.getElementById('sortOrder');
            
            documentFilters.type = typeFilter.value;
            documentFilters.sort_by = sortBy.value;
            documentFilters.sort_order = sortOrder.value;
            currentDocumentPage = 1;
            loadDocuments();
        }

        function goToDocumentPage(page) {
            currentDocumentPage = page;
            loadDocuments();
        }

        async function deleteDocument(documentId, fileName) {
            if (!confirm(`Hapus dokumen "${fileName}"?\\nTindakan ini tidak dapat dibatalkan.`)) {
                return;
            }

            try {
                const response = await fetch('../../api/admin/delete-document.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                    },
                    body: JSON.stringify({
                        document_id: documentId
                    })
                });

                const data = await response.json();
                
                if (data.success) {
                    showToast('Dokumen berhasil dihapus', 'success');
                    loadDocuments();
                    loadDocumentStats();
                } else {
                    showToast('Gagal menghapus dokumen: ' + data.message, 'error');
                }
            } catch (error) {
                console.error('Error deleting document:', error);
                showToast('Terjadi kesalahan saat menghapus dokumen', 'error');
            }
        }
    </script>
</body>
</html>