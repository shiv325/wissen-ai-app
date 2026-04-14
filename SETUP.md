# 🚀 SmartSeat Enhanced Setup Guide

A complete seat booking system with user authentication, two-step booking confirmation, and email notifications.

---

## 📋 Table of Contents

1. [System Requirements](#system-requirements)
2. [Database Setup](#database-setup)
3. [Configuration](#configuration)
4. [File Structure](#file-structure)
5. [New Features](#new-features)
6. [Security Features](#security-features)
7. [Email Configuration](#email-configuration)
8. [Testing Guide](#testing-guide)
9. [Troubleshooting](#troubleshooting)

---

## 🔧 System Requirements

- **PHP 8.0+**
- **MySQL 8.0+** or **MariaDB 10.5+**
- **Apache/Nginx** web server
- **PHP Extensions:**
  - `pdo_mysql`
  - `json`
  - `mbstring`
  - `openssl` (for password hashing)

---

## 🗄️ Database Setup

### 1. Create Database
```sql
CREATE DATABASE smart_seat_booking CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
```

### 2. Import Schema
```bash
mysql -u username -p smart_seat_booking < sql/schema.sql
```

### 3. Update Database Credentials
Edit `includes/config.php`:
```php
define('DB_HOST', 'localhost');
define('DB_USER', 'your_db_user');
define('DB_PASS', 'your_db_password');
define('DB_NAME', 'smart_seat_booking');
```

---

## ⚙️ Configuration

### Web Server Configuration

#### Apache (.htaccess)
```apache
RewriteEngine On
RewriteCond %{REQUEST_FILENAME} !-f
RewriteCond %{REQUEST_FILENAME} !-d
RewriteRule ^(.*)$ index.php [QSA,L]
```

#### Nginx
```nginx
location / {
    try_files $uri $uri/ /index.php?$query_string;
}
```

### PHP Configuration
Ensure `session.save_path` is writable and secure:
```ini
session.save_path = "/var/lib/php/sessions"
session.cookie_httponly = 1
session.cookie_secure = 1  # Set to 1 in production with HTTPS
```

---

## 📁 File Structure

```
wissen-ai-app/
├── index.html                 # Main booking interface (authenticated)
├── auth.html                 # Login/Signup page
├── profile.html              # User profile management
├── reset-password.html        # Password reset page
├── api/
│   ├── auth/                 # Authentication endpoints
│   │   ├── login.php
│   │   ├── register.php
│   │   ├── logout.php
│   │   ├── me.php
│   │   ├── profile.php
│   │   ├── forgot-password.php
│   │   └── reset-password.php
│   ├── book-confirm.php       # Two-step booking request
│   ├── confirm-booking.php   # Booking confirmation
│   ├── seats.php
│   ├── book.php
│   ├── block.php
│   ├── cancel.php
│   └── my_bookings.php
├── includes/
│   ├── config.php            # Database & security config
│   ├── helpers.php           # Core business logic
│   └── email.php            # Email notification system
├── assets/
│   └── js/
│       ├── app.js           # Original demo version
│       └── auth-app.js     # Authenticated version
├── sql/
│   └── schema.sql          # Database schema & seed data
└── logs/                  # Email logs (created automatically)
```

---

## ✨ New Features

### 🔐 User Authentication
- **Registration**: User signup with email validation
- **Login**: Secure session-based authentication
- **Profile Management**: Update name and password
- **Password Reset**: Email-based password recovery

### 📧 Two-Step Booking Process
1. **Book Request**: User requests a seat
2. **Email Confirmation**: Confirmation link sent to email
3. **Final Confirmation**: User clicks link to confirm booking
4. **Booking Confirmed**: Seat is reserved and confirmation email sent

### 🛡️ Security Enhancements
- **CSRF Protection**: Token-based request validation
- **Rate Limiting**: Prevents abuse of registration and password reset
- **Session Security**: Secure session configuration
- **Password Hashing**: Modern password hashing with PHP's `password_hash()`

### 📧 Email Notifications
- **Booking Confirmation Required**: Email with confirmation link
- **Booking Confirmed**: Success notification
- **Password Reset**: Secure password reset links
- **Email Logging**: All emails logged to `logs/email.log`

---

## 🔒 Security Features

### Authentication Security
```php
// Secure session configuration
ini_set('session.cookie_httponly', 1);
ini_set('session.cookie_secure', 0); // Set to 1 in production
ini_set('session.use_strict_mode', 1);
```

### CSRF Protection
```php
// Generate token
$token = generateCSRFToken();

// Validate in API endpoints
if (!validateCSRFToken($token)) {
    jsonResponse(['error' => 'Invalid CSRF token'], 403);
}
```

### Rate Limiting
- **Registration**: Max 3 attempts per hour per IP
- **Password Reset**: Max 3 requests per hour per email
- **Booking Confirmations**: Auto-expire after 15 minutes

---

## 📧 Email Configuration

### Development (Demo Mode)
Emails are logged to `logs/email.log` by default:
```json
{
    "timestamp": "2025-01-15 10:30:00",
    "to": "user@example.com",
    "subject": "SmartSeat - Booking Confirmation Required",
    "message": "HTML email content..."
}
```

### Production Setup
Replace the `sendEmail()` function in `includes/email.php`:

```php
// Using PHPMailer example
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\SMTP;

function sendEmail(string $to, string $subject, string $message): bool {
    $mail = new PHPMailer(true);
    
    try {
        $mail->isSMTP();
        $mail->Host = 'smtp.gmail.com';
        $mail->SMTPAuth = true;
        $mail->Username = 'your-email@gmail.com';
        $mail->Password = 'your-app-password';
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port = 587;
        
        $mail->setFrom('noreply@smartseat.com', 'SmartSeat');
        $mail->addAddress($to);
        
        $mail->isHTML(true);
        $mail->Subject = $subject;
        $mail->Body = $message;
        
        $mail->send();
        return true;
    } catch (Exception $e) {
        error_log("Email failed: " . $e->getMessage());
        return false;
    }
}
```

---

## 🧪 Testing Guide

### 1. Basic Setup Test
```bash
# Test database connection
php -r "require_once 'includes/config.php'; $pdo = getDB(); echo 'DB OK';"
```

### 2. Authentication Test
1. Visit `auth.html`
2. Create a new account
3. Verify login works
4. Test password reset

### 3. Booking Flow Test
1. Login and go to `index.html`
2. Select a date and available seat
3. Click "Confirm Booking"
4. Check email log for confirmation link
5. Visit confirmation link
6. Verify booking is confirmed

### 4. API Testing
```bash
# Test authentication
curl -X POST http://localhost/api/auth/login.php \
  -H "Content-Type: application/json" \
  -d '{"email":"test@example.com","password":"password123"}'

# Test booking request
curl -X POST http://localhost/api/book-confirm.php \
  -H "Content-Type: application/json" \
  -H "X-CSRF-Token: your-token" \
  -d '{"employee_id":1,"seat_id":5,"date":"2025-01-20"}'
```

---

## 🔧 Troubleshooting

### Common Issues

#### 1. Database Connection Error
```bash
# Check MySQL service
sudo systemctl status mysql

# Test connection manually
mysql -h localhost -u username -p smart_seat_booking
```

#### 2. Session Issues
```bash
# Check session directory permissions
ls -la /var/lib/php/sessions/

# Fix permissions if needed
sudo chmod 755 /var/lib/php/sessions
sudo chown www-data:www-data /var/lib/php/sessions
```

#### 3. Email Not Working
```bash
# Check email logs
tail -f logs/email.log

# Check error logs
tail -f /var/log/apache2/error.log
```

#### 4. Permission Issues
```bash
# Set proper permissions
sudo chown -R www-data:www-data /path/to/wissen-ai-app
sudo chmod -R 755 /path/to/wissen-ai-app
sudo chmod -R 777 /path/to/wissen-ai-app/logs
```

### Debug Mode
Add this to `includes/config.php` for debugging:
```php
// Debug mode (remove in production)
ini_set('display_errors', 1);
error_reporting(E_ALL);
```

---

## 🚀 Production Deployment Checklist

### Security
- [ ] Set `session.cookie_secure = 1` (HTTPS required)
- [ ] Configure proper email service
- [ ] Remove demo tokens from API responses
- [ ] Set up SSL/TLS certificates
- [ ] Configure firewall rules
- [ ] Set up database backups

### Performance
- [ ] Enable PHP OPcache
- [ ] Configure database indexes
- [ ] Set up CDN for static assets
- [ ] Configure reverse proxy (Nginx)

### Monitoring
- [ ] Set up log rotation
- [ ] Configure error monitoring
- [ ] Set up uptime monitoring
- [ ] Database performance monitoring

---

## 📞 Support

For issues and questions:
1. Check the troubleshooting section above
2. Review error logs in `logs/` directory
3. Verify database connection and permissions
4. Test API endpoints manually

---

**© 2025 SmartSeat - Enhanced Workplace Booking System**
