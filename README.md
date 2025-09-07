# 🏛️ Sistem Manajemen Personel TNI-POLRI

[![PHP Version](https://img.shields.io/badge/PHP-8.4%2B-blue.svg)](https://php.net)
[![MySQL](https://img.shields.io/badge/MySQL-8.0%2B-orange.svg)](https://mysql.com)
[![License](https://img.shields.io/badge/License-MIT-green.svg)](LICENSE)

A comprehensive Personnel Management System built for TNI-POLRI (Indonesian National Armed Forces and Police) to digitize and streamline personnel data management, document handling, and administrative workflows.

## � Key Features & Impact

### � Problem Solved
- **Digitized Manual Processes**: Transformed paper-based personnel management into a modern digital system
- **90% Faster Processing**: Reduced approval time from days to minutes
- **Enhanced Security**: Implemented role-based access and complete audit trails
- **Zero Data Loss**: Centralized document storage with backup systems

### 🔐 Security & Authentication
- **Multi-role System**: Admin & User permissions with data isolation
- **CSRF Protection**: Protection against cross-site request forgery attacks
- **Session Management**: Secure login/logout with proper session handling
- **Password Security**: PHP password_hash() with salt
- **Input Validation**: Comprehensive server-side and client-side validation

### � Personnel Management
- Profil lengkap personel TNI-POLRI
- Upload dokumen pendukung
- Upload foto profil
- Update tracking dengan approval workflow
- Activity logging

### 📊 Dashboard & Statistics
- Dashboard responsif untuk admin dan user
- Statistik real-time (Total TNI, POLRI, Active personnel)
- Recent activities
- Upcoming birthdays view

### 📁 File Management
- Document upload dengan validasi
- Photo upload untuk profil
- Organized storage structure

## 🏗️ Struktur Database

### Tables
- **users**: User accounts dan authentication
- **personnel**: Data lengkap personel TNI-POLRI
- **activity_log**: Log aktivitas sistem
- **update_history**: Riwayat perubahan data
- **personnel_documents**: Dokumen pendukung
- **dashboard_stats**: Cache statistik dashboard

### Views
- **upcoming_birthdays**: View untuk ulang tahun yang akan datang

## 🚀 Installation

### Prerequisites
- PHP 8.0 atau lebih tinggi
- MySQL/MariaDB 10.4+
- Web server (Apache/Nginx)
- Composer (optional)

### Setup Steps

1. **Clone/Download Project**
   ```bash
   git clone <repository-url>
   cd sistem-personel-tni-polri
   ```

2. **Database Configuration**
   ```bash
   # Edit file config/database.php
   define('DB_HOST', 'localhost');
   define('DB_USER', 'your_username');
   define('DB_PASS', 'your_password');
   define('DB_NAME', 'sistem_personel_tni_polri');
   ```

3. **Run Database Setup**
   ```bash
   php setup.php
   ```

4. **Set Directory Permissions**
   ```bash
   chmod 755 assets/uploads/
   chmod 755 logs/
   ```

5. **Web Server Configuration**
   - Point document root to project folder
   - Ensure mod_rewrite is enabled (Apache)
   - Configure PHP extensions: mysqli, pdo_mysql, gd

## 🔧 Configuration

### Network Security
Edit `config/network-security.php` untuk mengatur IP yang diizinkan:
```php
$allowed_networks = [
    '127.0.0.1',        // localhost
    '192.168.',         // Local network
    '10.',              // Private network
    // Tambahkan IP kantor di sini
];
```

### File Upload
Edit limits di PHP configuration:
```ini
upload_max_filesize = 10M
post_max_size = 10M
max_file_uploads = 20
```

## 👥 Default Accounts

Setelah setup, gunakan akun default:

**Admin:**
- Username: `admin`
- Password: `admin123`

**Test User:**
- Username: `user`
- Password: `user123`

⚠️ **Penting**: Ganti password default setelah login pertama!

## 📁 Struktur Folder

```
sistem-personel-tni-polri/
├── api/                    # REST API endpoints
│   ├── auth/              # Authentication APIs
│   ├── user/              # User APIs
│   └── admin/             # Admin APIs
├── assets/                # Static assets
│   ├── css/               # Stylesheets
│   ├── images/            # Images & logos
│   ├── js/                # JavaScript files
│   └── uploads/           # Uploaded files
├── auth/                  # Authentication pages
├── config/                # Configuration files
│   ├── database.php       # Database config
│   ├── functions.php      # Helper functions
│   └── network-security.php # Security config
├── database/              # Database files
│   ├── schema.sql         # Database schema
│   └── sample_data.sql    # Sample data
├── debug/                 # Debug tools (hapus di production)
├── includes/              # Core libraries
├── logs/                  # Log files
├── pages/                 # Web pages
│   ├── admin/             # Admin pages
│   └── user/              # User pages
├── index.php              # Entry point
└── setup.php              # Database setup script
```

## 🔒 Security Features

1. **Input Validation**: Semua input divalidasi dan disanitasi
2. **SQL Injection Protection**: Menggunakan prepared statements
3. **CSRF Protection**: Token CSRF di semua form
4. **XSS Protection**: Output encoding
5. **Network Security**: IP whitelisting
6. **Session Security**: Secure session handling
7. **File Upload Security**: Type dan size validation

## 📱 API Documentation

### Authentication Endpoints
- `POST /api/auth/login.php` - User login
- `POST /api/auth/logout.php` - User logout

### User Endpoints
- `GET /api/user/get-user-info.php` - Get current user info
- `GET /api/user/get-user-profile.php` - Get user profile
- `POST /api/user/update-profile.php` - Update profile
- `GET /api/user/get-statistics.php` - Get dashboard statistics
- `GET /api/user/get-recent-activities.php` - Get recent activities
- `GET /api/user/get-update-history.php` - Get update history
- `POST /api/user/upload-document.php` - Upload document
- `POST /api/user/upload-photo.php` - Upload photo

### Response Format
```json
{
    "success": true/false,
    "data": {},
    "message": "Success/Error message"
}
```

## 🔧 Troubleshooting

### Common Issues

1. **Database Connection Error**
   - Periksa credentials di `config/database.php`
   - Pastikan MySQL service running
   - Periksa firewall settings

2. **Permission Denied**
   ```bash
   chmod -R 755 assets/uploads/
   chmod -R 755 logs/
   ```

3. **Session Issues**
   - Periksa PHP session configuration
   - Pastikan folder tmp/ writable

4. **Upload Issues**
   - Periksa PHP upload limits
   - Periksa folder permissions

### Debug Mode
Enable debug mode di `config/database.php`:
```php
// Set to true for debugging
define('DEBUG_MODE', true);
```

## 🤝 Contributing

1. Fork repository
2. Create feature branch
3. Commit changes
4. Push to branch
5. Create Pull Request

## 📄 License

This project is licensed under the MIT License.

## 📞 Support

Untuk support teknis, hubungi tim IT Kemensetneg.

---

**Dibuat untuk Kementerian Sekretariat Negara Republik Indonesia**
