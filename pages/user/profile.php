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
            color: #1e3c72;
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
            background: linear-gradient(135deg, #ffd700, #ffc107);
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
            background: linear-gradient(135deg, #ffd700, #ffc107);
            color: white;
            transform: scale(1.1);
        }

        .step.completed .step-circle {
            background: linear-gradient(135deg, #28a745, #20c997);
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
            background: linear-gradient(135deg, #ffd700, #ffc107);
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
            color: #ffd700;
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
            background: linear-gradient(135deg, #ffd700, #ffc107);
            color: white;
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
            box-shadow: 0 8px 20px rgba(255, 215, 0, 0.3);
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
            border-color: #ffd700;
            box-shadow: 0 0 0 3px rgba(255, 215, 0, 0.1);
        }

        .form-input:invalid {
            border-color: #dc3545;
        }

        .form-input[readonly] {
            background: #f8f9fa;
            color: #6c757d;
            cursor: not-allowed;
        }

        .auto-calculated {
            background: linear-gradient(135deg, rgba(255, 215, 0, 0.1), rgba(255, 193, 7, 0.1));
            border-color: rgba(255, 215, 0, 0.3);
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
            background: #6c757d;
            color: white;
        }

        .prev-btn:hover:not(:disabled) {
            background: #5a6268;
            transform: translateY(-2px);
        }

        .next-btn {
            background: linear-gradient(135deg, #ffd700, #ffc107);
            color: white;
        }

        .next-btn:hover:not(:disabled) {
            transform: translateY(-2px);
            box-shadow: 0 8px 20px rgba(255, 215, 0, 0.3);
        }

        .submit-btn {
            background: linear-gradient(135deg, #28a745, #20c997);
            color: white;
        }

        .submit-btn:hover:not(:disabled) {
            transform: translateY(-2px);
            box-shadow: 0 8px 20px rgba(40, 167, 69, 0.3);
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
            background: linear-gradient(135deg, #fff3cd 0%, #ffeeba 100%);
            border: 1px solid #ffc107;
            border-radius: 12px;
            padding: 20px;
            margin-bottom: 20px;
            box-shadow: 0 4px 12px rgba(255, 193, 7, 0.2);
        }

        .pending-changes-title {
            color: #856404;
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

        .history-header {
            display: flex;
            justify-content: space-between;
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
                    <img src="../../assets/images/logo-tni-polri.png" 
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
                            <input type="text" id="pangkat" name="pangkat" class="form-input" required>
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
                            <input type="date" id="tmt_masuk_tni" name="tmt_masuk_tni" class="form-input">
                        </div>
                        <div class="form-group">
                            <label class="form-label" for="masa_kerja">Masa Kerja</label>
                            <input type="text" id="masa_kerja" name="masa_kerja" class="form-input auto-calculated" readonly placeholder="Akan terhitung otomatis">
                        </div>
                        <div class="form-group">
                            <label class="form-label" for="satker">Satker</label>
                            <input type="text" id="satker" name="satker" class="form-input">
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
                            <label class="form-label" for="tmt_kep_tni">TMT KEP TNI/POLRI</label>
                            <input type="date" id="tmt_kep_tni" name="tmt_kep_tni" class="form-input">
                        </div>
                        <div class="form-group full-width">
                            <label class="form-label" for="nomor_kep_tni">Nomor KEP TNI/POLRI</label>
                            <input type="text" id="nomor_kep_tni" name="nomor_kep_tni" class="form-input">
                        </div>
                        <div class="form-group">
                            <label class="form-label" for="lama_jabat_tni">Lama Menjabat (Satuan)</label>
                            <input type="text" id="lama_jabat_tni" name="lama_jabat_tni" class="form-input auto-calculated" readonly placeholder="Akan terhitung otomatis">
                        </div>
                        <div class="form-group full-width">
                            <label class="form-label" for="jabatan_setneg">Jabatan Di Kemensetneg (KEP MEN/KEP PRES)</label>
                            <textarea id="jabatan_setneg" name="jabatan_setneg" class="form-input" rows="3" placeholder="Masukkan jabatan lengkap di Kemensetneg..." style="resize: vertical; line-height: 1.5;"></textarea>
                        </div>
                        <div class="form-group">
                            <label class="form-label" for="tmt_kep_men">TMT KEP MEN</label>
                            <input type="date" id="tmt_kep_men" name="tmt_kep_men" class="form-input">
                        </div>
                        <div class="form-group full-width">
                            <label class="form-label" for="nomor_kep_men">Nomor KEPMEN</label>
                            <input type="text" id="nomor_kep_men" name="nomor_kep_men" class="form-input">
                        </div>
                        <div class="form-group">
                            <label class="form-label" for="lama_jabat_setneg">Lama Menjabat (Setneg)</label>
                            <input type="text" id="lama_jabat_setneg" name="lama_jabat_setneg" class="form-input auto-calculated" readonly placeholder="Akan terhitung otomatis">
                        </div>
                        <div class="form-group">
                            <label class="form-label" for="riil_tempat_dinas">Riil Tempat Dinas (Biro)</label>
                            <input type="text" id="riil_tempat_dinas" name="riil_tempat_dinas" class="form-input">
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
                    <div style="text-align: center; padding: 40px; color: #7f8c8d;">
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
        function setupEventListeners() {
            // Photo upload
            document.getElementById('photoInput').addEventListener('change', handlePhotoUpload);
            
            // Auto-calculate fields
            document.getElementById('tanggal_lahir').addEventListener('change', calculateAge);
            document.getElementById('tmt_masuk_tni').addEventListener('change', calculateMasaKerja);
            document.getElementById('tmt_kep_tni').addEventListener('change', calculateLamaJabatTNI);
            document.getElementById('tmt_kep_men').addEventListener('change', calculateLamaJabatSetneg);
            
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
                const response = await fetch('../../api/user/get-update-history.php');
                const data = await response.json();
                
                const historyContainer = document.getElementById('historyList');
                const noHistoryMessage = document.getElementById('noHistoryMessage');
                
                // Check if elements exist
                if (!historyContainer || !noHistoryMessage) {
                    console.log('History elements not found, skipping history load');
                    return;
                }
                
                if (data.success && data.data && data.data.length > 0) {
                    // Clear container
                    historyContainer.innerHTML = '';
                    
                    // Show history list
                    data.data.forEach(item => {
                        const historyItem = document.createElement('div');
                        historyItem.className = 'history-item';
                        
                        const updateDate = new Date(item.tanggal_update).toLocaleDateString('id-ID', {
                            day: '2-digit',
                            month: 'long', 
                            year: 'numeric',
                            hour: '2-digit',
                            minute: '2-digit'
                        });
                        
                        historyItem.innerHTML = `
                            <div class="history-date">${updateDate}</div>
                            <div class="history-action">${item.tipe_update || 'Update Profile'}</div>
                            <div class="history-details">${item.deskripsi || 'Data profil telah diperbarui'}</div>
                        `;
                        
                        historyContainer.appendChild(historyItem);
                    });
                    
                    // Hide no data message
                    noHistoryMessage.style.display = 'none';
                    historyContainer.style.display = 'block';
                } else {
                    // Show no data message
                    historyContainer.style.display = 'none';
                    noHistoryMessage.style.display = 'block';
                }
            } catch (error) {
                console.error('Error loading history:', error);
                const historyContainer = document.getElementById('historyList');
                const noHistoryMessage = document.getElementById('noHistoryMessage');
                
                if (historyContainer) historyContainer.style.display = 'none';
                if (noHistoryMessage) {
                    noHistoryMessage.innerHTML = '<p>Terjadi kesalahan saat memuat riwayat update.</p>';
                    noHistoryMessage.style.display = 'block';
                }
            }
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
                        if (profile[key]) {
                            // For HTML5 date inputs, use ISO format (YYYY-MM-DD)
                            const dateValue = new Date(profile[key]);
                            if (!isNaN(dateValue.getTime())) {
                                const year = dateValue.getFullYear();
                                const month = String(dateValue.getMonth() + 1).padStart(2, '0');
                                const day = String(dateValue.getDate()).padStart(2, '0');
                                element.value = `${year}-${month}-${day}`;
                                console.log(`Setting date ${key} = ${year}-${month}-${day} (from: ${profile[key]})`);
                            } else {
                                console.log(`Invalid date value for ${key}: ${profile[key]}`);
                            }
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
            
            for (let field of requiredFields) {
                if (!field.value.trim()) {
                    field.focus();
                    alert('Mohon lengkapi field yang wajib diisi.');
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
            
            const submitBtn = document.getElementById('submitBtn');
            const originalText = submitBtn.innerHTML;
            
            // Show loading
            submitBtn.disabled = true;
            submitBtn.innerHTML = '<div class="loading"></div> Menyimpan...';
            
            try {
                // Collect form data
                const formData = new FormData(document.getElementById('profileForm'));
                const data = {};
                
                for (let [key, value] of formData.entries()) {
                    data[key] = value;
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
                    showSuccessMessage(result.message);
                    
                    // Reload page after delay to show updated data
                    setTimeout(() => {
                        window.location.reload();
                    }, 2000);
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