# 🎯 DEFENSE QUICK REFERENCE GUIDE

## File Structure at a Glance
```
finalproject/
├── /public/          ← Public access (no login)
├── /student/         ← Student features (login required)
├── /admin/           ← Admin features (admin login required)
├── /classes/         ← All business logic (unchanged)
├── /config/          ← Configuration files (email_config.php)
├── /vendor/          ← PHPMailer and dependencies
├── database.php      ← Database connection (uses .env)
├── database_setup.sql ← Create tables script
└── .env.example      ← Copy to .env and fill credentials
```

---

## Key Files to Mention in Defense

### 1. Security Features
**File:** `/database.php` (lines 14-18)
- Shows environment variable loading for secure credentials
- Demonstrates PDO prepared statements usage

**File:** `/public/register.php` (lines 50+)
- Shows bcrypt password hashing
- Demonstrates email verification

**File:** `/admin/approvalborrow.php` (lines 25+)
- Shows approval process with apparatus quantity update
- Demonstrates role-based access control

### 2. User Interaction
**File:** `/student/borrowrequest.php` (lines 18-50)
- Shows student submitting request (INSERT to database)

**File:** `/admin/approvalborrow.php` (lines 23-50)
- Shows admin reading and approving requests
- Updates apparatus quantity and borrow_request status

**File:** `/student/dashboard.php` (lines 40+)
- Shows student viewing their request status in real-time

---

## One-Minute Demo Script for Defense

### Demo Scenario: Student Borrows Equipment

**STEP 1 - Student Registration (2 minutes)**
```
1. Navigate to: http://localhost/finalproject/public/login.php
2. Click "Register here"
3. Fill student registration form:
   - Name: Test Student
   - Email: teststudent@test.com (can be any email)
   - Password: TestPass123!
   - Role: Student (already selected)
4. Click "Register"
5. Mention: "Email sent for verification (in development, auto-verified)"
6. Login with credentials
```

**STEP 2 - View Available Equipment (1 minute)**
```
1. Click "View Equipment" or go to: 
   /finalproject/student/viewapparatus.php
2. Show the equipment list from database
3. Mention: "This is real-time inventory from MySQL"
```

**STEP 3 - Submit Borrow Request (1 minute)**
```
1. Click "Borrow" on any equipment
2. Fill form: Quantity, Borrow Date, Return Date, Purpose
3. Click "Submit Request"
4. Show confirmation: "Request submitted, awaiting admin approval"
```

**STEP 4 - Admin Approves (2 minutes)**
```
1. Open new browser tab
2. Navigate to: http://localhost/finalproject/admin/login.php
3. Login as admin (default: username/password from database_setup.sql)
4. Go to "Approve Borrow Requests"
5. Find student's request
6. Click "Approve"
7. Show: Apparatus quantity decreased by borrowed amount
         Request status changed to "approved"
```

**STEP 5 - Student Sees Approval (1 minute)**
```
1. Go back to student tab
2. Click "Dashboard"
3. Show: Request now displays "approved"
4. Mention: Both users interact through shared database
```

**TALKING POINTS:**
- "Student and admin interact through the same MySQL database"
- "Request status is stored in borrow_request table"
- "Inventory updates in real-time in apparatus table"
- "All credentials stored in .env (not hardcoded)"
- "Using bcrypt hashing and PDO prepared statements for security"

---

## Defense Q&A Preparation

### Q: "How do you prevent SQL injection?"
**A:** "We use PDO prepared statements with parameter binding in all database queries. See `/admin/approvalborrow.php` line 25 - we use placeholders (?:) instead of concatenating user input."

### Q: "Where are the database credentials?"
**A:** "Credentials are stored in `.env` file which is NOT committed to git (see `.gitignore`). The `database.php` loads them using `getenv()` with fallbacks. This prevents accidental exposure of sensitive data."

### Q: "How do students and admins interact?"
**A:** "They interact through the MySQL database. Students write to `borrow_request` table in `/student/borrowrequest.php`. Admins read from the same table in `/admin/approvalborrow.php` and update the status and apparatus inventory. The database is the communication channel."

### Q: "What prevents unauthorized access?"
**A:** "We have role-based access control. Admin files check `$_SESSION['role']` and redirect non-admins. Student files check if user is logged in. `/public/` is accessible without login (registration only)."

### Q: "Why three folders?"
**A:** "For security and maintainability:
- `/public/` = Public pages (login, register) - no credentials required
- `/student/` = Student features (only students can access)
- `/admin/` = Admin features (only admins/staff can access)
This prevents accidental exposure of admin functions to students."

### Q: "How do you verify admin identity?"
**A:** "Admins have separate login at `/admin/login.php`. The role is stored in database as 'admin' or 'staff'. When they login, we check both the password AND the role. Students trying to access `/admin/` are redirected to `/public/login.php`."

### Q: "What happens when admin approves a request?"
**A:** 
1. Admin views pending requests from `borrow_request` table
2. Admin clicks "Approve"
3. System deducts quantity from `apparatus` table
4. System updates `borrow_request` status to 'approved'
5. Student immediately sees updated status in their dashboard

### Q: "How is password security handled?"
**A:** "We use `password_hash()` with bcrypt (PHP's default algorithm) to hash passwords. When user logs in, we verify with `password_verify()`. Passwords are NEVER stored in plain text."

---

## Most Important Files to Review

1. **`database.php`** - Shows environment variable usage for credentials
2. **`/public/login.php`** - Shows authentication and role-based redirect
3. **`/student/borrowrequest.php`** - Shows student submitting data
4. **`/admin/approvalborrow.php`** - Shows admin processing and database updates
5. **`/student/dashboard.php`** - Shows real-time status visibility

These 5 files tell the complete story of secure, interactive system.

---

## Talking Points Summary

✅ "This system demonstrates:"
1. **Secure Architecture** - Separate folders, environment variables for credentials
2. **Authentication** - Dual login system (student vs admin)
3. **Authorization** - Role-based access control
4. **Data Security** - bcrypt hashing, PDO prepared statements, no SQL injection
5. **Real Interaction** - Students and admins interact through shared database
6. **Professional Code** - Class-based structure, proper error handling
7. **Best Practices** - .env for secrets, .gitignore to prevent commits, session management

---

## If Something Goes Wrong During Demo

| Problem | Solution |
|---------|----------|
| Database connection fails | Check `.env` file - make sure DB credentials are correct |
| Can't login as admin | Run `database_setup.sql` to create default admin account |
| Student can't borrow equipment | Check that apparatus quantity > 0 and status = 'Available' |
| Admin doesn't see pending request | Refresh page - or check `borrow_request` table in phpMyAdmin |
| Paths are broken (404) | Verify all `/public/`, `/student/`, `/admin/` folders exist |
| Email verification fails | In development, it's auto-verified. Check `email_config.php` for settings |

---

## Defense Checklist

- [ ] Open `/public/login.php` - show login form
- [ ] Show student registration form
- [ ] Show equipment list from database
- [ ] Show student submitting borrow request
- [ ] Show admin approving request
- [ ] Show apparatus quantity decreased
- [ ] Show student seeing "approved" status
- [ ] Explain security features (bcrypt, PDO, .env)
- [ ] Explain folder structure and why separate
- [ ] Explain student-admin interaction through database

---

**Remember:** The key is showing that students and admins interact through the **shared database**, and that the system is **secure with environment variables** and **professional architecture**.

Good luck! 🎉
