#!/bin/bash

# Set correct permissions for Sistem Personel TNI-POLRI

echo "=========================================="
echo "Setting File Permissions"
echo "=========================================="
echo ""

# Get the current directory
PROJECT_DIR=$(pwd)
echo "Project directory: $PROJECT_DIR"

# Set directory permissions
echo "Setting directory permissions..."

# Writable directories
chmod 755 assets/uploads/ 2>/dev/null || echo "Creating assets/uploads/"
mkdir -p assets/uploads/{documents,photos,temp}
chmod -R 755 assets/uploads/

chmod 755 logs/ 2>/dev/null || echo "Creating logs/"
mkdir -p logs
chmod 755 logs/

chmod 755 cache/ 2>/dev/null || echo "Creating cache/"
mkdir -p cache
chmod 755 cache/

# Make scripts executable
echo "Setting script permissions..."
chmod +x install.sh 2>/dev/null
chmod +x backup.sh 2>/dev/null
chmod +x restore.sh 2>/dev/null
chmod +x setup.php 2>/dev/null
chmod +x create-user.php 2>/dev/null

# Set secure permissions for config files
echo "Setting config file permissions..."
chmod 644 config/*.php
chmod 600 .env 2>/dev/null || echo ".env file not found (will be created during setup)"

# Set secure permissions for sensitive files
echo "Setting secure permissions..."
chmod 644 .htaccess 2>/dev/null || echo ".htaccess not found"
chmod 644 *.md 2>/dev/null || echo "No markdown files found"

# Restrict access to sensitive directories
echo "Restricting sensitive directories..."

# Debug folder should not be accessible in production
chmod 700 debug/ 2>/dev/null || echo "Debug folder not found"

# Database folder should not be accessible
chmod 700 database/ 2>/dev/null || echo "Database folder not found"

# Set ownership (only if running as root)
if [[ $EUID -eq 0 ]]; then
    echo "Setting ownership (running as root)..."
    
    # Get web server user
    WEB_USER=""
    if id "www-data" &>/dev/null; then
        WEB_USER="www-data"
    elif id "apache" &>/dev/null; then
        WEB_USER="apache"
    elif id "nginx" &>/dev/null; then
        WEB_USER="nginx"
    fi
    
    if [ -n "$WEB_USER" ]; then
        echo "Setting ownership to $WEB_USER..."
        chown -R $WEB_USER:$WEB_USER $PROJECT_DIR
        
        # Set special permissions for upload directories
        chown -R $WEB_USER:$WEB_USER assets/uploads/
        chown -R $WEB_USER:$WEB_USER logs/
        chown -R $WEB_USER:$WEB_USER cache/
    else
        echo "Web server user not found. Please set ownership manually."
    fi
else
    echo "Not running as root. Ownership not changed."
fi

# Security recommendations
echo ""
echo "✓ Permissions set successfully!"
echo ""
echo "Security checklist:"
echo "==================="
echo "□ Remove or secure debug/ folder in production"
echo "□ Ensure .env file is not accessible via web"
echo "□ Configure web server to deny access to sensitive files"
echo "□ Enable HTTPS in production"
echo "□ Review and update .htaccess file"
echo ""

# Check current permissions
echo "Current permissions:"
echo "==================="
ls -la | grep -E "(config|assets|logs|cache|debug|database)"
echo ""
echo "Upload directory:"
ls -la assets/uploads/ 2>/dev/null || echo "Upload directory not accessible"
echo ""
