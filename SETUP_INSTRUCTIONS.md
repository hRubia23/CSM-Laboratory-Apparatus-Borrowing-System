# CSM Lab Borrowing System - Setup Instructions

## 🚨 Database Recovery Guide

### Step 1: Reinstall XAMPP
1. Download XAMPP from: https://www.apachefriends.org
2. Install to: `C:\xampp_new\` (same location as before)
3. During installation, select: Apache, MySQL, PHP, phpMyAdmin

### Step 2: Start Services
1. Open XAMPP Control Panel
2. Click **Start** for **Apache**
3. Click **Start** for **MySQL**

### Step 3: Setup Database
1. Open your browser
2. Go to: `http://localhost/phpmyadmin`
3. Click **Import** tab
4. Click **Choose File**
5. Select: `database_setup.sql` from this project folder
6. Click **Go** button at the bottom
7. Wait for "Import has been successfully finished" message

### Step 4: Test Your Application
1. Go to: `http://localhost/finalproject/pages/login.php`
2. Login with:
   - **Username:** `admin`
   - **Password:** `admin123`
3. ⚠️ **IMPORTANT:** Change the admin password immediately!

### Step 5: Create Your Own Account
1. Click "Register" on login page
2. Fill in your details
3. Check your email for verification code
4. Verify your account
5. Login and start using the system

## 📦 What's Included in database_setup.sql

✅ Complete database structure (csm_lab_db)
✅ All 4 tables (user, apparatus, borrow_request, return_record)
✅ Default admin account (username: admin, password: admin123)
✅ 10 sample laboratory equipment items

## 🔒 Security Reminders

1. **Change admin password** immediately after first login
2. Update email credentials in `config/email_config.php`
3. Never share your database credentials

## 📝 Default Database Credentials

- **Host:** localhost
- **Database:** csm_lab_db
- **Username:** root
- **Password:** (empty/blank)

These are set in `database.php` file.

## ⚠️ Troubleshooting

### MySQL Won't Start
- Port 3306 might be in use
- Check Windows Services for other MySQL instances
- In XAMPP, click "Config" → "my.ini" and change port if needed

### Can't Access phpMyAdmin
- Make sure Apache is running
- Try: `http://127.0.0.1/phpmyadmin`
- Clear browser cache

### Email Verification Not Working
- Update SMTP credentials in `config/email_config.php`
- Or manually verify users in database:
  ```sql
  UPDATE user SET is_verified = 1 WHERE username = 'your_username';
  ```

## 💾 Backup Your Database (IMPORTANT!)

To prevent future data loss:

1. Go to phpMyAdmin
2. Click on `csm_lab_db` database
3. Click **Export** tab
4. Click **Go**
5. Save the .sql file in a safe location
6. **Do this regularly!**

## 🎯 Next Steps

After setup is complete:
1. Test all features (login, register, borrow, return)
2. Add more laboratory equipment
3. Create user accounts for students/teachers
4. Setup email verification
5. Customize the system for your needs

## 📞 Need Help?

If you encounter any issues:
- Check that XAMPP services are running
- Verify database connection in `database.php`
- Check PHP error logs in `C:\xampp_new\apache\logs\error.log`

---
**Created:** December 13, 2025  
**Version:** 1.0  
**Project:** CSM Laboratory Apparatus Borrowing System
