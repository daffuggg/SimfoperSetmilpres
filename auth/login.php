<?php
// auth/login.php
session_start();

// Include auth functions
require_once '../config/database.php';
require_once '../config/network-security.php';
require_once '../includes/auth.php';

// Redirect if already logged in
if (isLoggedIn()) {
    $role = $_SESSION['role'] ?? 'user';
    if ($role === 'admin') {
        header("Location: ../pages/admin/dashboard.php");
    } else {
        header("Location: ../pages/user/dashboard.php");
    }
    exit();
}

// Handle messages from URL parameters
$message = '';
$message_type = '';

if (isset($_GET['message'])) {
    switch ($_GET['message']) {
        case 'logout_success':
            $message = 'Anda telah berhasil logout.';
            $message_type = 'success';
            break;
        case 'session_expired':
            $message = 'Sesi Anda telah berakhir. Silakan login kembali.';
            $message_type = 'warning';
            break;
        case 'access_denied':
            $message = 'Akses ditolak. Silakan login terlebih dahulu.';
            $message_type = 'error';
            break;
        case 'invalid_credentials':
            $message = 'Username atau password salah.';
            $message_type = 'error';
            break;
    }
}

// Generate CSRF token
if (!isset($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover, maximum-scale=5.0, user-scalable=yes">
    <meta name="description" content="Login - Sistem Informasi Personil Setmilpres">
    <meta name="theme-color" content="#A90000">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
    <title>Login - Sistem Personel TNI-POLRI</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Inter', 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #212121 0%, #333333 50%, #800000 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
            position: relative;
        }

        /* Simplified background decorations - only 2 elements instead of 3 */
        .bg-decoration {
            position: absolute;
            border-radius: 50%;
            opacity: 0.08;
            animation: float 8s ease-in-out infinite;
        }

        .bg-decoration:nth-child(1) {
            width: 150px;
            height: 150px;
            background: linear-gradient(45deg, #ffd700, #ffed4e);
            top: 15%;
            left: 10%;
            animation-delay: 0s;
        }

        .bg-decoration:nth-child(2) {
            width: 120px;
            height: 120px;
            background: linear-gradient(45deg, #ffd700, #ffffff);
            bottom: 15%;
            right: 10%;
            animation-delay: 4s;
        }

        @keyframes float {
            0%, 100% { transform: translateY(0px); }
            50% { transform: translateY(-15px); }
        }

        .login-container {
            background: rgba(255, 255, 255, 0.95);
            -webkit-backdrop-filter: blur(10px);
            backdrop-filter: blur(10px);
            border-radius: 20px;
            box-shadow: 0 20px 40px rgba(0, 0, 0, 0.1);
            overflow: hidden;
            width: 100%;
            max-width: 900px;
            display: grid;
            grid-template-columns: 1fr 1fr;
            min-height: 550px;
            animation: slideIn 0.6s ease-out;
            margin: auto;
        }

        @keyframes slideIn {
            from {
                opacity: 0;
                transform: translateY(20px) scale(0.98);
            }
            to {
                opacity: 1;
                transform: translateY(0) scale(1);
            }
        }

        .login-left {
            background: linear-gradient(135deg, #A90000 0%, #800000 100%);
            padding: 40px 30px;
            display: flex;
            flex-direction: column;
            justify-content: center;
            align-items: center;
            text-align: center;
            position: relative;
        }

        .login-left::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: repeating-linear-gradient(
                45deg,
                transparent,
                transparent 10px,
                rgba(255, 255, 255, 0.05) 10px,
                rgba(255, 255, 255, 0.05) 20px
            );
            animation: movePattern 30s linear infinite;
        }

        @keyframes movePattern {
            0% { transform: translateX(-20px) translateY(-20px); }
            100% { transform: translateX(20px) translateY(20px); }
        }

        .logo-container {
            position: relative;
            z-index: 2;
            margin-bottom: 25px;
        }

        .logo-emblem {
            width: 110px;
            height: 110px;
            background: linear-gradient(135deg, #ffffff 0%, #f8f9fa 100%);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 20px;
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.18);
            animation: pulse 4s ease-in-out infinite;
            position: relative;
            transition: all 0.3s ease;
            overflow: hidden;
            border: 3px solid transparent;
            background-clip: padding-box;
            position: relative;
            border: 3px solid #D4AF37;
        }
        
        .logo-emblem::before {
            content: '';
            position: absolute;
            top: -3px;
            left: -3px;
            right: -3px;
            bottom: -3px;
            background: linear-gradient(45deg, #D4AF37, #F9E076, #D4AF37);
            z-index: -1;
            border-radius: 50%;
            animation: shine 4s linear infinite;
            background-size: 400% 400%;
        }

        .logo-emblem img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            object-position: center;
            z-index: 2;
            position: relative;
        }

        @keyframes pulse {
            0%, 100% { transform: scale(1); box-shadow: 0 10px 25px rgba(212, 175, 55, 0.18); }
            50% { transform: scale(1.03); box-shadow: 0 15px 30px rgba(212, 175, 55, 0.3); }
        }
        
        @keyframes shine {
            0% { background-position: -100% 100%; }
            100% { background-position: 200% -100%; }
        }

        .logo-emblem:hover {
            transform: scale(1.08);
            box-shadow: 0 15px 30px rgba(0, 0, 0, 0.25);
            border-color: #e0e0e0;
        }

        .logo-emblem i {
            font-size: 2.8rem;
            color: #ffd700;
            z-index: 1;
            position: relative;
        }

        .login-left h1 {
            font-size: 2.2rem;
            margin-bottom: 12px;
            font-weight: 700;
            color: #fbfbfbff;
            text-shadow: 1px 1px 2px rgba(0, 0, 0, 0.1);
            z-index: 2;
            position: relative;
        }

        .login-left p {
            color: #fbfbfbff  ;
            font-size: 1.1rem;
            line-height: 1.5;
            font-weight: 500;
            z-index: 2;
            position: relative;
        }

        .login-right {
            padding: 30px 35px;
            display: flex;
            flex-direction: column;
            justify-content: flex-start;
            background: linear-gradient(135deg, #ffffff 0%, #f8f9fa 100%);
            overflow-y: auto;
            max-height: 90vh;
        }

        .login-header {
            text-align: center;
            margin-bottom: 35px;
            animation: fadeInUp 0.6s ease-out 0.2s both;
        }

        @keyframes fadeInUp {
            from {
                opacity: 0;
                transform: translateY(15px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .login-header h2 {
            color: #2c3e50;
            font-size: 2rem;
            margin-bottom: 8px;
            font-weight: 600;
        }

        .login-header p {
            color: #6c757d;
            font-size: 1rem;
        }

        .alert {
            padding: 14px 18px;
            border-radius: 10px;
            margin-bottom: 20px;
            font-weight: 500;
            border: none;
            animation: slideInDown 0.4s ease-out;
        }

        @keyframes slideInDown {
            from {
                opacity: 0;
                transform: translateY(-8px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .alert.success {
            background: linear-gradient(135deg, #d4edda 0%, #c3e6cb 100%);
            color: #155724;
            box-shadow: 0 3px 8px rgba(21, 87, 36, 0.1);
        }

        .alert.error {
            background: linear-gradient(135deg, #f8d7da 0%, #f5c6cb 100%);
            color: #721c24;
            box-shadow: 0 3px 8px rgba(114, 28, 36, 0.1);
        }

        .alert.warning {
            background: linear-gradient(135deg, #fff3cd 0%, #ffeaa7 100%);
            color: #856404;
            box-shadow: 0 3px 8px rgba(133, 100, 4, 0.1);
        }

        .form-group {
            margin-bottom: 24px;
            position: relative;
            animation: fadeInUp 0.6s ease-out 0.4s both;
        }

        .form-group label {
            display: block;
            margin-bottom: 8px;
            color: #2c3e50;
            font-weight: 600;
            font-size: 0.9rem;
            transition: all 0.3s ease;
        }

        .form-input {
            width: 100%;
            padding: 16px 20px;
            padding-left: 50px;
            border: 2px solid #e9ecef;
            border-radius: 12px;
            font-size: 1rem;
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            background: linear-gradient(135deg, #ffffff 0%, #f8f9fa 100%);
            position: relative;
            -webkit-appearance: none;
            -moz-appearance: none;
            appearance: none;
        }

        @media (max-width: 768px) {
            .form-input {
                font-size: 16px;
                -webkit-appearance: none;
                -moz-appearance: none;
                appearance: none;
            }
        }

        .form-input::placeholder {
            color: #adb5bd;
            transition: all 0.3s ease;
        }

        .form-input:focus::placeholder {
            opacity: 0.7;
            transform: translateX(8px);
        }

        .form-input:focus {
            outline: none;
            border-color: #ffd700;
            background: #ffffff;
            box-shadow: 
                0 0 0 3px rgba(255, 215, 0, 0.1),
                0 5px 15px rgba(255, 215, 0, 0.1);
            transform: translateY(-1px);
        }

        .form-group i {
            position: absolute;
            left: 18px;
            top: 65%;
            transform: translateY(-50%);
            color: #6c757d;
            font-size: 1.1rem;
            transition: all 0.3s ease;
            z-index: 1;
        }

        .form-group.focused i {
            color: #ffd700;
            transform: translateY(-50%) scale(1.05);
        }

        .form-input:focus + i {
            color: #ffd700;
            transform: translateY(-50%) scale(1.05);
        }

        .login-btn {
            background: linear-gradient(135deg, #D4AF37 0%, #F9E076 50%, #D4AF37 100%);
            color: #212121;
            padding: 16px 28px;
            border: none;
            border-radius: 12px;
            font-size: 1rem;
            font-weight: 700;
            cursor: pointer;
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            width: 100%;
            position: relative;
            overflow: hidden;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            animation: fadeInUp 0.6s ease-out 0.6s both;
        }

        .login-btn::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(255, 255, 255, 0.3), transparent);
            transition: left 0.4s ease;
        }

        .login-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 12px 25px rgba(212, 175, 55, 0.25);
        }

        .login-btn:hover::before {
            left: 100%;
        }

        .login-btn:active {
            transform: translateY(0px);
        }

        .login-btn:disabled {
            opacity: 0.7;
            cursor: not-allowed;
            transform: none;
        }

        .forgot-password {
            text-align: center;
            margin-top: 20px;
            animation: fadeInUp 0.6s ease-out 0.8s both;
        }

        .forgot-password a {
            color: #ffd700;
            text-decoration: none;
            font-weight: 600;
            position: relative;
            transition: all 0.3s ease;
        }

        .forgot-password a::after {
            content: '';
            position: absolute;
            width: 0;
            height: 2px;
            bottom: -2px;
            left: 50%;
            background: #ffd700;
            transition: all 0.3s ease;
            transform: translateX(-50%);
        }

        .forgot-password a:hover::after {
            width: 100%;
        }

        .loading {
            display: none;
            position: absolute;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
        }

        .spinner {
            width: 20px;
            height: 20px;
            border: 2px solid rgba(44, 62, 80, 0.3);
            border-top: 2px solid #2c3e50;
            border-radius: 50%;
            animation: spin 1s linear infinite;
        }

        @keyframes spin {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }

        .version-info {
            position: absolute;
            bottom: 20px;
            right: 20px;
            color: rgba(44, 62, 80, 0.6);
            font-size: 0.8rem;
            font-weight: 500;
        }

        .security-badge {
            position: absolute;
            top: 20px;
            right: 20px;
            background: rgba(255, 255, 255, 0.9);
            padding: 8px 12px;
            border-radius: 18px;
            font-size: 0.8rem;
            color: #28a745;
            font-weight: 600;
            display: flex;
            align-items: center;
            gap: 5px;
            animation: fadeIn 1s ease-out 1s both;
        }

        @keyframes fadeIn {
            from { opacity: 0; }
            to { opacity: 1; }
        }

        /* Ripple effect - simplified */
        .ripple {
            position: absolute;
            border-radius: 50%;
            background: rgba(255, 255, 255, 0.5);
            transform: scale(0);
            animation: rippleEffect 0.5s linear;
            pointer-events: none;
        }

        @keyframes rippleEffect {
            to {
                transform: scale(3);
                opacity: 0;
            }
        }

        /* Mobile Responsiveness */
        @media (max-width: 768px) {
            body {
                padding: 10px;
                align-items: center;
                justify-content: center;
                min-height: 100vh;
                margin: 0;
            }

            .login-container {
                grid-template-columns: 1fr;
                max-width: 100%;
                width: 100%;
                max-height: 100vh;
                min-height: auto;
                margin: auto;
                border-radius: 16px;
                display: flex;
                flex-direction: column;
            }

            .login-left {
                padding: 30px 20px;
                min-height: auto;
                justify-content: center;
                border-radius: 16px 16px 0 0;
            }

            .login-right {
                padding: 25px 20px;
                max-height: none;
                overflow-y: auto;
                border-radius: 0 0 16px 16px;
                flex-grow: 1;
                display: flex;
                flex-direction: column;
                justify-content: flex-start;
            }

            .login-header {
                margin-bottom: 25px;
            }

            .login-header h2 {
                font-size: 1.5rem;
            }

            .login-header p {
                font-size: 0.9rem;
            }

            .login-left h1 {
                font-size: 1.6rem;
                margin-bottom: 10px;
            }

            .login-left p {
                font-size: 0.95rem;
                line-height: 1.4;
            }

            .logo-container {
                margin-bottom: 20px;
            }

            .logo-emblem {
                width: 70px;
                height: 70px;
                margin: 0 auto 15px;
            }

            .logo-emblem i {
                font-size: 2rem;
            }

            .form-group {
                margin-bottom: 18px;
            }

            .form-input {
                padding: 14px 16px;
                padding-left: 45px;
                font-size: 16px;
                border-radius: 10px;
            }

            .form-group label {
                font-size: 0.85rem;
                margin-bottom: 6px;
            }

            .form-group i {
                left: 14px;
                font-size: 1rem;
            }

            .login-btn {
                padding: 14px 24px;
                font-size: 0.95rem;
                border-radius: 10px;
                margin-top: 10px;
            }

            .forgot-password {
                margin-top: 18px;
                font-size: 0.9rem;
            }

            .bg-decoration {
                display: none;
            }

            .security-badge {
                position: fixed;
                top: auto;
                right: auto;
                bottom: 10px;
                left: 50%;
                transform: translateX(-50%);
                margin: 0;
                padding: 6px 12px;
                font-size: 0.75rem;
                z-index: 1000;
            }

            .version-info {
                position: fixed;
                top: 10px;
                right: 10px;
                left: auto;
                bottom: auto;
                margin: 0;
                font-size: 0.7rem;
                z-index: 999;
            }
        }

        /* Extra small devices */
        @media (max-width: 480px) {
            body {
                padding: 5px;
            }

            .login-container {
                max-width: 100%;
                border-radius: 12px;
            }

            .login-left {
                padding: 25px 15px;
                border-radius: 12px 12px 0 0;
            }

            .login-right {
                padding: 20px 15px;
                border-radius: 0 0 12px 12px;
            }

            .login-left h1 {
                font-size: 1.4rem;
                margin-bottom: 8px;
            }

            .login-left p {
                font-size: 0.85rem;
            }

            .logo-emblem {
                width: 60px;
                height: 60px;
                margin-bottom: 12px;
            }

            .logo-emblem i {
                font-size: 1.8rem;
            }

            .login-header h2 {
                font-size: 1.3rem;
                margin-bottom: 6px;
            }

            .login-header p {
                font-size: 0.85rem;
            }

            .form-group {
                margin-bottom: 16px;
            }

            .form-input {
                padding: 12px 14px;
                padding-left: 42px;
                font-size: 16px;
            }

            .form-group label {
                font-size: 0.8rem;
            }

            .form-group i {
                left: 12px;
            }

            .login-btn {
                padding: 12px 20px;
                font-size: 0.9rem;
            }

            .alert {
                padding: 12px 14px;
                font-size: 0.9rem;
                margin-bottom: 16px;
            }
        }

        /* Large screens - horizontal layout */
        @media (min-width: 769px) {
            .login-container {
                grid-template-columns: 1fr 1fr;
            }
        }

        /* Accessibility */
        @media (prefers-reduced-motion: reduce) {
            *, *::before, *::after {
                animation-duration: 0.01ms !important;
                animation-iteration-count: 1 !important;
                transition-duration: 0.01ms !important;
            }
        }

        .login-btn:focus-visible,
        .form-input:focus-visible {
            outline: 3px solid #ffd700;
            outline-offset: 2px;
        }
    </style>
</head>
<body>
    <!-- Background Decorations - Reduced from 3 to 2 -->
    <div class="bg-decoration"></div>
    <div class="bg-decoration"></div>

    <!-- Security Badge -->
    <div class="security-badge">
        <i class="fas fa-shield-check"></i>
        Aman & Terpercaya
    </div>

    <!-- Version Info -->
    <div class="version-info">
        v2.1.0 | Sistem Personel TNI-POLRI
    </div>

    <div class="login-container">
        <div class="login-left">
            <div class="logo-container">
                <div class="logo-emblem">
                    <!-- Logo TNI-POLRI -->
                    <img src="../assets/images/logofix.jpg" 
                         alt="Logo TNI-POLRI" 
                         id="logoImage">
                    <!-- Fallback icon jika gambar tidak bisa dimuat -->
                    <i class="fas fa-shield-alt" id="fallbackIcon" style="display: none;"></i>
                </div>
                <h1>SIMFOPERS TNI POLRI</h1>
                <p>Sistem Informasi Personil Setmilpres <br>Sekretariat Negara </p>
            </div>
        </div>

        <div class="login-right">
            <div class="login-header">
                <h2>Selamat Datang</h2>
                <p>Silakan masuk ke akun Anda untuk melanjutkan</p>
            </div>

            <?php if ($message): ?>
                <div class="alert <?php echo $message_type; ?>">
                    <?php echo htmlspecialchars($message); ?>
                </div>
            <?php endif; ?>

            <form id="loginForm" action="../api/auth/login.php" method="POST">
                <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
                
                <div class="form-group">
                    <label for="username">Username</label>
                    <input type="text" 
                           id="username" 
                           name="username" 
                           class="form-input" 
                           required 
                           autocomplete="username"
                           placeholder="Masukkan username Anda">
                    <i class="fas fa-user"></i>
                </div>

                <div class="form-group">
                    <label for="password">Password</label>
                    <input type="password" 
                           id="password" 
                           name="password" 
                           class="form-input" 
                           required 
                           autocomplete="current-password"
                           placeholder="Masukkan password Anda">
                    <i class="fas fa-lock"></i>
                </div>

                <button type="submit" class="login-btn" id="loginBtn">
                    <span class="btn-text">
                        <i class="fas fa-sign-in-alt"></i> Masuk
                    </span>
                    <div class="loading">
                        <div class="spinner"></div>
                    </div>
                </button>
            </form>

            <div class="forgot-password">
                <a href="#" onclick="alert('Fitur reset password belum tersedia. Hubungi administrator.')">
                    <i class="fas fa-key"></i> Lupa password?
                </a>
            </div>
        </div>
    </div>

    <script>
        // Detect device and optimize for mobile
        const isMobile = /Android|webOS|iPhone|iPad|iPod|BlackBerry|IEMobile|Opera Mini/i.test(navigator.userAgent);
        
        if (isMobile) {
            document.documentElement.style.fontSize = '14px';
        }

        // SEMUA FUNGSI LOGIN DIPERTAHANKAN - HANYA DIOPTIMASI
        document.getElementById('loginForm').addEventListener('submit', function(e) {
            e.preventDefault();
            
            const btn = document.getElementById('loginBtn');
            const btnText = btn.querySelector('.btn-text');
            const loading = btn.querySelector('.loading');
            
            // Show loading state
            btn.disabled = true;
            btnText.style.opacity = '0';
            loading.style.display = 'block';
            
            // Get form data
            const formData = new FormData(this);
            
            // Send AJAX request - FUNGSI ASLI DIPERTAHANKAN
            fetch('../api/auth/login.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    // Success - redirect
                    window.location.href = data.redirect;
                } else {
                    // Error - show message
                    alert(data.message);
                    
                    // Reset button
                    resetButton();
                }
            })
            .catch(error => {
                console.error('Error:', error);
                alert('Terjadi kesalahan. Silakan coba lagi.');
                
                // Reset button
                resetButton();
            });

            function resetButton() {
                btn.disabled = false;
                btnText.style.opacity = '1';
                loading.style.display = 'none';
            }
        });

        // Input focus effects - DIPERTAHANKAN DAN DIOPTIMASI
        document.querySelectorAll('.form-input').forEach(input => {
            input.addEventListener('focus', function() {
                this.parentElement.classList.add('focused');
                
                // Enhanced label animation
                const label = this.parentElement.querySelector('label');
                if (label) {
                    label.style.transform = 'translateY(-3px)';
                    label.style.color = '#ffd700';
                }
                
                // Scroll to input on mobile
                if (isMobile) {
                    setTimeout(() => {
                        this.scrollIntoView({ behavior: 'smooth', block: 'center' });
                    }, 100);
                }
            });
            
            input.addEventListener('blur', function() {
                this.parentElement.classList.remove('focused');
                
                const label = this.parentElement.querySelector('label');
                if (label) {
                    label.style.transform = 'translateY(0)';
                    label.style.color = '#2c3e50';
                }
            });
        });

        // Auto-fill demo credentials - FUNGSI ASLI DIPERTAHANKAN
        document.addEventListener('keydown', function(e) {
            // Press 'A' for admin credentials
            if (e.key.toLowerCase() === 'a' && e.altKey) {
                e.preventDefault();
                fillCredentials('admin', 'admin123');
            }
            
            // Press 'U' for user credentials  
            if (e.key.toLowerCase() === 'u' && e.altKey) {
                e.preventDefault();
                fillCredentials('user', 'user123');
            }
        });

        // Enhanced credential filling function - DIPERTAHANKAN
        function fillCredentials(username, password) {
            const usernameInput = document.getElementById('username');
            const passwordInput = document.getElementById('password');
            
            if (usernameInput && passwordInput) {
                // Add animation
                usernameInput.style.transform = 'scale(1.02)';
                passwordInput.style.transform = 'scale(1.02)';
                
                usernameInput.value = username;
                passwordInput.value = password;
                
                setTimeout(() => {
                    usernameInput.style.transform = 'scale(1)';
                    passwordInput.style.transform = 'scale(1)';
                }, 150);
            }
        }

        // Add ripple effect to login button - DIOPTIMASI
        document.querySelector('.login-btn').addEventListener('click', function(e) {
            const ripple = document.createElement('span');
            const rect = this.getBoundingClientRect();
            const size = Math.max(rect.width, rect.height);
            const x = e.clientX - rect.left - size / 2;
            const y = e.clientY - rect.top - size / 2;
            
            ripple.style.cssText = `
                width: ${size}px;
                height: ${size}px;
                left: ${x}px;
                top: ${y}px;
            `;
            ripple.classList.add('ripple');
            
            this.appendChild(ripple);
            
            setTimeout(() => {
                if (ripple.parentNode) {
                    ripple.parentNode.removeChild(ripple);
                }
            }, 500);
        });

        // Initialize logo handling - FUNGSI ASLI DIPERTAHANKAN
        document.addEventListener('DOMContentLoaded', function() {
            const logoImage = document.getElementById('logoImage');
            const fallbackIcon = document.getElementById('fallbackIcon');
            
            // Handle logo load success/error
            if (logoImage) {
                logoImage.addEventListener('load', function() {
                    this.style.display = 'block';
                    if (fallbackIcon) fallbackIcon.style.display = 'none';
                });
                
                logoImage.addEventListener('error', function() {
                    this.style.display = 'none';
                    if (fallbackIcon) fallbackIcon.style.display = 'block';
                });
            }
            
            // Animate form groups - DIOPTIMASI
            const formGroups = document.querySelectorAll('.form-group');
            formGroups.forEach((group, index) => {
                group.style.opacity = '0';
                group.style.transform = 'translateY(10px)';
                
                setTimeout(() => {
                    group.style.transition = 'all 0.4s ease-out';
                    group.style.opacity = '1';
                    group.style.transform = 'translateY(0)';
                }, index * 100 + 200);
            });
            
            // Prevent zoom on input focus (for mobile)
            document.querySelectorAll('input').forEach(input => {
                input.addEventListener('focus', function() {
                    if (isMobile) {
                        // Don't zoom
                        document.addEventListener('touchmove', function(e) {
                            if (e.target === input) {
                                return;
                            }
                        }, false);
                    }
                });
            });
        });

        // Handle viewport height for mobile (address bar)
        function handleViewportHeight() {
            const viewportHeight = window.innerHeight;
            const container = document.querySelector('.login-container');
            if (container && isMobile) {
                container.style.maxHeight = viewportHeight + 'px';
                container.style.minHeight = viewportHeight + 'px';
            }
        }

        window.addEventListener('resize', handleViewportHeight);
        window.addEventListener('orientationchange', function() {
            setTimeout(handleViewportHeight, 100);
        });
        
        handleViewportHeight();

        // Console logs - DIPERTAHANKAN
        console.log('Login page loaded');
        console.log('Device type:', isMobile ? 'Mobile' : 'Desktop');
        console.log('Quick fill: Alt+A for admin, Alt+U for user');
    </script>
</body>
</html>