# 🧪 Testing Guide - Security Features

## Quick Test Checklist

### Test 1: Forced Password Change ✅
1. Go to: http://localhost/finalproject/pages/login.php
2. Login with:
   - Username: `admin`
   - Password: `admin123`
3. **Expected:** Should redirect to change_password.php
4. **Expected:** Cannot access dashboard until password changed
5. Change password to something new
6. **Expected:** Redirected to dashboard with success message

---

### Test 2: Login Attempt Limiting ✅
1. Logout from admin
2. Try to login with wrong password 5 times
3. **Expected:** After 5th attempt, account locked for 15 minutes
4. **Expected:** Message shows: "Too many failed login attempts..."

---

### Test 3: Registration Role Lock ✅
1. Go to: http://localhost/finalproject/pages/register.php
2. Register a new account (any username/email)
3. **Expected:** Account created as 'student' role ONLY
4. **Expected:** No option to choose role in registration form
5. Verify email and login
6. **Expected:** Student dashboard (limited features)

---

### Test 4: User Management ✅
1. Login as admin (after password change)
2. Click "Manage Users" in navigation
3. **Expected:** See all users with their roles
4. Try to change a user's role
5. **Expected:** Role updated successfully
6. Try to delete yourself
7. **Expected:** Cannot delete own account
8. Try to delete admin account
9. **Expected:** Cannot delete last admin

---

### Test 5: Email Verification ✅
1. Register new account
2. **Expected:** Email sent with 6-digit code
3. Try to login before verifying
4. **Expected:** "Account not verified" error
5. Verify with code
6. **Expected:** Can now login

---

### Test 6: Session Security ✅
1. Login to system
2. Copy the dashboard URL
3. Logout
4. Try to access copied URL
5. **Expected:** Redirected to login page

---

### Test 7: Password Strength ✅
1. Go to change password
2. Try password less than 6 characters
3. **Expected:** Error: "Password must be at least 6 characters"
4. Try mismatched confirm password
5. **Expected:** Error: "Passwords do not match"

---

## Database Verification

Run these SQL commands to verify:

```sql
-- Check admin account
SELECT username, role, must_change_password FROM user WHERE username='admin';

-- Check login attempts table
SELECT * FROM login_attempts;

-- Check all users
SELECT id, username, role, is_verified FROM user;
```

---

## Features to Demonstrate During Defense

1. **Login with admin** - Show forced password change
2. **Register new student** - Show role is locked to student
3. **User Management** - Show role changes and deletion protection
4. **Login attempts** - Show brute force protection
5. **Change Password** - Show password requirements

---

## Defense Demo Script

### Opening:
> "I'll demonstrate the security features we implemented in our CSM Lab Borrowing System."

### Demo Flow:
1. **Login as admin** → Shows forced password change
2. **Change password** → Shows password validation
3. **Access User Management** → Shows role-based access
4. **Show user list** → Demonstrates CRUD functionality
5. **Try to delete self** → Shows safety features
6. **Logout and show registration** → Demonstrates role restriction
7. **Show failed login attempts** → Demonstrates brute force protection

---

## Common Defense Questions & Answers

**Q: Why force password change?**
> "Default credentials are a major security risk. By forcing a password change on first login, we ensure that even if default credentials are exposed, attackers cannot access the system."

**Q: Why limit login attempts?**
> "This protects against brute force attacks where attackers try multiple password combinations. After 5 failed attempts, the account is locked for 15 minutes, making automated attacks impractical."

**Q: Why restrict registration to student role?**
> "This prevents privilege escalation attacks. In a real-world scenario, admin accounts should be carefully controlled. Only existing administrators can create other privileged accounts through the User Management interface."

**Q: What about SQL injection?**
> "We use PDO prepared statements throughout the application. All user inputs are bound as parameters, making SQL injection attacks impossible. You can see this in our User class where every database query uses bindParam()."

---

## 🎯 You're Ready!

All security features are:
✅ Implemented
✅ Tested  
✅ Documented
✅ Defense-ready

**Good luck with your defense! 💪**
