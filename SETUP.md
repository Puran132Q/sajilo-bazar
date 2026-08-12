# Sajilo Bazar – Localhost Setup Guide (nginx)

## Requirements
- PHP 8.1+ with php-fpm
- MySQL 8.0+
- nginx (already installed)

## Quick Start

### 1. Place Files
Copy `sajilo_bazar/` to your web root, e.g.:
```
/var/www/html/sajilo_bazar/
```
Or for XAMPP/WAMP: `htdocs/sajilo_bazar/`

### 2. Create Database
Open phpMyAdmin (or MySQL CLI) → create database `sajilo_bazar` → import `database.sql`.

If you already imported an older version, just run this patch:
```sql
ALTER TABLE orders ADD COLUMN IF NOT EXISTS notes TEXT DEFAULT NULL AFTER shipping_address;
```

### 3. Configure Database
Edit `database.php`:
```php
define('DB_HOST', 'localhost');
define('DB_USER', 'root');       // your MySQL user
define('DB_PASS', '');           // your MySQL password
define('DB_NAME', 'sajilo_bazar');
```

### 4. Configure nginx (localhost)
Sample nginx server block for PHP-FPM:
```nginx
server {
    listen 80;
    server_name localhost;
    root /var/www/html;
    index index.php index.html;

    location / {
        try_files $uri $uri/ =404;
    }

    location ~ \.php$ {
        include snippets/fastcgi-php.conf;
        fastcgi_pass unix:/run/php/php8.1-fpm.sock;
    }

    location ~ /\.ht {
        deny all;
    }
}
```
Then: `sudo nginx -t && sudo systemctl reload nginx`

### 5. eSewa Sandbox
Callback URLs are hardcoded in `esewa_config.php`:
```
Success: http://localhost/sajilo_bazar/esewa_success.php
Failure: http://localhost/sajilo_bazar/esewa_failure.php
```

**If nginx runs on a different port** (e.g. 8080), change `ESEWA_BASE_URL` in `esewa_config.php`:
```php
define('ESEWA_BASE_URL', 'http://localhost:8080/sajilo_bazar');
```

Test credentials:
- eSewa ID: 9806800001 to 9806800005
- Password: Nepal@123
- MPIN/Token: 123456

### 6. Gmail SMTP (OTP emails)
Configured in `mail_config.php` — credentials from v1 are pre-filled.

### 7. Access
- Frontend: http://localhost/sajilo_bazar/
- Admin:    http://localhost/sajilo_bazar/admin/
- Admin login: admin@sajilobazar.com / admin123

## Changes in this build
- ✅ `notes` column added to `orders` table (fixes "Unknown column 'notes'" error)
- ✅ eSewa callback URLs hardcoded to `localhost` (no more auto-detect / 502 errors)
- ✅ Admin settings: removed confusing URL override fields
- ✅ Gmail credentials centralized in `mail_config.php`
- ✅ "Home" text removed from navbar (icon only)
- ✅ Sports special-case badges/styling removed
