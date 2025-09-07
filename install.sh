#!/bin/bash

# Automatic Installation Script for Sistem Personel TNI-POLRI
# Run this script to setup the system automatically

echo "=========================================="
echo "Sistem Personel TNI-POLRI Installation"
echo "=========================================="
echo ""

# Check if running as root (for production setup)
if [[ $EUID -eq 0 ]]; then
   echo "WARNING: Running as root. This is not recommended for development."
   echo "Continue? (y/n)"
   read -r response
   if [[ ! $response =~ ^[Yy]$ ]]; then
       exit 1
   fi
fi

# Function to check if command exists
command_exists() {
    command -v "$1" >/dev/null 2>&1
}

# Check prerequisites
echo "Checking prerequisites..."

# Check PHP
if ! command_exists php; then
    echo "❌ PHP is not installed. Please install PHP 8.0 or higher."
    exit 1
else
    PHP_VERSION=$(php -r "echo PHP_VERSION;")
    echo "✓ PHP $PHP_VERSION found"
fi

# Check MySQL/MariaDB
if ! command_exists mysql; then
    echo "⚠️  MySQL client not found. Make sure MySQL/MariaDB is installed and accessible."
else
    echo "✓ MySQL client found"
fi

# Check required PHP extensions
echo "Checking PHP extensions..."
php -m | grep -q mysqli && echo "✓ mysqli extension" || echo "❌ mysqli extension missing"
php -m | grep -q pdo && echo "✓ PDO extension" || echo "❌ PDO extension missing"
php -m | grep -q pdo_mysql && echo "✓ pdo_mysql extension" || echo "❌ pdo_mysql extension missing"
php -m | grep -q gd && echo "✓ GD extension" || echo "❌ GD extension missing"

echo ""

# Get database credentials
echo "Database Configuration:"
echo "======================"

read -p "Database Host [localhost]: " DB_HOST
DB_HOST=${DB_HOST:-localhost}

read -p "Database Username [root]: " DB_USER
DB_USER=${DB_USER:-root}

read -s -p "Database Password: " DB_PASS
echo ""

read -p "Database Name [sistem_personel_tni_polri]: " DB_NAME
DB_NAME=${DB_NAME:-sistem_personel_tni_polri}

echo ""

# Create .env file
echo "Creating environment configuration..."
cat > .env << EOF
# Database Configuration
DB_HOST=$DB_HOST
DB_USER=$DB_USER
DB_PASS=$DB_PASS
DB_NAME=$DB_NAME

# Application Settings
APP_ENV=development
APP_DEBUG=true
APP_URL=http://localhost/sistem-personel-tni-polri

# Security Settings
CSRF_TOKEN_EXPIRY=3600
SESSION_TIMEOUT=1800
MAX_LOGIN_ATTEMPTS=5
LOGIN_LOCKOUT_TIME=900

# File Upload Settings
MAX_FILE_SIZE=10485760
ALLOWED_IMAGE_TYPES=jpg,jpeg,png,gif
ALLOWED_DOCUMENT_TYPES=pdf,doc,docx,xls,xlsx

# Network Security
ALLOWED_NETWORKS=127.0.0.1,::1,192.168.,10.,172.16.
ENABLE_IP_WHITELIST=true

# Logging
LOG_LEVEL=info
LOG_RETENTION_DAYS=30
ENABLE_ACTIVITY_LOG=true
EOF

echo "✓ Environment configuration created"

# Set up directories and permissions
echo "Setting up directories..."

# Create necessary directories
mkdir -p assets/uploads/{documents,photos,temp}
mkdir -p logs
mkdir -p cache

# Set permissions
chmod 755 assets/uploads
chmod 755 logs
chmod 755 cache
chmod -R 755 assets/uploads/*

echo "✓ Directories created and permissions set"

# Test database connection
echo "Testing database connection..."
php -r "
try {
    \$pdo = new PDO('mysql:host=$DB_HOST;charset=utf8mb4', '$DB_USER', '$DB_PASS');
    echo '✓ Database connection successful\n';
} catch (Exception \$e) {
    echo '❌ Database connection failed: ' . \$e->getMessage() . '\n';
    exit(1);
}
"

# Run database setup
echo "Setting up database..."
php setup.php

if [ $? -eq 0 ]; then
    echo "✓ Database setup completed successfully"
else
    echo "❌ Database setup failed"
    exit 1
fi

# Create basic .htaccess if doesn't exist
if [ ! -f .htaccess ]; then
    echo "Creating basic .htaccess file..."
    cp .htaccess.example .htaccess 2>/dev/null || echo "# Basic .htaccess created" > .htaccess
fi

# Security recommendations
echo ""
echo "=========================================="
echo "Installation Complete!"
echo "=========================================="
echo ""
echo "🎉 System is ready to use!"
echo ""
echo "📋 Next steps:"
echo "1. Access the system at: http://localhost/sistem-personel-tni-polri/"
echo "2. Login with default admin account:"
echo "   Username: admin"
echo "   Password: admin123"
echo ""
echo "🔒 Security recommendations:"
echo "1. Change the default admin password immediately"
echo "2. Remove or secure the debug/ folder in production"
echo "3. Configure your web server properly"
echo "4. Enable HTTPS in production"
echo "5. Review and update IP whitelist in config/network-security.php"
echo ""
echo "📁 File locations:"
echo "- Configuration: config/"
echo "- Logs: logs/"
echo "- Uploads: assets/uploads/"
echo "- Database schema: database/schema.sql"
echo ""
echo "❓ For support, check README.md or contact the development team."
echo ""
