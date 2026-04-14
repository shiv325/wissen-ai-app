# 🚀 How to Run SmartSeat Enhanced

A complete guide to get your enhanced seat booking system running.

---

## 📋 Prerequisites

### Required Software
- **XAMPP/WAMP/MAMP** (for local development) OR
- **PHP 8.0+** with required extensions
- **MySQL 8.0+** or **MariaDB 10.5+**
- **Web browser** (Chrome, Firefox, Safari, Edge)

### PHP Extensions Required
```bash
# Check if extensions are installed
php -m | grep -E "(pdo_mysql|json|mbstring|openssl)"
```

---

## 🗄️ Step 1: Database Setup

### Option A: Using XAMPP/WAMP
1. **Start Apache and MySQL** from XAMPP control panel
2. **Open phpMyAdmin** at `http://localhost/phpmyadmin`
3. **Create Database**:
   - Click "New" in left sidebar
   - Enter database name: `smart_seat_booking`
   - Click "Create"
4. **Import Schema**:
   - Click "Import" tab
   - Choose file: `sql/schema.sql`
   - Click "Go"

### Option B: Using MySQL Command Line
```bash
# Login to MySQL
mysql -u root -p

# Create database
CREATE DATABASE smart_seat_booking CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

# Import schema
USE smart_seat_booking;
SOURCE /path/to/wissen-ai-app/sql/schema.sql;

# Exit
EXIT;
```

---

## ⚙️ Step 2: Configure Database Connection

Edit the database configuration file:

Open `includes/config.php` and update these lines:
```php
define('DB_HOST', 'localhost');
define('DB_USER', 'root');        // Your MySQL username
define('DB_PASS', '');            // Your MySQL password
define('DB_NAME', 'smart_seat_booking');
```

**For other setups:**
- Use your MySQL credentials
- Ensure to database exists and user has permissions

---

## 🌐 Step 3: Start Web Server

### Using XAMPP
1. **Open XAMPP Control Panel**
2. **Start Apache** (click "Start" button)
3. **Verify Apache is running** (green indicator)
4. **Access your project** at: `http://localhost/wissen-ai-app/`

### Using WAMP
1. **Open WAMP Manager**
2. **Start Apache** and **MySQL**
3. **Access your project** at: `http://localhost/wissen-ai-app/`

### Using MAMP
1. **Open MAMP**
2. **Start Servers**
3. **Access your project** at: `http://localhost:8888/wissen-ai-app/`

### Using Built-in PHP Server
```bash
# Navigate to project directory
cd /path/to/wissen-ai-app

# Start PHP server
php -S localhost:8080

# Access at: http://localhost:8080
```

---

## 🚀 Step 4: Access the Application

### Main Pages
- **Login/Register**: `http://localhost/wissen-ai-app/auth.html`
- **Main Booking**: `http://localhost/wissen-ai-app/index.html`
- **Profile**: `http://localhost/wissen-ai-app/profile.html`
- **Password Reset**: `http://localhost/wissen-ai-app/reset-password.html`

### First Time Setup
1. **Go to auth.html** - Create a new account
2. **Fill registration form**:
   - Name: Your full name
   - Email: Your email address
   - Password: Minimum 8 characters
   - Batch: 1 or 2 (work schedule)
   - Squad: Optional (team number)
3. **Login** with your new account
4. **Start booking seats!**

---

## 🧪 Step 5: Test the System

### Test Authentication
1. **Register new user** 
2. **Login with credentials** 
3. **Update profile** 
4. **Test password reset** 
5. **Logout and login again** 

### Test Booking Flow
1. **Select a date** from calendar
2. **Browse available seats** by zone
3. **Click an available seat** (green )
4. **Confirm booking details** in modal
5. **Check email log** for confirmation link
6. **Visit confirmation link** to complete booking
7. **Verify booking appears** in "My Bookings"

### Check Email Logs
Emails are logged to `logs/email.log`:
```bash
# View recent emails
tail -f logs/email.log

# View all emails
cat logs/email.log
```

---

## 🔧 Common Issues & Solutions

### Database Connection Error
**Problem**: "Database connection failed"
**Solution**:
1. Check MySQL is running
2. Verify database credentials in `includes/config.php`
3. Ensure database `smart_seat_booking` exists

### Session Issues
**Problem**: Login doesn't persist
**Solution**:
1. Create `logs/` directory with write permissions
2. Check PHP session configuration
3. Clear browser cookies

### Email Not Working
**Problem**: No confirmation emails
**Solution**:
1. Check `logs/email.log` for errors
2. Verify `logs/` directory is writable
3. In production, configure SMTP settings

### 404 Errors
**Problem**: Pages not found
**Solution**:
1. Ensure Apache is running
2. Check project is in correct directory
3. Verify URL path is correct

### Permission Issues
**Problem**: File write errors
**Solution**:
```bash
# Set proper permissions (Linux/Mac)
sudo chown -R www-data:www-data /path/to/wissen-ai-app
sudo chmod -R 755 /path/to/wissen-ai-app
sudo chmod -R 777 /path/to/wissen-ai-app/logs

# For Windows, ensure IIS/Apache has write permissions to logs folder
```

---

## 📱 Quick Start Checklist

- [ ] Apache/MySQL services running
- [ ] Database `smart_seat_booking` created
- [ ] Schema imported from `sql/schema.sql`
- [ ] Database credentials configured in `includes/config.php`
- [ ] `logs/` directory exists and is writable
- [ ] Access `http://localhost/wissen-ai-app/auth.html`
- [ ] Create test account and login
- [ ] Test booking flow

---

## 🎯 You're Ready!

Once you complete these steps, you'll have a fully functional:

 **User Authentication System**  
 **Two-Step Booking Process**  
 **Email Notifications**  
 **Profile Management**  
 **Security Features**  
 **Modern UI/UX**

**Start using your enhanced SmartSeat system today!** 
