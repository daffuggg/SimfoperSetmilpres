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
    <title>Data Pribadi - Sistem Personel TNI-POLRI</title>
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

        .nav-breadcrumb {
            display: flex;
            align-items: center;
            gap: 10px;
            color: rgba(255,255,255,0.8);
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
            background: linear-gradient(135deg, #A90000, #800000);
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
            background: linear-gradient(135deg, #D4AF37, #F9E076);
            color: #212121;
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

        /* Main Container */
        .main-container {
            max-width: 1000px;
            margin: 30px auto;
            padding: 0 20px;
        }

        /* Progress Indicator */
        .progress-container {
            background: white;
            border-radius: 15px;
            padding: 25px;
            margin-bottom: 30px;
            box-shadow: 0 8px 25px rgba(0, 0, 0, 0.1);
        }

        .progress-steps {
            display: flex;
            justify-content: space-between;
            align-items: center;
            position: relative;
            margin-bottom: 20px;
        }

        .progress-line {
            position: absolute;
            top: 20px;
            left: 0;
            width: 100%;
            height: 3px;
            background: #e9ecef;
            border-radius: 2px;
            z-index: 1;
        }

        .progress-line-fill {
            height: 100%;
            background: linear-gradient(135deg, #D4AF37, #F9E076);
            border-radius: 2px;
            transition: width 0.5s ease;
            width: 0%;
        }

        .step {
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 8px;
            z-index: 2;
            position: relative;
        }

        .step-circle {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            background: #e9ecef;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 600;
            transition: all 0.3s ease;
            color: #6c757d;
        }

        .step.active .step-circle {
            background: linear-gradient(135deg, #D4AF37, #F9E076);
            color: #212121;
            transform: scale(1.1);
        }

        .step.completed .step-circle {
            background: linear-gradient(135deg, #A90000, #800000);
            color: white;
        }

        .step-label {
            font-size: 0.8rem;
            text-align: center;
            color: #6c757d;
            font-weight: 500;
        }

        .step.active .step-label {
            color: #ffd700;
            font-weight: 600;
        }

        /* Form Container */
        .form-container {
            background: white;
            border-radius: 20px;
            padding: 40px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.1);
            border: 2px solid rgba(255, 215, 0, 0.1);
        }

        .form-step {
            display: none;
        }

        .form-step.active {
            display: block;
            animation: fadeIn 0.5s ease-in-out;
        }

        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(20px); }
            to { opacity: 1; transform: translateY(0); }
        }

        .step-title {
            font-size: 1.8rem;
            margin-bottom: 10px;
            background: linear-gradient(135deg, #D4AF37, #F9E076);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
            font-weight: 700;
        }

        .step-subtitle {
            color: #6c757d;
            margin-bottom: 30px;
            font-size: 1rem;
        }

        /* Photo Upload Section */
        .photo-upload {
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 20px;
            margin-bottom: 30px;
            padding: 30px;
            border: 2px dashed rgba(255, 215, 0, 0.3);
            border-radius: 15px;
            background: rgba(255, 215, 0, 0.05);
        }

        .photo-preview {
            width: 150px;
            height: 150px;
            border-radius: 50%;
            overflow: hidden;
            border: 4px solid #ffd700;
            display: flex;
            align-items: center;
            justify-content: center;
            background: #f8f9fa;
            position: relative;
        }

        .photo-preview img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        .photo-placeholder {
            font-size: 3rem;
            color: #D4AF37;
        }

        .photo-upload-btn {
            position: relative;
            overflow: hidden;
            display: inline-block;
        }

        .photo-upload-btn input {
            position: absolute;
            left: -9999px;
        }

        .upload-btn {
            background: linear-gradient(135deg, #D4AF37, #F9E076);
            color: #212121;
            padding: 12px 24px;
            border: none;
            border-radius: 25px;
            cursor: pointer;
            font-weight: 600;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .upload-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 20px rgba(212, 175, 55, 0.3);
        }

        /* Form Grid */
        .form-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }

        .form-group {
            display: flex;
            flex-direction: column;
            gap: 8px;
        }

        .form-group.full-width {
            grid-column: 1 / -1;
        }

        .form-label {
            font-weight: 600;
            color: #2c3e50;
            font-size: 0.9rem;
        }

        .form-label.required::after {
            content: '*';
            color: #dc3545;
            margin-left: 4px;
        }

        .form-input {
            padding: 12px 16px;
            border: 2px solid #e9ecef;
            border-radius: 10px;
            font-size: 1rem;
            transition: all 0.3s ease;
            background: white;
        }

        .form-input:focus {
            outline: none;
            border-color: #D4AF37;
            box-shadow: 0 0 0 3px rgba(212, 175, 55, 0.1);
        }

        .form-input:invalid {
            border-color: #A90000;
        }

        .form-input[readonly] {
            background: #f8f9fa;
            color: #6c757d;
            cursor: not-allowed;
        }

        .auto-calculated {
            background: linear-gradient(135deg, rgba(212, 175, 55, 0.1), rgba(249, 224, 118, 0.1));
            border-color: rgba(212, 175, 55, 0.3);
            font-weight: 600;
        }

        /* Navigation Buttons */
        .form-navigation {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-top: 40px;
            gap: 15px;
        }

        .nav-btn {
            padding: 12px 30px;
            border: none;
            border-radius: 25px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            gap: 8px;
            font-size: 1rem;
        }

        .nav-btn:disabled {
            opacity: 0.5;
            cursor: not-allowed;
        }

        .prev-btn {
            background: #212121;
            color: white;
        }

        .prev-btn:hover:not(:disabled) {
            background: #5a6268;
            transform: translateY(-2px);
        }

        .next-btn {
            background: linear-gradient(135deg, #D4AF37, #F9E076);
            color: #212121;
        }

        .next-btn:hover:not(:disabled) {
            transform: translateY(-2px);
            box-shadow: 0 8px 20px rgba(212, 175, 55, 0.3);
        }

        .submit-btn {
            background: linear-gradient(135deg, #A90000, #800000);
            color: white;
        }

        .submit-btn:hover:not(:disabled) {
            transform: translateY(-2px);
            box-shadow: 0 8px 20px rgba(169, 0, 0, 0.3);
        }

        /* Loading States */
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

        @keyframes pulse {
            0%, 100% { opacity: 1; }
            50% { opacity: 0.3; }
        }

        /* Pending Changes Styles */
        .pending-changes-card {
            background: linear-gradient(135deg, rgba(212, 175, 55, 0.1) 0%, rgba(249, 224, 118, 0.2) 100%);
            border: 1px solid #D4AF37;
            border-radius: 12px;
            padding: 20px;
            margin-bottom: 20px;
            box-shadow: 0 4px 12px rgba(212, 175, 55, 0.2);
        }

        .pending-changes-title {
            color: #8B7400;
            font-weight: 600;
            font-size: 1.1rem;
            margin-bottom: 10px;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .pending-changes-description {
            color: #856404;
            margin-bottom: 15px;
            font-size: 0.9rem;
        }

        .change-item {
            background: rgba(255, 255, 255, 0.7);
            border-radius: 8px;
            padding: 10px 15px;
            margin-bottom: 8px;
            display: flex;
            align-items: center;
            gap: 10px;
            position: relative;
        }

        .change-field {
            font-weight: 600;
            color: #495057;
            min-width: 120px;
        }

        .change-values {
            flex: 1;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .change-time {
            font-size: 0.7rem;
            color: #6c757d;
            margin-left: auto;
            opacity: 0.8;
        }

        .old-value {
            color: #dc3545;
            text-decoration: line-through;
            opacity: 0.8;
        }

        .new-value {
            color: #28a745;
            font-weight: 500;
        }

        .change-arrow {
            color: #6c757d;
            font-size: 0.8rem;
        }

        .history-section {
            margin-top: 20px;
        }

        .history-section-title {
            color: #495057;
            font-weight: 600;
            font-size: 1rem;
            margin-bottom: 15px;
            padding-bottom: 8px;
            border-bottom: 2px solid #e9ecef;
        }

        /* Success Message */
        .success-message {
            background: linear-gradient(135deg, #d4edda, #c3e6cb);
            border: 2px solid #28a745;
            border-radius: 15px;
            padding: 20px;
            margin-bottom: 20px;
            color: #155724;
            display: none;
        }

        .success-message.show {
            display: block;
            animation: slideDown 0.5s ease-out;
        }

        /* History Section */
        .history-item {
            background: #f8f9fa;
            border: 2px solid #e9ecef;
            border-radius: 15px;
            padding: 20px;
            margin-bottom: 15px;
            transition: all 0.3s ease;
        }

        .history-item:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(0, 0, 0, 0.1);
        }
        
        .history-approved {
            border-left: 5px solid #28a745;
        }
        
        .history-rejected {
            border-left: 5px solid #dc3545;
        }
        
        .history-pending {
            border-left: 5px solid #ffc107;
        }

        .history-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 10px;
        }
        
        .history-field {
            margin-bottom: 10px;
            font-size: 0.95rem;
        }
        
        .old-value {
            color: #6c757d;
            text-decoration: line-through;
            margin-right: 5px;
        }
        
        .new-value {
            color: #000;
            font-weight: 500;
        }
        
        .history-comment {
            padding: 8px 12px;
            background-color: #f8d7da;
            border-left: 3px solid #dc3545;
            border-radius: 4px;
            margin-top: 10px;
            font-size: 0.9rem;
        }
        
        .badge {
            padding: 4px 8px;
            border-radius: 4px;
            font-size: 0.75rem;
            font-weight: 600;
        }
        
        .badge-success {
            background-color: rgba(212, 175, 55, 0.2);
            color: #8B7400;
        }
        
        .badge-danger {
            background-color: rgba(169, 0, 0, 0.2);
            color: #800000;
        }
        
        .badge-warning {
            background-color: rgba(249, 224, 118, 0.3);
            color: #8B7400;
        }
        
        /* Status counts styling */
        .history-status-counts {
            display: flex;
            justify-content: space-between;
            margin-bottom: 20px;
        }
        
        .status-count {
            flex: 1;
            text-align: center;
            padding: 15px;
            border-radius: 10px;
            margin: 0 10px;
            box-shadow: 0 4px 10px rgba(0, 0, 0, 0.05);
            transition: all 0.3s ease;
        }
        
        .status-count:hover {
            transform: translateY(-5px);
            box-shadow: 0 8px 15px rgba(0, 0, 0, 0.1);
        }
        
        .status-pending {
            background-color: #fff3cd;
            border: 1px solid #ffeeba;
        }
        
        .status-approved {
            background-color: #d4edda;
            border: 1px solid #c3e6cb;
        }
        
        .status-rejected {
            background-color: #f8d7da;
            border: 1px solid #f5c6cb;
        }
        
        .count-number {
            font-size: 2rem;
            font-weight: bold;
            line-height: 1;
            margin-bottom: 5px;
        }
        
        .status-pending .count-number {
            color: #856404;
        }
        
        .status-approved .count-number {
            color: #155724;
        }
        
        .status-rejected .count-number {
            color: #721c24;
        }
        
        .count-label {
            font-size: 0.9rem;
            font-weight: 500;
            align-items: center;
            margin-bottom: 15px;
        }

        .history-field {
            font-weight: 600;
            color: #2c3e50;
            font-size: 1.1rem;
        }

        .history-status {
            padding: 6px 12px;
            border-radius: 20px;
            font-size: 0.8rem;
            font-weight: 600;
            text-transform: uppercase;
        }

        .status-pending {
            background: #fff3cd;
            color: #856404;
            border: 1px solid #ffeaa7;
        }

        .status-approved {
            background: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }

        .status-rejected {
            background: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }

        .history-changes {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 15px;
            margin-bottom: 15px;
        }

        .change-item {
            background: white;
            border-radius: 10px;
            padding: 15px;
        }

        .change-label {
            font-size: 0.8rem;
            color: #7f8c8d;
            font-weight: 600;
            margin-bottom: 5px;
        }

        .change-value {
            color: #2c3e50;
            font-weight: 500;
        }

        .old-value {
            text-decoration: line-through;
            color: #dc3545;
        }

        .new-value {
            color: #28a745;
        }

        .history-meta {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding-top: 15px;
            border-top: 1px solid #e9ecef;
            font-size: 0.85rem;
            color: #7f8c8d;
        }

        .admin-comment {
            background: rgba(255, 215, 0, 0.1);
            border: 1px solid rgba(255, 215, 0, 0.3);
            border-radius: 10px;
            padding: 15px;
            margin-top: 15px;
        }

        .admin-comment-label {
            font-weight: 600;
            color: #856404;
            margin-bottom: 8px;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .no-history {
            text-align: center;
            padding: 40px 20px;
            color: #7f8c8d;
        }

        .no-history i {
            font-size: 3rem;
            margin-bottom: 15px;
            color: #bdc3c7;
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

            .form-container {
                padding: 25px;
            }

            .form-grid {
                grid-template-columns: 1fr;
            }

            .progress-steps {
                flex-wrap: wrap;
                gap: 15px;
            }

            .step-label {
                font-size: 0.7rem;
            }

            .form-navigation {
                flex-direction: column-reverse;
                align-items: stretch;
            }

            .nav-btn {
                width: 100%;
                justify-content: center;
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
                <div class="header-title">SIMFOPERS TNI POLRI</div>
            </div>
            <div class="nav-breadcrumb">
                <a href="dashboard.php">
                    <i class="fas fa-home"></i>
                    Dashboard
                </a>
                <i class="fas fa-chevron-right"></i>
                <span>Data Pribadi</span>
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
        <!-- Progress Indicator -->
        <div class="progress-container">
            <div class="progress-steps">
                <div class="progress-line">
                    <div class="progress-line-fill" id="progressFill"></div>
                </div>
                <div class="step active" data-step="1">
                    <div class="step-circle">1</div>
                    <div class="step-label">Data Identitas</div>
                </div>
                <div class="step" data-step="2">
                    <div class="step-circle">2</div>
                    <div class="step-label">Data Kepegawaian</div>
                </div>
                <div class="step" data-step="3">
                    <div class="step-circle">3</div>
                    <div class="step-label">Data Jabatan</div>
                </div>
                <div class="step" data-step="4">
                    <div class="step-circle">4</div>
                    <div class="step-label">Data Pribadi</div>
                </div>
            </div>
        </div>

        <!-- Success Message -->
        <div class="success-message" id="successMessage">
            <h4><i class="fas fa-check-circle"></i> Berhasil!</h4>
            <p id="successText"></p>
        </div>

        <!-- Form Container -->
        <div class="form-container">
            <form id="profileForm">
                <!-- Step 1: Data Identitas + Foto -->
                <div class="form-step active" id="step1">
                    <h2 class="step-title">Data Identitas</h2>
                    <p class="step-subtitle">Lengkapi data identitas dan upload foto profil Anda</p>

                    <!-- Photo Upload -->
                    <div class="photo-upload">
                        <div class="photo-preview" id="photoPreview">
                            <i class="fas fa-user photo-placeholder" id="photoPlaceholder"></i>
                        </div>
                        <div class="photo-upload-btn">
                            <input type="file" id="photoInput" accept="image/jpeg,image/jpg,image/png">
                            <button type="button" class="upload-btn" onclick="document.getElementById('photoInput').click()">
                                <i class="fas fa-camera"></i>
                                Pilih Foto
                            </button>
                        </div>
                        <p style="color: #6c757d; font-size: 0.8rem; text-align: center;">
                            Format: JPG, JPEG, PNG. Maksimal 2MB
                        </p>
                    </div>

                    <!-- Form Fields -->
                    <div class="form-grid">
                        <div class="form-group">
                            <label class="form-label required" for="nrp">NRP</label>
                            <input type="text" id="nrp" name="nrp" class="form-input" required>
                        </div>
                        <div class="form-group">
                            <label class="form-label required" for="nama">Nama Lengkap</label>
                            <input type="text" id="nama" name="nama" class="form-input" required>
                        </div>
                        <div class="form-group">
                            <label class="form-label required" for="tempat_lahir">Tempat Lahir</label>
                            <input type="text" id="tempat_lahir" name="tempat_lahir" class="form-input" required placeholder="Masukkan kota/kabupaten tempat lahir">
                        </div>
                        <div class="form-group">
                            <label class="form-label required" for="tanggal_lahir">Tanggal Lahir</label>
                            <input type="date" id="tanggal_lahir" name="tanggal_lahir" class="form-input" required>
                        </div>
                        <div class="form-group">
                            <label class="form-label" for="umur">Umur</label>
                            <input type="text" id="umur" name="umur" class="form-input auto-calculated" readonly placeholder="Akan terhitung otomatis">
                        </div>
                        <div class="form-group">
                            <label class="form-label required" for="jenis_kelamin">Jenis Kelamin</label>
                            <select id="jenis_kelamin" name="jenis_kelamin" class="form-input" required>
                                <option value="">Pilih Jenis Kelamin</option>
                                <option value="Laki-laki">Laki-laki</option>
                                <option value="Perempuan">Perempuan</option>
                            </select>
                        </div>
                    </div>
                </div>

                <!-- Step 2: Data Kepegawaian -->
                <div class="form-step" id="step2">
                    <h2 class="step-title">Data Kepegawaian</h2>
                    <p class="step-subtitle">Informasi pangkat, matra, dan sumber masuk TNI/POLRI</p>

                    <div class="form-grid">
                        <div class="form-group">
                            <label class="form-label required" for="pangkat">Pangkat</label>
                            <select id="pangkat" name="pangkat" class="form-input" required>
                                <option value="">Pilih Pangkat</option>
                                <option value="Mayjen TNI">Mayjen TNI</option>
                                <option value="Laksda TNI">Laksda TNI</option>
                                <option value="Marsda TNI">Marsda TNI</option>
                                <option value="Irjen Pol">Irjen Pol</option>
                                <option value="Brigjen TNI">Brigjen TNI</option>
                                <option value="Laksma TNI">Laksma TNI</option>
                                <option value="Marsma TNI">Marsma TNI</option>
                                <option value="Brigjen Pol">Brigjen Pol</option>
                                <option value="Kolonel">Kolonel</option>
                                <option value="Kombes Pol">Kombes Pol</option>
                                <option value="Letkol">Letkol</option>
                                <option value="AKBP">AKBP</option>
                                <option value="Mayor">Mayor</option>
                                <option value="Kompol">Kompol</option>
                                <option value="Kapten">Kapten</option>
                                <option value="AKP">AKP</option>
                                <option value="Lettu">Lettu</option>
                                <option value="Iptu">Iptu</option>
                                <option value="Letda">Letda</option>
                                <option value="Ipda">Ipda</option>
                                <option value="Peltu">Peltu</option>
                                <option value="Aiptu">Aiptu</option>
                                <option value="Pelda">Pelda</option>
                                <option value="Aipda">Aipda</option>
                                <option value="Serma">Serma</option>
                                <option value="Bripka">Bripka</option>
                                <option value="Serka">Serka</option>
                                <option value="Brigpol">Brigpol</option>
                                <option value="Sertu">Sertu</option>
                                <option value="Briptu">Briptu</option>
                                <option value="Serda">Serda</option>
                                <option value="Bripda">Bripda</option>
                                <option value="Kopka">Kopka</option>
                                <option value="Abrip">Abrip</option>
                                <option value="Koptu">Koptu</option>
                                <option value="Abriptu">Abriptu</option>
                                <option value="Kopda">Kopda</option>
                                <option value="Abripda">Abripda</option>
                                <option value="Praka">Praka</option>
                                <option value="KLK">KLK</option>
                                <option value="Bharaka">Bharaka</option>
                                <option value="Pratu">Pratu</option>
                                <option value="KLS">KLS</option>
                                <option value="Bharatu">Bharatu</option>
                                <option value="Prada">Prada</option>
                                <option value="KLD">KLD</option>
                                <option value="Bharada">Bharada</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label class="form-label required" for="matra">Matra</label>
                            <select id="matra" name="matra" class="form-input" required>
                                <option value="">Pilih Matra</option>
                                <option value="TNI AD">TNI AD</option>
                                <option value="TNI AU">TNI AU</option>
                                <option value="TNI AL">TNI AL</option>
                                <option value="POLRI">POLRI</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label class="form-label" for="korp">Korp</label>
                            <input type="text" id="korp" name="korp" class="form-input">
                        </div>
                        <div class="form-group">
                            <label class="form-label" for="sumber_masuk_tni">Sumber Masuk TNI/POLRI</label>
                            <input type="text" id="sumber_masuk_tni" name="sumber_masuk_tni" class="form-input">
                        </div>
                        <div class="form-group">
                            <label class="form-label" for="tmt_masuk_tni">TMT TNI/POLRI</label>
                            <input type="date" id="tmt_masuk_tni" name="tmt_masuk_tni" class="form-input tmt-field" data-modified="false" onchange="validateDate(this)">
                        </div>
                        <div class="form-group">
                            <label class="form-label" for="masa_kerja">Masa Kerja</label>
                            <input type="text" id="masa_kerja" name="masa_kerja" class="form-input auto-calculated" readonly placeholder="Akan terhitung otomatis">
                        </div>
                        <div class="form-group">
                            <label class="form-label required" for="satker">Satuan Kerja</label>
                            <select id="satker" name="satker" class="form-input" required>
                                <option value="">Pilih Satuan Kerja</option> 
                                <option value="Sekretariat Kemensetneg">Sekretariat Kemensetneg</option>
                                <option value="Sekretariat Presiden">Sekretariat Presiden</option>
                                <option value="Sekretariat Wakil Presiden">Sekretariat Wakil Presiden</option>
                                <option value="Sekretariat Militer Presiden">Sekretariat Militer Presiden</option>
                                <option value="Sekretariat Dukungan Kabinet">Sekretariat Dukungan Kabinet</option>
                                <option value="Sekretariat Kantor Komunikasi Presiden">Sekretariat Kantor Komunikasi Presiden</option>  
                                <option value="Sekretariat Kantor Staf Presiden">Sekretariat Kantor Staf Presiden</option>
                            </select>
                        </div>

                        <div class="form-group">
                            <label class="form-label required" for="status_kepegawaian">Status Kepegawaian</label>
                            <select id="status_kepegawaian" name="status_kepegawaian" class="form-input" required>
                                <option value="">Pilih Status</option>
                                <option value="Aktif">Aktif</option>
                                <option value="Nonaktif">Nonaktif</option>
                            </select>
                        </div>

                    </div>
                </div>

                <!-- Step 3: Data Jabatan -->
                <div class="form-step" id="step3">
                    <h2 class="step-title">Data Jabatan</h2>
                    <p class="step-subtitle">Informasi jabatan satuan dan setneg beserta masa jabatan</p>

                    <div class="form-grid">
                        <div class="form-group">
                            <label class="form-label" for="jabatan_satuan">Jabatan Di Satuan (KEP PANG/ KAPOLRI)</label>
                            <input type="text" id="jabatan_satuan" name="jabatan_satuan" class="form-input">
                        </div>
                        <div class="form-group">
                            <label class="form-label" for="tmt_kep_tni">TMT KEP PANG TNI/ SPRIN POLRI</label>
                            <input type="date" id="tmt_kep_tni" name="tmt_kep_tni" class="form-input tmt-field" data-modified="false" onchange="validateDate(this)">
                        </div>
                        <div class="form-group full-width">
                            <label class="form-label" for="nomor_kep_tni">Nomor KEP PANG TNI/ SPRIN POLRI</label>
                            <input type="text" id="nomor_kep_tni" name="nomor_kep_tni" class="form-input">
                        </div>
                        <div class="form-group">
                            <label class="form-label" for="lama_jabat_tni">Lama Menjabat (Satuan)</label>
                            <input type="text" id="lama_jabat_tni" name="lama_jabat_tni" class="form-input auto-calculated" readonly placeholder="Akan terhitung otomatis">
                        </div>
                        <div class="form-group full-width">
                            <label class="form-label" for="jabatan_setneg">Jabatan Di Kemensetneg (KEP MEN/KEP PRES)</label>
                            <textarea id="jabatan_setneg" name="jabatan_setneg" class="form-input" rows="3" placeholder="Masukkan jabatan lengkap di Kemensetneg Sesuai Kep.." style="resize: vertical; line-height: 1.5;"></textarea>
                        </div>
                        <div class="form-group">
                            <label class="form-label" for="tmt_kep_men">TMT KEP MEN</label>
                            <input type="date" id="tmt_kep_men" name="tmt_kep_men" class="form-input tmt-field" data-modified="false" onchange="validateDate(this)">
                        </div>
                        <div class="form-group full-width">
                            <label class="form-label" for="nomor_kep_men">Nomor KEP MEN</label>
                            <input type="text" id="nomor_kep_men" name="nomor_kep_men" class="form-input">
                        </div>
                        <div class="form-group">
                            <label class="form-label" for="lama_jabat_setneg">Lama Menjabat (Setneg)</label>
                            <input type="text" id="lama_jabat_setneg" name="lama_jabat_setneg" class="form-input auto-calculated" readonly placeholder="Akan terhitung otomatis">
                        </div>
                        <div class="form-group">
                            <label class="form-label required" for="riil_tempat_dinas">Riil Tempat Dinas (Biro/Deputi)</label>
                            <input type="text" id="riil_tempat_dinas" name="riil_tempat_dinas" class="form-input" required>
                        </div>
                    </div>
                </div>

                <!-- Step 4: Data Pribadi -->
                <div class="form-step" id="step4">
                    <h2 class="step-title">Data Pribadi</h2>
                    <p class="step-subtitle">Informasi pendidikan, status kawin, dan ukuran seragam</p>

                    <div class="form-grid">
                        <div class="form-group">
                            <label class="form-label" for="pendidikan_umum">Pendidikan Umum</label>
                            <select id="pendidikan_umum" name="pendidikan_umum" class="form-input">
                                <option value="">Pilih Pendidikan</option>
                                <option value="SD">SD</option>
                                <option value="SMP">SMP</option>
                                <option value="SMA/SMK">SMA/SMK</option>
                                <option value="D1">D1</option>
                                <option value="D2">D2</option>
                                <option value="D3">D3</option>
                                <option value="S1">S1</option>
                                <option value="S2">S2</option>
                                <option value="S3">S3</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label class="form-label" for="jurusan">Jurusan</label>
                            <input type="text" id="jurusan" name="jurusan" class="form-input">
                        </div>
                        <div class="form-group">
                            <label class="form-label" for="status_kawin">Status Kawin</label>
                            <select id="status_kawin" name="status_kawin" class="form-input">
                                <option value="">Pilih Status Kawin</option>
                                <option value="K-0">Kawin 0 anak</option>
                                <option value="K-1">Kawin 1 anak</option>
                                <option value="K-2">Kawin 2 anak</option>
                                <option value="K-3">Kawin 3 anak</option>
                                <option value="TK">Tidak Kawin</option>
                                <option value="JANDA/DUDA-0">Janda/Duda 0 anak</option>
                                <option value="JANDA/DUDA-1">Janda/Duda 1 anak</option>
                                <option value="JANDA/DUDA-2">Janda/Duda 2 anak</option>
                                <option value="JANDA/DUDA-3">Janda/Duda 3 anak</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label class="form-label" for="agama">Agama</label>
                            <select id="agama" name="agama" class="form-input">
                                <option value="">Pilih Agama</option>
                                <option value="Islam">Islam</option>
                                <option value="Kristen">Kristen</option>
                                <option value="Katolik">Katolik</option>
                                <option value="Hindu">Hindu</option>
                                <option value="Buddha">Buddha</option>
                                <option value="Konghucu">Konghucu</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label class="form-label" for="alamat">Alamat</label>
                            <textarea id="alamat" name="alamat" class="form-input" rows="3" placeholder="Masukkan alamat lengkap..." style="resize: vertical; line-height: 1.5;"></textarea>
                        </div>
                        <div class="form-group">
                            <label class="form-label" for="no_telp">Nomor Telepon</label>
                            <input type="text" id="no_telp" name="no_telp" class="form-input" placeholder="Contoh: 08123456789">
                        </div>
                        <div class="form-group">
                            <label class="form-label" for="email">Email</label>
                            <input type="email" id="email" name="email" class="form-input" placeholder="Contoh: nama@email.com">
                        </div>

                        <div class="form-group full-width">
                            <h3 style="color: #2c3e50; margin: 20px 0 15px 0; font-size: 1.2rem;">Ukuran Seragam</h3>
                        </div>

                        <div class="form-group">
                            <label class="form-label" for="uk_topi">Ukuran Topi</label>
                            <input type="text" id="uk_topi" name="uk_topi" class="form-input" placeholder="contoh: 57">
                        </div>
                        <div class="form-group">
                            <label class="form-label" for="uk_kemeja_pdh">Ukuran Kemeja PDH</label>
                            <input type="text" id="uk_kemeja_pdh" name="uk_kemeja_pdh" class="form-input" placeholder="contoh: M">
                        </div>
                        <div class="form-group">
                            <label class="form-label" for="uk_celana_pdh">Ukuran Celana PDH</label>
                            <input type="text" id="uk_celana_pdh" name="uk_celana_pdh" class="form-input" placeholder="contoh: 32">
                        </div>
                        <div class="form-group">
                            <label class="form-label" for="uk_kaos_olahraga">Ukuran Kaos Olahraga</label>
                            <input type="text" id="uk_kaos_olahraga" name="uk_kaos_olahraga" class="form-input" placeholder="contoh: L">
                        </div>
                        <div class="form-group">
                            <label class="form-label" for="uk_pdl">Ukuran PDL</label>
                            <input type="text" id="uk_pdl" name="uk_pdl" class="form-input" placeholder="contoh: M">
                        </div>
                        <div class="form-group">
                            <label class="form-label" for="uk_kaos_pdl">Ukuran Kaos PDL</label>
                            <input type="text" id="uk_kaos_pdl" name="uk_kaos_pdl" class="form-input" placeholder="contoh: L">
                        </div>
                        <div class="form-group">
                            <label class="form-label" for="uk_sepatu">Ukuran Sepatu</label>
                            <input type="text" id="uk_sepatu" name="uk_sepatu" class="form-input" placeholder="contoh: 42">
                        </div>
                    </div>
                </div>

                <!-- Navigation Buttons -->
                <div class="form-navigation">
                    <button type="button" class="nav-btn prev-btn" id="prevBtn" onclick="previousStep()" disabled>
                        <i class="fas fa-arrow-left"></i>
                        Sebelumnya
                    </button>
                    <button type="button" class="nav-btn next-btn" id="nextBtn" onclick="nextStep()">
                        Selanjutnya
                        <i class="fas fa-arrow-right"></i>
                    </button>
                    <button type="submit" class="nav-btn submit-btn" id="submitBtn" style="display: none;">
                        <i class="fas fa-save"></i>
                        Simpan Data
                    </button>
                </div>
            </form>
        </div>

        <!-- Riwayat Perubahan Section -->
        <div class="form-container" id="history" style="margin-top: 30px;">
            <h2 class="step-title">Riwayat Perubahan Data</h2>
            <p class="step-subtitle">Pantau status approval perubahan data Anda</p>
            
            <!-- Pending Changes Section -->
            <div id="pendingChangesSection" style="display: none;">
                <div class="pending-changes-card">
                    <div class="pending-changes-title">
                        <i class="fas fa-clock"></i>
                        Perubahan Menunggu Approval
                        <span id="realTimeIndicator" style="margin-left: 10px; font-size: 0.7rem; color: #28a745; opacity: 0.8;">
                            <i class="fas fa-circle" style="font-size: 0.5rem; animation: pulse 2s infinite;"></i>
                            Real-time
                        </span>
                    </div>
                    <div class="pending-changes-description">
                        Anda memiliki perubahan data yang menunggu approval admin:
                    </div>
                    <div id="pendingChangesList">
                        <!-- Pending changes will be populated here -->
                    </div>
                </div>
            </div>

            <!-- History Section -->
            <div class="history-section">
                <div class="history-section-title">Riwayat Perubahan Sebelumnya</div>
                <div id="historyContainer">
                    <!-- Status counts -->
                    <div class="history-status-counts">
                        <div class="status-count status-pending">
                            <div class="count-number" id="pendingCount">0</div>
                            <div class="count-label">Menunggu</div>
                        </div>
                        <div class="status-count status-approved">
                            <div class="count-number" id="approvedCount">0</div>
                            <div class="count-label">Disetujui</div>
                        </div>
                        <div class="status-count status-rejected">
                            <div class="count-number" id="rejectedCount">0</div>
                            <div class="count-label">Ditolak</div>
                        </div>
                    </div>
                    
                    <!-- History list -->
                    <div id="historyList">
                        <!-- History items will be populated here -->
                    </div>
                    
                    <!-- No history message -->
                    <div id="noHistoryMessage" style="display: none; text-align: center; padding: 30px; color: #6c757d;">
                        <i class="fas fa-history" style="font-size: 2rem; opacity: 0.5; margin-bottom: 15px;"></i>
                        <p>Belum ada riwayat perubahan data.</p>
                    </div>
                    
                    <div id="loadingHistory" style="text-align: center; padding: 40px; color: #7f8c8d;">
                        <div class="loading"></div>
                        <p>Memuat riwayat perubahan...</p>
                    </div>
                </div>
            </div>
        </div>
    </main>

    <script>
        // Global variables
        let currentStep = 1;
        let totalSteps = 4;
        let profileData = {};
        let hasExistingData = false;

        // Initialize when page loads
        document.addEventListener('DOMContentLoaded', function() {
            console.log('DOM Content Loaded - Initializing profile page');
            console.log('Current URL:', window.location.href);
            
            // Load profile data first
            loadProfileData();
            loadUpdateHistory();
            setupEventListeners();
            
            // Load real-time pending changes
            setTimeout(() => {
                loadRealTimePendingChanges();
            }, 1000); // Delay to show after profile data loads
            
            // Auto-refresh for pending changes only (no profile data refresh to prevent overwriting user edits)
            setInterval(() => {
                loadRealTimePendingChanges();
                // Profile data refresh removed to prevent overwriting user edits
            }, 30000);
        });

        // Setup event listeners
        // Validate date fields - make sure no invalid dates are submitted
        function validateDate(input) {
            // If input is empty, that's fine (not required)
            if (!input.value) return true;
            
            const dateValue = new Date(input.value);
            // Check if date is valid
            if (isNaN(dateValue.getTime())) {
                alert('Tanggal yang dimasukkan tidak valid. Silahkan pilih tanggal yang benar.');
                input.value = '';
                return false;
            }
            
            // Check if date is reasonable (not in the future, not before 1900)
            const today = new Date();
            if (dateValue > today) {
                alert('Tanggal tidak boleh di masa depan.');
                input.value = '';
                return false;
            }
            
            // Mark TMT field as modified when user changes the value
            if (input.classList.contains('tmt-field')) {
                input.dataset.modified = 'true';
            }
            
            if (dateValue.getFullYear() < 1900) {
                alert('Tanggal tidak valid. Silahkan pilih tahun setelah 1900.');
                input.value = '';
                return false;
            }
            
            return true;
        }
            
        function setupEventListeners() {
            // Photo upload
            document.getElementById('photoInput').addEventListener('change', handlePhotoUpload);
            
            // Auto-calculate fields
            document.getElementById('tanggal_lahir').addEventListener('change', function() {
                if(validateDate(this)) calculateAge();
            });
            document.getElementById('tmt_masuk_tni').addEventListener('change', function() {
                this.dataset.modified = 'true'; // Mark as modified when user changes it
                if(validateDate(this)) calculateMasaKerja();
            });
            document.getElementById('tmt_kep_tni').addEventListener('change', function() {
                this.dataset.modified = 'true'; // Mark as modified when user changes it
                if(validateDate(this)) calculateLamaJabatTNI();
            });
            document.getElementById('tmt_kep_men').addEventListener('change', function() {
                this.dataset.modified = 'true'; // Mark as modified when user changes it
                if(validateDate(this)) calculateLamaJabatSetneg();
            });
            
            // Form submission
            document.getElementById('profileForm').addEventListener('submit', handleSubmit);
        }

        // Track last known profile state for change detection
        let lastProfileData = null;

        // Load existing profile data
        async function loadProfileData() {
            try {
                console.log('Loading profile data...');
                const response = await fetch('../../api/user/get-user-profile.php');
                const data = await response.json();
                
                console.log('Profile API response:', data);
                
                // Check correct response structure
                if (data.success && data.data && data.data.profile) {
                    const profile = data.data.profile;
                    console.log('Profile data found, populating form with approved data...');
                    
                    // Check if this is a new approval (data changed from last check)
                    if (lastProfileData && lastProfileData.updated_at !== profile.updated_at) {
                        showApprovalNotification('Data Anda telah disetujui dan form telah diperbarui!');
                    }
                    
                    lastProfileData = profile;
                    hasExistingData = true;
                    populateForm(profile);
                    
                    // Show pending changes if any
                    if (data.data.pending_changes && data.data.pending_changes.length > 0) {
                        showPendingChanges(data.data.pending_changes);
                    }
                    
                    // Load existing photo
                    if (profile.foto) {
                        displayPhoto('../../assets/uploads/' + profile.foto);
                    }
                } else {
                    console.log('No approved profile data found:', data.message);
                    // Show empty form for new data entry
                    hasExistingData = false;
                    // Don't populate any fields - let user fill them from scratch
                }
            } catch (error) {
                console.error('Error loading profile data:', error);
                // Show empty form for new data entry
                hasExistingData = false;
            }
        }

        // Function to load update history
        async function loadUpdateHistory() {
            try {
                // Hide historyList and show loading
                const historyList = document.getElementById('historyList');
                const loadingHistory = document.getElementById('loadingHistory');
                const noHistoryMessage = document.getElementById('noHistoryMessage');
                
                if (historyList) historyList.style.display = 'none';
                if (noHistoryMessage) noHistoryMessage.style.display = 'none';
                if (loadingHistory) loadingHistory.style.display = 'block';
                
                const response = await fetch('../../api/user/get-update-history.php');
                const data = await response.json();
                
                // Hide loading indicator
                if (loadingHistory) loadingHistory.style.display = 'none';
                
                // Check if elements exist
                if (!historyList || !noHistoryMessage) {
                    console.log('History elements not found, skipping history load');
                    return;
                }
                
                // Check for rejected data and show notification
                if (data.success && data.data && data.data.rejected_data && data.data.rejected_data.length > 0) {
                    // Show rejection notification
                    showRejectionNotification(data.data.rejected_data);
                }
                
                // Update status counts
                updateStatusCounts(data.data.status_counts);
                
                if (data.success && data.data && data.data.history && data.data.history.length > 0) {
                    // Clear container
                    historyList.innerHTML = '';
                    
                    // Show history list
                    data.data.history.forEach(item => {
                        const historyItem = document.createElement('div');
                        historyItem.className = 'history-item';
                        
                        // Add status-specific classes for styling
                        if (item.status === 'approved') {
                            historyItem.classList.add('history-approved');
                        } else if (item.status === 'rejected') {
                            historyItem.classList.add('history-rejected');
                        } else if (item.status === 'pending') {
                            historyItem.classList.add('history-pending');
                        }
                        
                        const updateDate = new Date(item.created_at).toLocaleDateString('id-ID', {
                            day: '2-digit',
                            month: 'long', 
                            year: 'numeric',
                            hour: '2-digit',
                            minute: '2-digit'
                        });
                        
                        let statusBadge = '';
                        if (item.status === 'approved') {
                            statusBadge = '<span class="badge badge-success">Disetujui</span>';
                        } else if (item.status === 'rejected') {
                            statusBadge = '<span class="badge badge-danger">Ditolak</span>';
                        } else if (item.status === 'pending') {
                            statusBadge = '<span class="badge badge-warning">Menunggu</span>';
                        }
                        
                        let commentHtml = '';
                        if (item.status === 'rejected' && item.admin_comment) {
                            commentHtml = `
                                <div class="history-comment">
                                    <strong>Alasan Ditolak:</strong> ${item.admin_comment}
                                </div>
                            `;
                        }
                        
                        historyItem.innerHTML = `
                            <div class="history-header">
                                <div class="history-date">${updateDate}</div>
                                ${statusBadge}
                            </div>
                            <div class="history-field">
                                <strong>${item.field_label}:</strong> 
                                <span class="old-value">${item.old_value || 'kosong'}</span> → 
                                <span class="new-value">${item.new_value || 'kosong'}</span>
                            </div>
                            ${commentHtml}
                        `;
                        
                        historyList.appendChild(historyItem);
                    });
                    
                    // Hide no data message and show history list
                    noHistoryMessage.style.display = 'none';
                    historyList.style.display = 'block';
                } else {
                    // Show no data message and hide history list
                    historyList.style.display = 'none';
                    noHistoryMessage.style.display = 'block';
                }
            } catch (error) {
                console.error('Error loading history:', error);
                const historyList = document.getElementById('historyList');
                const loadingHistory = document.getElementById('loadingHistory');
                const noHistoryMessage = document.getElementById('noHistoryMessage');
                
                if (loadingHistory) loadingHistory.style.display = 'none';
                if (historyList) historyList.style.display = 'none';
                if (noHistoryMessage) {
                    noHistoryMessage.innerHTML = '<div class="text-center mt-4 mb-4">' +
                        '<i class="fas fa-exclamation-triangle text-warning mb-3" style="font-size: 2rem;"></i>' +
                        '<p>Terjadi kesalahan saat memuat riwayat update.</p></div>';
                    noHistoryMessage.style.display = 'block';
                }
            }
        }
        
        // Function to update status counts
        function updateStatusCounts(counts) {
            if (!counts) return;
            
            const pendingCount = document.getElementById('pendingCount');
            const approvedCount = document.getElementById('approvedCount');
            const rejectedCount = document.getElementById('rejectedCount');
            
            if (pendingCount) pendingCount.textContent = counts.pending || 0;
            if (approvedCount) approvedCount.textContent = counts.approved || 0;
            if (rejectedCount) rejectedCount.textContent = counts.rejected || 0;
        }
        
        // Fungsi untuk menampilkan notifikasi data yang ditolak
        // Catatan: API sekarang hanya mengembalikan data penolakan yang belum diperbaiki
        // (belum memiliki perubahan yang disetujui setelahnya)
        function showRejectionNotification(rejectedData) {
            console.log('Showing rejection notification for', rejectedData.length, 'items');
            
            // Create notification element if it doesn't exist
            let notification = document.getElementById('rejectionNotification');
            if (!notification) {
                notification = document.createElement('div');
                notification.id = 'rejectionNotification';
                notification.style.cssText = `
                    position: fixed;
                    bottom: 20px;
                    right: 20px;
                    background: linear-gradient(135deg, #dc3545, #e83e8c);
                    color: white;
                    padding: 15px 20px;
                    border-radius: 8px;
                    box-shadow: 0 4px 20px rgba(220, 53, 69, 0.3);
                    z-index: 9999;
                    font-weight: 600;
                    min-width: 300px;
                    max-width: 450px;
                    transform: translateX(500px);
                    transition: transform 0.3s ease-in-out;
                `;
                document.body.appendChild(notification);
            }
            
            // Ambil data penolakan terbaru
            const latestRejection = rejectedData[0];
            
            notification.innerHTML = `
                <div style="display: flex; flex-direction: column; gap: 10px;">
                    <div style="display: flex; justify-content: space-between; align-items: center;">
                        <div style="display: flex; align-items: center; gap: 10px;">
                            <i class="fas fa-times-circle" style="font-size: 1.2rem;"></i>
                            <span>Perubahan Data Ditolak</span>
                        </div>
                        <button id="closeRejectionNotif" style="background: transparent; border: none; color: white; cursor: pointer;">
                            <i class="fas fa-times"></i>
                        </button>
                    </div>
                    <div>
                        <p style="margin: 0 0 5px 0; font-size: 0.9rem;">Field: <strong>${latestRejection.field_label}</strong></p>
                        <p style="margin: 0 0 5px 0; font-size: 0.9rem;">Nilai baru: <strong>${latestRejection.new_value || 'kosong'}</strong></p>
                        <p style="margin: 0 0 5px 0; font-size: 0.9rem;">Alasan ditolak:</p>
                        <p style="margin: 0; padding: 5px 10px; background: rgba(0,0,0,0.1); border-radius: 4px; font-size: 0.9rem;">
                            ${latestRejection.admin_comment}
                        </p>
                        ${rejectedData.length > 1 ? 
                            `<p style="margin: 10px 0 0 0; font-size: 0.8rem; opacity: 0.8;">
                                + ${rejectedData.length - 1} perubahan lainnya ditolak
                            </p>` : ''
                        }
                    </div>
                    <div style="text-align: right; margin-top: 5px;">
                        <button id="viewAllRejections" style="background: rgba(255,255,255,0.2); border: none; color: white; padding: 5px 10px; border-radius: 4px; cursor: pointer; font-size: 0.85rem;">
                            Lihat Detail
                        </button>
                    </div>
                </div>
            `;
            
            // Show notification
            setTimeout(() => {
                notification.style.transform = 'translateX(0)';
            }, 100);
            
            // Tambahkan event listener untuk tombol tutup dan tombol lihat semua
            setTimeout(() => {
                document.getElementById('closeRejectionNotif').addEventListener('click', function() {
                    notification.style.transform = 'translateX(500px)';
                    setTimeout(() => {
                        if (notification.parentNode) {
                            notification.parentNode.removeChild(notification);
                        }
                    }, 300);
                });
                
                document.getElementById('viewAllRejections').addEventListener('click', function() {
                    showRejectionDetailsModal(rejectedData);
                    // Hide notification
                    notification.style.transform = 'translateX(500px)';
                    setTimeout(() => {
                        if (notification.parentNode) {
                            notification.parentNode.removeChild(notification);
                        }
                    }, 300);
                });
            }, 100);
            
            // Auto-hide after 15 seconds
            setTimeout(() => {
                if (notification.parentNode) {
                    notification.style.transform = 'translateX(500px)';
                    setTimeout(() => {
                        if (notification.parentNode) {
                            notification.parentNode.removeChild(notification);
                        }
                    }, 300);
                }
            }, 15000);
        }
        
        // Fungsi untuk menampilkan modal dengan detail penolakan
        function showRejectionDetailsModal(rejectedData) {
            // Create modal element
            const modalHtml = `
                <div class="modal" id="rejectionDetailsModal" tabindex="-1" role="dialog">
                    <div class="modal-dialog modal-lg" role="document">
                        <div class="modal-content">
                            <div class="modal-header">
                                <h5 class="modal-title">Detail Perubahan yang Ditolak</h5>
                                <button type="button" class="close" data-dismiss="modal" aria-label="Close" onclick="closeRejectionModal()">
                                    <span aria-hidden="true">&times;</span>
                                </button>
                            </div>
                            <div class="modal-body">
                                <div class="rejection-list">
                                    ${rejectedData.map(item => `
                                        <div class="rejection-item">
                                            <div class="rejection-header">
                                                <strong>${item.field_label}</strong>
                                                <span class="rejection-date">${formatDate(item.processed_at)}</span>
                                            </div>
                                            <div class="rejection-content">
                                                <div class="rejection-values">
                                                    <div>Nilai Lama: <span class="old-value">${item.old_value || 'kosong'}</span></div>
                                                    <div>Nilai Ditolak: <span class="rejected-value">${item.new_value || 'kosong'}</span></div>
                                                </div>
                                                <div class="rejection-reason">
                                                    <strong>Alasan Ditolak:</strong>
                                                    <div class="reason-text">${item.admin_comment}</div>
                                                </div>
                                                <div class="rejection-admin">
                                                    <small>Ditolak oleh: ${item.admin_name} - ${item.time_ago}</small>
                                                </div>
                                            </div>
                                        </div>
                                    `).join('')}
                                </div>
                            </div>
                            <div class="modal-footer">
                                <button type="button" class="btn btn-secondary" onclick="closeRejectionModal()">Tutup</button>
                            </div>
                        </div>
                    </div>
                </div>
                
                <style>
                    .modal {
                        position: fixed;
                        top: 0;
                        left: 0;
                        z-index: 1050;
                        width: 100%;
                        height: 100%;
                        background-color: rgba(0,0,0,0.5);
                        display: flex;
                        align-items: center;
                        justify-content: center;
                    }
                    
                    .modal-dialog {
                        max-width: 800px;
                        width: 90%;
                        margin: 30px auto;
                    }
                    
                    .modal-content {
                        position: relative;
                        background-color: #fff;
                        border-radius: 8px;
                        box-shadow: 0 4px 20px rgba(0,0,0,0.2);
                        display: flex;
                        flex-direction: column;
                    }
                    
                    .modal-header {
                        display: flex;
                        align-items: center;
                        justify-content: space-between;
                        padding: 15px 20px;
                        border-bottom: 1px solid #e9ecef;
                    }
                    
                    .modal-body {
                        padding: 20px;
                        max-height: calc(100vh - 200px);
                        overflow-y: auto;
                    }
                    
                    .modal-footer {
                        padding: 15px 20px;
                        border-top: 1px solid #e9ecef;
                        display: flex;
                        justify-content: flex-end;
                    }
                    
                    .rejection-list {
                        display: flex;
                        flex-direction: column;
                        gap: 15px;
                    }
                    
                    .rejection-item {
                        border: 1px solid #e9ecef;
                        border-radius: 6px;
                        overflow: hidden;
                    }
                    
                    .rejection-header {
                        background-color: #f8f9fa;
                        padding: 10px 15px;
                        display: flex;
                        justify-content: space-between;
                        align-items: center;
                        border-bottom: 1px solid #e9ecef;
                    }
                    
                    .rejection-date {
                        font-size: 0.85rem;
                        color: #6c757d;
                    }
                    
                    .rejection-content {
                        padding: 15px;
                    }
                    
                    .rejection-values {
                        display: flex;
                        gap: 20px;
                        margin-bottom: 10px;
                    }
                    
                    .old-value {
                        color: #6c757d;
                    }
                    
                    .rejected-value {
                        color: #dc3545;
                        font-weight: 500;
                    }
                    
                    .rejection-reason {
                        margin-top: 10px;
                        padding: 10px;
                        background-color: #f8d7da;
                        border-radius: 4px;
                    }
                    
                    .reason-text {
                        margin-top: 5px;
                        padding: 5px 10px;
                        background-color: rgba(255,255,255,0.6);
                        border-radius: 3px;
                    }
                    
                    .rejection-admin {
                        margin-top: 10px;
                        text-align: right;
                        color: #6c757d;
                    }
                    
                    .btn {
                        display: inline-block;
                        font-weight: 400;
                        text-align: center;
                        white-space: nowrap;
                        vertical-align: middle;
                        -webkit-user-select: none;
                        user-select: none;
                        border: 1px solid transparent;
                        padding: 0.375rem 0.75rem;
                        font-size: 1rem;
                        line-height: 1.5;
                        border-radius: 0.25rem;
                        transition: color 0.15s ease-in-out, background-color 0.15s ease-in-out, border-color 0.15s ease-in-out, box-shadow 0.15s ease-in-out;
                        cursor: pointer;
                    }
                    
                    .btn-secondary {
                        color: #fff;
                        background-color: #6c757d;
                        border-color: #6c757d;
                    }
                </style>
            `;
            
            // Remove existing modal if any
            const existingModal = document.getElementById('rejectionDetailsModal');
            if (existingModal) {
                existingModal.remove();
            }
            
            // Add modal to document
            document.body.insertAdjacentHTML('beforeend', modalHtml);
            
            // Add global function to close modal
            window.closeRejectionModal = function() {
                const modal = document.getElementById('rejectionDetailsModal');
                if (modal) {
                    modal.remove();
                }
            };
        }
        
        // Helper function to format date
        function formatDate(dateString) {
            const date = new Date(dateString);
            return date.toLocaleDateString('id-ID', {
                day: '2-digit',
                month: 'long', 
                year: 'numeric',
                hour: '2-digit',
                minute: '2-digit'
            });
        }

        // Populate form with existing data
        function populateForm(profile) {
            console.log('Populating form with profile data:', profile);
            
            // Handle status kawin mapping
            const statusKawinMapping = {
                'Menikah': 'K-1', // Default untuk menikah
                'Belum Menikah': 'TK',
                'Tidak Kawin': 'TK',
                'Cerai': 'JANDA/DUDA-0'
            };
            
            // Handle pendidikan mapping
            const pendidikanMapping = {
                'SMA': 'SMA/SMK',
                'SMK': 'SMA/SMK',
                'SD': 'SD',
                'SMP': 'SMP',
                'D1': 'D1',
                'D2': 'D2', 
                'D3': 'D3',
                'S1': 'S1',
                'S2': 'S2',
                'S3': 'S3'
            };
            
            Object.keys(profile).forEach(key => {
                const element = document.getElementById(key);
                if (element && profile[key] !== null && profile[key] !== '') {
                    // Handle date fields specifically
                    if (key.includes('tanggal') || key.includes('tmt')) {
                        if (profile[key] && profile[key] !== '0000-00-00' && profile[key] !== '00-00-00') {
                            // For HTML5 date inputs, use ISO format (YYYY-MM-DD)
                            const dateValue = new Date(profile[key]);
                            if (!isNaN(dateValue.getTime())) {
                                const year = dateValue.getFullYear();
                                const month = String(dateValue.getMonth() + 1).padStart(2, '0');
                                const day = String(dateValue.getDate()).padStart(2, '0');
                                element.value = `${year}-${month}-${day}`;
                                console.log(`Setting date ${key} = ${year}-${month}-${day} (from: ${profile[key]}`);
                                
                                // For TMT fields, reset the modification flag when populating the form
                                if (key.includes('tmt') && element.classList.contains('tmt-field')) {
                                    element.dataset.modified = 'false';
                                }
                            } else {
                                console.log(`Invalid date value for ${key}: ${profile[key]}`);
                                // Don't set value for invalid dates
                                element.value = '';
                            }
                        } else {
                            // Clear the field for empty dates or placeholder dates
                            element.value = '';
                        }
                    } else if (key === 'matra') {
                        // Special handling untuk matra
                        console.log(`Setting matra value: ${profile[key]}`);
                        // Pastikan format matra konsisten (tanpa underscore)
                        const matraValue = profile[key].replace('_', ' ');
                        element.value = matraValue;
                        console.log(`Set matra to: ${element.value}`);
                        
                        if (element.tagName === 'SELECT') {
                            element.dispatchEvent(new Event('change'));
                        }
                    } else if (key === 'status_kawin') {
                        // Special handling for status kawin
                        const mappedValue = statusKawinMapping[profile[key]] || profile[key];
                        console.log(`Mapping status_kawin: ${profile[key]} -> ${mappedValue}`);
                        element.value = mappedValue;
                        
                        if (element.tagName === 'SELECT') {
                            element.dispatchEvent(new Event('change'));
                        }
                    } else if (key === 'pendidikan_umum') {
                        // Special handling for pendidikan
                        const mappedValue = pendidikanMapping[profile[key]] || profile[key];
                        console.log(`Mapping pendidikan_umum: ${profile[key]} -> ${mappedValue}`);
                        element.value = mappedValue;
                        
                        if (element.tagName === 'SELECT') {
                            element.dispatchEvent(new Event('change'));
                        }
                    } else {
                        console.log(`Setting ${key} = ${profile[key]}`);
                        element.value = profile[key];
                        
                        // Trigger change event for select elements to ensure proper selection
                        if (element.tagName === 'SELECT') {
                            element.dispatchEvent(new Event('change'));
                        }
                    }
                } else if (!element) {
                    console.log(`Element not found for key: ${key}`);
                } else {
                    console.log(`Empty value for ${key}: ${profile[key]}`);
                }
            });
            
            // Trigger auto calculations
            calculateAge();
            calculateMasaKerja();
            calculateLamaJabatTNI();
            calculateLamaJabatSetneg();
            
            console.log('Form population completed');
        }

        // Show pending changes with real-time data
        async function loadRealTimePendingChanges() {
            try {
                const response = await fetch('../../api/user/get-pending-changes.php');
                const data = await response.json();
                
                if (data.success && data.data.pending_changes && data.data.pending_changes.length > 0) {
                    console.log('Real-time pending changes loaded:', data.data.pending_changes);
                    showPendingChanges(data.data.pending_changes);
                } else {
                    console.log('No pending changes found for this user');
                    // Hide pending changes section if no real data
                    const pendingSection = document.getElementById('pendingChangesSection');
                    if (pendingSection) {
                        pendingSection.style.display = 'none';
                    }
                }
            } catch (error) {
                console.error('Error loading real-time pending changes:', error);
                // Hide pending changes section on error
                const pendingSection = document.getElementById('pendingChangesSection');
                if (pendingSection) {
                    pendingSection.style.display = 'none';
                }
            }
        }

        // Show pending changes
        function showPendingChanges(pendingChanges) {
            const pendingSection = document.getElementById('pendingChangesSection');
            const list = document.getElementById('pendingChangesList');
            
            if (!pendingChanges || pendingChanges.length === 0) {
                pendingSection.style.display = 'none';
                return;
            }
            
            // Create change items HTML
            list.innerHTML = pendingChanges.map(change => {
                const oldValue = change.old_value || '';
                const newValue = change.new_value || '';
                const timeAgo = change.time_ago || 'Baru saja';
                
                return `
                    <div class="change-item">
                        <div class="change-field">${getFieldLabel(change.field_name)}:</div>
                        <div class="change-values">
                            <span class="old-value">"${oldValue}"</span>
                            <span class="change-arrow">→</span>
                            <span class="new-value">"${newValue}"</span>
                        </div>
                        <div class="change-time" style="font-size: 0.7rem; color: #6c757d; margin-left: auto;">
                            ${timeAgo}
                        </div>
                    </div>
                `;
            }).join('');
            
            pendingSection.style.display = 'block';
        }

        // Get field label for display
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

        // Handle photo upload
        async function handlePhotoUpload(event) {
            const file = event.target.files[0];
            if (!file) return;

            // Validate file
            if (!['image/jpeg', 'image/jpg', 'image/png'].includes(file.type)) {
                alert('Format file tidak valid. Gunakan JPG, JPEG, atau PNG.');
                return;
            }

            if (file.size > 2 * 1024 * 1024) {
                alert('Ukuran file terlalu besar. Maksimal 2MB.');
                return;
            }

            // Show preview immediately
            displayPhoto(URL.createObjectURL(file));

            // Upload to server
            const formData = new FormData();
            formData.append('photo', file);

            try {
                const response = await fetch('../../api/user/upload-photo.php', {
                    method: 'POST',
                    body: formData
                });

                const result = await response.json();
                if (!result.success) {
                    alert('Gagal upload foto: ' + result.message);
                }
            } catch (error) {
                console.error('Error uploading photo:', error);
                alert('Terjadi kesalahan saat upload foto.');
            }
        }

        // Display photo preview
        function displayPhoto(src) {
            const preview = document.getElementById('photoPreview');
            const placeholder = document.getElementById('photoPlaceholder');
            
            const img = document.createElement('img');
            img.src = src;
            img.onload = function() {
                placeholder.style.display = 'none';
                preview.innerHTML = '';
                preview.appendChild(img);
            };
        }

        // Auto-calculate age
        function calculateAge() {
            const birthDate = document.getElementById('tanggal_lahir').value;
            if (!birthDate) {
                document.getElementById('umur').value = '';
                return;
            }

            const today = new Date();
            const birth = new Date(birthDate);
            let age = today.getFullYear() - birth.getFullYear();
            const monthDiff = today.getMonth() - birth.getMonth();
            
            if (monthDiff < 0 || (monthDiff === 0 && today.getDate() < birth.getDate())) {
                age--;
            }
            
            document.getElementById('umur').value = age + ' tahun';
        }

        // Auto-calculate masa kerja
        function calculateMasaKerja() {
            const startDate = document.getElementById('tmt_masuk_tni').value;
            if (!startDate) {
                document.getElementById('masa_kerja').value = '';
                return;
            }
            
            document.getElementById('masa_kerja').value = calculateDuration(startDate);
        }

        // Auto-calculate lama jabat TNI
        function calculateLamaJabatTNI() {
            const startDate = document.getElementById('tmt_kep_tni').value;
            if (!startDate) {
                document.getElementById('lama_jabat_tni').value = '';
                return;
            }
            
            document.getElementById('lama_jabat_tni').value = calculateDuration(startDate);
        }

        // Auto-calculate lama jabat Setneg
        function calculateLamaJabatSetneg() {
            const startDate = document.getElementById('tmt_kep_men').value;
            if (!startDate) {
                document.getElementById('lama_jabat_setneg').value = '';
                return;
            }
            
            document.getElementById('lama_jabat_setneg').value = calculateDuration(startDate);
        }

        // Calculate duration in years, months, days format
        function calculateDuration(startDateString) {
            const start = new Date(startDateString);
            const now = new Date();
            
            let years = now.getFullYear() - start.getFullYear();
            let months = now.getMonth() - start.getMonth();
            let days = now.getDate() - start.getDate();
            
            if (days < 0) {
                months--;
                days += new Date(now.getFullYear(), now.getMonth(), 0).getDate();
            }
            
            if (months < 0) {
                years--;
                months += 12;
            }
            
            const parts = [];
            if (years > 0) parts.push(years + ' tahun');
            if (months > 0) parts.push(months + ' bulan');
            if (days > 0) parts.push(days + ' hari');
            
            return parts.length > 0 ? parts.join(' ') : '0 hari';
        }

        // Navigation functions
        function nextStep() {
            if (validateCurrentStep()) {
                if (currentStep < totalSteps) {
                    currentStep++;
                    showStep(currentStep);
                    updateProgress();
                    updateNavigation();
                }
            }
        }

        function previousStep() {
            if (currentStep > 1) {
                currentStep--;
                showStep(currentStep);
                updateProgress();
                updateNavigation();
            }
        }

        // Show specific step
        function showStep(step) {
            // Hide all steps
            document.querySelectorAll('.form-step').forEach(s => s.classList.remove('active'));
            document.querySelectorAll('.step').forEach(s => s.classList.remove('active', 'completed'));
            
            // Show current step
            document.getElementById('step' + step).classList.add('active');
            
            // Update step indicators
            for (let i = 1; i <= totalSteps; i++) {
                const stepElement = document.querySelector(`.step[data-step="${i}"]`);
                if (i < step) {
                    stepElement.classList.add('completed');
                    stepElement.querySelector('.step-circle').innerHTML = '<i class="fas fa-check"></i>';
                } else if (i === step) {
                    stepElement.classList.add('active');
                    stepElement.querySelector('.step-circle').innerHTML = i;
                } else {
                    stepElement.querySelector('.step-circle').innerHTML = i;
                }
            }
        }

        // Update progress bar
        function updateProgress() {
            const progress = ((currentStep - 1) / (totalSteps - 1)) * 100;
            document.getElementById('progressFill').style.width = progress + '%';
        }

        // Update navigation buttons
        function updateNavigation() {
            const prevBtn = document.getElementById('prevBtn');
            const nextBtn = document.getElementById('nextBtn');
            const submitBtn = document.getElementById('submitBtn');
            
            prevBtn.disabled = currentStep === 1;
            
            if (currentStep === totalSteps) {
                nextBtn.style.display = 'none';
                submitBtn.style.display = 'flex';
            } else {
                nextBtn.style.display = 'flex';
                submitBtn.style.display = 'none';
            }
        }

        // Validate current step
        function validateCurrentStep() {
            const currentStepElement = document.getElementById('step' + currentStep);
            const requiredFields = currentStepElement.querySelectorAll('[required]');
            
            // Check required fields
            for (let field of requiredFields) {
                if (!field.value.trim()) {
                    field.focus();
                    alert('Mohon lengkapi field yang wajib diisi.');
                    return false;
                }
            }
            
            // Validate date fields in the current step if any
            const dateFields = currentStepElement.querySelectorAll('input[type="date"]');
            for (let field of dateFields) {
                // Skip empty non-required fields
                if (!field.value.trim() && !field.hasAttribute('required')) {
                    continue;
                }
                
                // If has value, validate it
                if (field.value && !validateDate(field)) {
                    return false;
                }
            }
            
            return true;
        }

        // Handle form submission
        async function handleSubmit(event) {
            event.preventDefault();
            
            if (!validateCurrentStep()) {
                return;
            }
            
            // Additional validation for date fields across all steps
            const allDateFields = document.querySelectorAll('input[type="date"]');
            for (let field of allDateFields) {
                if (field.value && !validateDate(field)) {
                    return;
                }
            }
            
            // Clear any date fields that have invalid values
            const tmtFields = ['tmt_masuk_tni', 'tmt_kep_tni', 'tmt_kep_men'];
            for (let fieldId of tmtFields) {
                const field = document.getElementById(fieldId);
                if (field && field.value) {
                    const dateValue = new Date(field.value);
                    if (isNaN(dateValue.getTime())) {
                        console.log(`Clearing invalid date in ${fieldId}`);
                        field.value = '';
                    }
                }
            }
            
            const submitBtn = document.getElementById('submitBtn');
            const originalText = submitBtn.innerHTML;
            
            // Show loading
            submitBtn.disabled = true;
            submitBtn.innerHTML = '<div class="loading"></div> Menyimpan...';
            
            try {
                // Collect form data
                const formData = new FormData(document.getElementById('profileForm'));
                const data = {};
                
                // Remove TMT fields that were not modified by the user
                const tmtFields = document.querySelectorAll('.tmt-field');
                tmtFields.forEach(field => {
                    console.log(`Checking field ${field.name}: modified=${field.dataset.modified}, value=${field.value}`);
                    if (field.dataset.modified !== 'true') {
                        console.log(`Removing unmodified TMT field from submission: ${field.name}`);
                        formData.delete(field.name);
                    } else {
                        console.log(`Keeping modified TMT field in submission: ${field.name}=${field.value}`);
                    }
                });
                
                // Debug nilai matra
                const matraField = document.getElementById('matra');
                if (matraField) {
                    console.log(`Sending matra value: ${matraField.value}`);
                }
                
                for (let [key, value] of formData.entries()) {
                    data[key] = value;
                    // Log semua data yang akan dikirim
                    console.log(`Form data: ${key}=${value}`);
                }
                
                // Send to API
                const response = await fetch('../../api/user/update-profile.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                    },
                    body: JSON.stringify(data)
                });
                
                const result = await response.json();
                
                if (result.success) {
                    // Show success popup notification
                    showSuccessPopup(result.message || 'Data telah berhasil disubmit untuk persetujuan admin');
                    
                    // Redirect to dashboard after delay
                    setTimeout(() => {
                        window.location.href = './dashboard.php';
                    }, 2500);
                } else {
                    alert('Error: ' + result.message);
                }
                
            } catch (error) {
                console.error('Error submitting form:', error);
                alert('Terjadi kesalahan saat menyimpan data.');
            } finally {
                // Restore button
                submitBtn.disabled = false;
                submitBtn.innerHTML = originalText;
            }
        }

        // Show success message
        function showSuccessMessage(message) {
            const successMessage = document.getElementById('successMessage');
            const successText = document.getElementById('successText');
            
            successText.textContent = message;
            successMessage.classList.add('show');
            
            // Hide after 5 seconds
            setTimeout(() => {
                successMessage.classList.remove('show');
            }, 5000);
        }

        // Show success popup notification with better UI
        function showSuccessPopup(message) {
            // Create overlay
            const overlay = document.createElement('div');
            overlay.id = 'successOverlay';
            overlay.style.cssText = `
                position: fixed;
                top: 0;
                left: 0;
                right: 0;
                bottom: 0;
                background: rgba(0, 0, 0, 0.5);
                display: flex;
                align-items: center;
                justify-content: center;
                z-index: 99999;
                animation: fadeIn 0.3s ease;
            `;
            
            // Create popup modal
            const popup = document.createElement('div');
            popup.style.cssText = `
                background: white;
                border-radius: 16px;
                padding: 40px;
                max-width: 450px;
                width: 90%;
                box-shadow: 0 10px 40px rgba(0, 0, 0, 0.2);
                text-align: center;
                animation: slideUp 0.4s ease;
                position: relative;
            `;
            
            // Add success icon
            const icon = document.createElement('div');
            icon.style.cssText = `
                width: 80px;
                height: 80px;
                background: linear-gradient(135deg, #28a745, #20c997);
                border-radius: 50%;
                margin: 0 auto 20px;
                display: flex;
                align-items: center;
                justify-content: center;
                animation: popIn 0.5s cubic-bezier(0.68, -0.55, 0.265, 1.55);
                box-shadow: 0 10px 25px rgba(40, 167, 69, 0.2);
            `;
            icon.innerHTML = '<i class="fas fa-check" style="font-size: 40px; color: white;"></i>';
            
            // Add message
            const msgElement = document.createElement('h2');
            msgElement.style.cssText = `
                color: #333;
                margin: 20px 0;
                font-size: 24px;
                font-weight: 600;
            `;
            msgElement.textContent = 'Berhasil!';
            
            // Add description
            const descElement = document.createElement('p');
            descElement.style.cssText = `
                color: #666;
                font-size: 16px;
                margin: 15px 0 30px;
                line-height: 1.6;
            `;
            descElement.textContent = message;
            
            // Add info message
            const infoElement = document.createElement('p');
            infoElement.style.cssText = `
                color: #999;
                font-size: 14px;
                margin: 20px 0 0;
            `;
            infoElement.innerHTML = '<i class="fas fa-info-circle" style="margin-right: 8px;"></i>Halaman akan kembali ke dashboard dalam beberapa detik...';
            
            // Add redirect button
            const button = document.createElement('button');
            button.style.cssText = `
                background: linear-gradient(135deg, #A90000, #800000);
                color: white;
                border: none;
                padding: 12px 30px;
                border-radius: 8px;
                font-size: 16px;
                font-weight: 600;
                cursor: pointer;
                margin-top: 20px;
                transition: all 0.3s ease;
                box-shadow: 0 4px 15px rgba(169, 0, 0, 0.3);
            `;
            button.textContent = 'Kembali ke Dashboard';
            button.onmouseover = function() {
                this.style.transform = 'translateY(-2px)';
                this.style.boxShadow = '0 6px 20px rgba(169, 0, 0, 0.4)';
            };
            button.onmouseout = function() {
                this.style.transform = 'translateY(0)';
                this.style.boxShadow = '0 4px 15px rgba(169, 0, 0, 0.3)';
            };
            button.onclick = function() {
                window.location.href = './dashboard.php';
            };
            
            // Assemble popup
            popup.appendChild(icon);
            popup.appendChild(msgElement);
            popup.appendChild(descElement);
            popup.appendChild(infoElement);
            popup.appendChild(button);
            
            // Assemble overlay
            overlay.appendChild(popup);
            document.body.appendChild(overlay);
            
            // Add CSS animations
            const style = document.createElement('style');
            style.textContent = `
                @keyframes fadeIn {
                    from { opacity: 0; }
                    to { opacity: 1; }
                }
                @keyframes slideUp {
                    from {
                        opacity: 0;
                        transform: translateY(30px);
                    }
                    to {
                        opacity: 1;
                        transform: translateY(0);
                    }
                }
                @keyframes popIn {
                    0% {
                        transform: scale(0);
                    }
                    50% {
                        transform: scale(1.1);
                    }
                    100% {
                        transform: scale(1);
                    }
                }
            `;
            document.head.appendChild(style);
        }

        // Show approval notification when data is approved
        function showApprovalNotification(message) {
            console.log('Showing approval notification:', message);
            
            // Create notification element if it doesn't exist
            let notification = document.getElementById('approvalNotification');
            if (!notification) {
                notification = document.createElement('div');
                notification.id = 'approvalNotification';
                notification.style.cssText = `
                    position: fixed;
                    top: 20px;
                    right: 20px;
                    background: linear-gradient(135deg, #28a745, #20c997);
                    color: white;
                    padding: 15px 20px;
                    border-radius: 8px;
                    box-shadow: 0 4px 20px rgba(40, 167, 69, 0.3);
                    z-index: 9999;
                    font-weight: 600;
                    min-width: 300px;
                    transform: translateX(400px);
                    transition: transform 0.3s ease-in-out;
                `;
                document.body.appendChild(notification);
            }
            
            notification.innerHTML = `
                <div style="display: flex; align-items: center; gap: 10px;">
                    <i class="fas fa-check-circle" style="font-size: 1.2rem;"></i>
                    <span>${message}</span>
                </div>
            `;
            
            // Show notification
            setTimeout(() => {
                notification.style.transform = 'translateX(0)';
            }, 100);
            
            // Hide after 7 seconds
            setTimeout(() => {
                notification.style.transform = 'translateX(400px)';
            }, 7000);
        }

        // Initialize progress on load
        updateProgress();
    </script>
</body>
</html>