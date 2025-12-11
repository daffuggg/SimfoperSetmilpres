# 🚀 Panduan Deployment Sistem Manajemen Personel TNI-POLRI

## 📋 Persyaratan Sistem
- PHP 8.4+
- MySQL 8.0+
- Apache/Nginx web server
- SSL Certificate (untuk production)
- Minimal 2GB RAM
- 20GB storage space

## 🔧 Langkah-langkah Deployment

### 1. Persiapan Server
```bash
# Update system packages
sudo apt update && sudo apt upgrade -y

# Install required packages
sudo apt install apache2 mysql-server php8.4 php8.4-mysql php8.4-gd php8.4-curl
```

### 2. Konfigurasi Database
1. Buat database baru:
```sql
CREATE DATABASE sistem_personel_tni_polri;
```

2. Import schema dasar:
```bash
mysql -u root -p sistem_personel_tni_polri < database/schema.sql
```

3. Import data awal:
```bash
mysql -u root -p sistem_personel_tni_polri < database/sample_data.sql
```

### 3. Konfigurasi Aplikasi
1. Copy file environment example:
```bash
cp config/env.example.php config/env.php
```

2. Update konfigurasi di config/env.php:
```php
define('DB_HOST', 'localhost');
define('DB_NAME', 'sistem_personel_tni_polri');
define('DB_USER', 'your_username');
define('DB_PASS', 'your_password');
```

### 4. Setup Direktori
```bash
# Set permissions
chmod 755 -R ./
chmod 777 -R ./assets/uploads
chmod 777 -R ./logs

# Set owner
chown -R www-data:www-data ./
```

### 5. Setup Apache/Nginx

#### Apache Configuration
```apache
<VirtualHost *:80>
    ServerName your-domain.com
    DocumentRoot /var/www/sistem-personel-tni-polri
    
    <Directory /var/www/sistem-personel-tni-polri>
        Options -Indexes +FollowSymLinks
        AllowOverride All
        Require all granted
    </Directory>
    
    ErrorLog ${APACHE_LOG_DIR}/error.log
    CustomLog ${APACHE_LOG_DIR}/access.log combined
</VirtualHost>
```

#### Nginx Configuration
```nginx
server {
    listen 80;
    server_name your-domain.com;
    root /var/www/sistem-personel-tni-polri;
    
    index index.php index.html;
    
    location / {
        try_files $uri $uri/ /index.php?$query_string;
    }
    
    location ~ \.php$ {
        include snippets/fastcgi-php.conf;
        fastcgi_pass unix:/var/run/php/php8.4-fpm.sock;
    }
}
```

## 🛡️ Security Checklist
- [ ] SSL Certificate terpasang
- [ ] Firewall dikonfigurasi
- [ ] File permissions diatur dengan benar
- [ ] Error reporting dimatikan di production
- [ ] Debug mode dimatikan
- [ ] Database credentials aman
- [ ] Regular security updates

## 📊 Monitoring
- Setup log monitoring
- Configure error notifications
- Setup backup system
- Monitor system resources

## 🔄 Backup Strategy
```bash
# Database backup (daily)
0 0 * * * /path/to/backup.sh

# File backup (weekly)
0 0 * * 0 /path/to/file-backup.sh
```

## 🔍 Troubleshooting

### Common Issues
1. **Database Connection Error**
   - Check database credentials
   - Verify MySQL service is running
   - Check network connectivity

2. **Upload Issues**
   - Verify directory permissions
   - Check PHP upload limits
   - Verify disk space

3. **Session Issues**
   - Check PHP session configuration
   - Verify tmp directory permissions
   - Check for session conflicts

## 📈 Performance Optimization
1. Enable PHP OPcache
2. Configure MySQL query cache
3. Setup content caching
4. Enable compression
5. Optimize images
6. Minify CSS/JS

## 📱 Mobile Compatibility
- Verify responsive design
- Test on various devices
- Check touch interactions
- Optimize for mobile networks

## 🔄 Update Procedure
1. Backup database
2. Backup files
3. Put system in maintenance mode
4. Apply updates
5. Run database migrations
6. Clear cache
7. Test functionality
8. Disable maintenance mode

## ⚠️ Emergency Contacts
- System Administrator: [Contact]
- Database Administrator: [Contact]
- Security Team: [Contact]