# 🤝 Student-Admin Interaction Flow

## Transaction Path: How Both Users Interact

```
┌─────────────────────────────────────────────────────────────┐
│                    STUDENT JOURNEY                           │
└─────────────────────────────────────────────────────────────┘

1. STUDENT REGISTERS & LOGS IN
   /public/register.php
          ↓
   /public/verify_email.php
          ↓
   /public/login.php
          ↓
   
2. STUDENT BROWSES EQUIPMENT
   /student/dashboard.php
          ↓
   /student/viewapparatus.php (shared database with admin)
          ↓

3. STUDENT SUBMITS BORROW REQUEST
   /student/borrowrequest.php 
          ↓
   (Data saved to database: borrow_request table)
          ↓
   Redirects to: /student/dashboard.php
          ↓
   Status: PENDING (waiting for admin approval)

┌─────────────────────────────────────────────────────────────┐
│                    ADMIN JOURNEY                             │
└─────────────────────────────────────────────────────────────┘

1. ADMIN LOGS IN
   /admin/login.php
          ↓
   (Must change password if first login)
          ↓

2. ADMIN VIEWS STUDENT REQUESTS
   /admin/dashboard.php (shows pending requests)
          ↓
   /admin/approvalborrow.php 
          ↓
   (Reads from: borrow_request table)
          ↓

3. ADMIN APPROVES/REJECTS REQUEST
   /admin/approvalborrow.php
          ↓
   Updates database: borrow_request.status = 'approved'/'rejected'
          ↓
   Also updates: apparatus.quantity (deducts borrowed items)
          ↓
   Redirects back to: /admin/approvalborrow.php

┌─────────────────────────────────────────────────────────────┐
│              INTERACTION: STUDENT VIEWS APPROVAL             │
└─────────────────────────────────────────────────────────────┘

Student checks dashboard:
   /student/dashboard.php
          ↓
   Shows: Request Status (Pending → Approved → Returned)
          ↓
   If Approved:
   Can print slip: /student/print_borrow_slip.php
          ↓
   Can view their own requests

┌─────────────────────────────────────────────────────────────┐
│              INTERACTION: RETURN & ADMIN MANAGEMENT          │
└─────────────────────────────────────────────────────────────┘

Admin returns process:
   /admin/returnprocess.php
          ↓
   Admin checks/marks item as returned
          ↓
   Updates database: borrow_request.status = 'returned'
                    apparatus.quantity (returns items)
          ↓
   /admin/viewreturns.php (shows all returns)
```

---

## 📊 Shared Database = Real Interaction

Both users access the **same database**:

```
┌──────────────────────────┐
│    MYSQL DATABASE        │
│   (csm_lab_db)           │
├──────────────────────────┤
│ user table               │ ← Both see all users
│ apparatus table          │ ← Both access equipment
│ borrow_request table     │ ← INTERACTION POINT
│ return_record table      │ ← INTERACTION POINT
└──────────────────────────┘
        ↑           ↑
        │           │
    /student/    /admin/
    scripts      scripts
```

---

## 🔄 Key Transaction Points

### Point 1: Borrow Request Submission
```
Student:
  /student/borrowrequest.php → Insert into borrow_request
                               (status = 'pending')

Admin:
  /admin/approvalborrow.php → Select from borrow_request
                              → Update status = 'approved'
                              → Update apparatus.quantity
```

### Point 2: Status Visibility
```
Student:
  /student/dashboard.php → SELECT borrow_request 
                          WHERE user_id = student
                          (sees their own requests with current status)

Admin:
  /admin/dashboard.php → SELECT COUNT(*) FROM borrow_request
  /admin/approvalborrow.php → SELECT * FROM borrow_request
                             WHERE status = 'pending'
                             (sees all pending requests to approve)
```

### Point 3: Return Processing
```
Student:
  /student/dashboard.php → See "Returned" status

Admin:
  /admin/returnprocess.php → Mark as returned
  /admin/viewreturns.php → View all returns & penalties
```

---

## ✅ File Organization for Interaction

```
Database Interaction Points:
├── /student/borrowrequest.php    ← Writes requests
├── /student/dashboard.php        ← Reads request status
├── /admin/approvalborrow.php     ← Reads & updates status
├── /admin/viewreturns.php        ← Reads returns
└── Database (shared)             ← Single source of truth
```

All paths updated for:
- ✅ Student to Admin data flow
- ✅ Admin to Student visibility
- ✅ Shared database access
- ✅ Correct redirects between folders

---

## 🎯 How Transactions Work

### Student's Side:
1. Submits borrow request → Database
2. Checks dashboard → Sees admin's approval
3. Can print slip → If approved
4. Checks for return status → From admin

### Admin's Side:
1. Sees pending requests → From student submissions
2. Approves/rejects → Updates status in database
3. Processes returns → Updates return status
4. Views all statistics → System-wide data

### Communication:
**Database = Communication Channel**
- Student writes → Admin reads
- Admin updates → Student sees
- Both access same apparatus table
- Transactions are real-time

---

## ✨ Result

**Both users can now:**
✅ Interact through the system
✅ See each other's actions (student sees approval, admin sees requests)
✅ Work with shared data (equipment, requests, returns)
✅ Have separate folders (cleaner organization)
✅ Access in proper paths (no broken links)

**System Status:** 🟢 **READY FOR STUDENT-ADMIN TRANSACTIONS**
