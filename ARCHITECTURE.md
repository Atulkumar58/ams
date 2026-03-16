ATTENDANCE MANAGEMENT SYSTEM
Architecture & Design Documentation
=====================================

SYSTEM ARCHITECTURE
===================

┌─────────────────────────────────────────────────────────────┐
│                     CLIENT LAYER (Browser)                  │
│  ┌──────────────┐  ┌──────────────┐  ┌──────────────┐     │
│  │  HTML Pages  │  │  CSS Styles  │  │ JavaScript   │     │
│  │              │  │              │  │  Functions   │     │
│  └──────────────┘  └──────────────┘  └──────────────┘     │
│                                                              │
│  Pages: login.html, signup.html, dashboard.html, etc.      │
│  Styling: public/css/style.css (responsive design)         │
│  Logic: public/js/helpers.js, dashboard.js                 │
└─────────────────────────────────────────────────────────────┘
                            │
                    AJAX/HTTP Requests
                            │
┌─────────────────────────────────────────────────────────────┐
│                   API LAYER (PHP)                           │
│  ┌──────────────┐  ┌──────────────┐  ┌──────────────┐     │
│  │ auth.php     │  │ courses.php   │  │attendance.php│     │
│  │              │  │               │  │              │     │
│  │• register    │  │• create       │  │• create      │     │
│  │• login       │  │• read         │  │  session     │     │
│  │• verify      │  │• update       │  │• mark        │     │
│  │• reset pwd   │  │• delete       │  │• view        │     │
│  │• get profile │  │• request join │  │• defaulters  │     │
│  └──────────────┘  └──────────────┘  └──────────────┘     │
└─────────────────────────────────────────────────────────────┘
                            │
                       Classes Layer
                            │
┌─────────────────────────────────────────────────────────────┐
│              BUSINESS LOGIC LAYER (PHP Classes)             │
│  ┌──────────────┐  ┌──────────────┐  ┌──────────────┐     │
│  │ User.php     │  │ Course.php    │  │Attendance.   │     │
│  │              │  │               │  │php           │     │
│  │• register    │  │• createCourse │  │• createSess  │     │
│  │• login       │  │• updateCourse │  │• markAttend  │     │
│  │• verify      │  │• deleteCourse │  │• getAttend   │     │
│  │• resetPwd    │  │• getStudents  │  │• getDefault  │     │
│  └──────────────┘  └──────────────┘  └──────────────┘     │
└─────────────────────────────────────────────────────────────┘
                            │
                       Database Layer
                            │
┌─────────────────────────────────────────────────────────────┐
│              DATA LAYER (MySQL Database)                    │
│  ┌──────────┐  ┌──────────┐  ┌──────────┐  ┌──────────┐   │
│  │ users    │  │ courses  │  │sessions  │  │attendance│   │
│  │          │  │          │  │          │  │          │   │
│  │id (PK)   │  │id (PK)   │  │id (PK)   │  │id (PK)   │   │
│  │email     │  │f_id (FK) │  │c_id (FK) │  │s_id (FK) │   │
│  │password  │  │code      │  │date      │  │s_id (FK) │   │
│  │role      │  │name      │  │time      │  │status    │   │
│  │verified  │  │threshold │  │status    │  │remarks   │   │
│  └──────────┘  └──────────┘  └──────────┘  └──────────┘   │
│                                                              │
│  ┌────────────────────┐                                    │
│  │ course_enrollments │  ┌──────────────┐                │
│  │                    │  │ email_logs   │                │
│  │id (PK)             │  │              │                │
│  │c_id (FK)           │  │id (PK)       │                │
│  │s_id (FK)           │  │recipient_id  │                │
│  │status              │  │type          │                │
│  └────────────────────┘  │status        │                │
│                          └──────────────┘                │
└─────────────────────────────────────────────────────────────┘

SYSTEM FLOW DIAGRAMS
====================

1. USER REGISTRATION FLOW
   ├─ User fills registration form
   ├─ Frontend validates input
   ├─ API: POST /api/auth.php?action=register
   ├─ Server: User class validates & hashes password
   ├─ Database: Insert user with verification token
   ├─ Server: Generate verification link
   ├─ Email: Send verification email via Mailer
   ├─ User clicks link in email
   ├─ API: POST /api/auth.php?action=verify-email
   ├─ Database: Mark user as verified
   ├─ User logs in with credentials
   └─ Session created for user

2. FACULTY COURSE CREATION FLOW
   ├─ Faculty logs in
   ├─ Dashboard loads my courses
   ├─ Clicks "+ New Course"
   ├─ Form modal opens
   ├─ Faculty fills course details
   ├─ Frontend validates input
   ├─ API: POST /api/courses.php?action=create
   ├─ Server: Course class creates record
   ├─ Database: Insert course with faculty_id
   ├─ Frontend: Course appears in list
   └─ Faculty can now manage this course

3. STUDENT ENROLLMENT FLOW
   ├─ Student logs in
   ├─ Clicks "Browse Courses"
   ├─ API: GET /api/courses.php?action=get-all-courses
   ├─ Frontend: Display all available courses
   ├─ Student clicks "Request Join"
   ├─ API: POST /api/courses.php?action=request-join
   ├─ Database: Create enrollment with status "pending"
   ├─ Faculty sees enrollment request
   ├─ Faculty clicks "Approve"
   ├─ API: POST /api/courses.php?action=approve-enrollment
   ├─ Database: Update enrollment status to "approved"
   ├─ Student sees in "My Courses"
   └─ Faculty can now mark student attendance

4. ATTENDANCE MARKING FLOW
   ├─ Faculty creates session
   ├─ API: POST /api/attendance.php?action=create-session
   ├─ Database: Insert session record
   ├─ Faculty clicks "Mark Attendance"
   ├─ System loads enrolled students
   ├─ Faculty selects status for each student
   ├─ For each student:
   │  ├─ API: POST /api/attendance.php?action=mark-attendance
   │  └─ Database: Insert/Update attendance record
   ├─ Faculty completes session
   ├─ Session status marked as "completed"
   ├─ Attendance visible to student
   └─ System calculates percentage

5. DEFAULTER NOTIFICATION FLOW
   ├─ Faculty views course defaulters
   ├─ API: GET /api/attendance.php?action=get-defaulters
   ├─ Server: Calculates attendance % for all students
   ├─ Server: Filters students below threshold
   ├─ Frontend: Displays defaulter list
   ├─ Faculty clicks "Send Alerts"
   ├─ For each defaulter:
   │  ├─ API: POST /api/attendance.php?action=send-defaulter-alerts
   │  ├─ Server calls Mailer class
   │  ├─ Email with attendance warning sent
   │  └─ Email log recorded
   └─ Faculty notified of emails sent

USER ROLES & PERMISSIONS
========================

FACULTY PERMISSIONS:
├─ Courses
│  ├─ Create courses ✓
│  ├─ View my courses ✓
│  ├─ Edit course details ✓
│  ├─ Delete courses ✓
│  └─ View enrolled students ✓
├─ Sessions
│  ├─ Create sessions ✓
│  ├─ View session list ✓
│  ├─ Mark attendance ✓
│  ├─ Complete sessions ✓
│  └─ Delete sessions ✓
├─ Enrollments
│  ├─ View enrollment requests ✓
│  ├─ Approve enrollments ✓
│  └─ Reject enrollments ✓
├─ Attendance
│  ├─ View attendance records ✓
│  ├─ See defaulter students ✓
│  ├─ Send alert emails ✓
│  └─ View statistics ✓
└─ Account
   ├─ View profile ✓
   ├─ Update profile ✓
   ├─ Change password ✓
   └─ Logout ✓

STUDENT PERMISSIONS:
├─ Courses
│  ├─ Browse all courses ✓
│  ├─ Request to join ✓
│  ├─ View enrolled courses ✓
│  └─ View course details ✓
├─ Attendance
│  ├─ View my attendance ✓
│  ├─ See percentage ✓
│  ├─ View session history ✓
│  └─ See analytics ✓
├─ Enrollments
│  └─ View request status ✓
└─ Account
   ├─ View profile ✓
   ├─ Update profile ✓
   ├─ Change password ✓
   └─ Logout ✓

CANNOT ACCESS:
├─ Other users' data ✗
├─ Create courses ✗
├─ Mark attendance ✗
├─ Approve enrollments ✗
├─ Send alerts ✗
└─ Admin functions ✗

DATA FLOW & VALIDATION
======================

INPUT VALIDATION LAYERS:
1. Frontend (JavaScript)
   ├─ Email format
   ├─ Password length
   ├─ Required fields
   └─ Date/time format

2. Backend (PHP)
   ├─ Input type checking
   ├─ String sanitization
   ├─ Length validation
   ├─ Format validation
   └─ Business rule validation

3. Database (MySQL)
   ├─ Unique constraints
   ├─ Foreign key constraints
   ├─ NOT NULL constraints
   ├─ Type validation
   └─ Enum validation

SECURITY FLOW:
1. Password Storage
   ├─ User enters password
   ├─ PHP: bcrypt hashing applied
   ├─ Database: Hash stored (not plaintext)
   ├─ Login: Hash compared not plaintext
   └─ Never send plaintext password

2. Session Management
   ├─ User logs in successfully
   ├─ Server: Create session
   ├─ Server: Store user_id in $_SESSION
   ├─ Server: Set session timeout
   ├─ Client: Session cookie created
   ├─ Each request: Verify session exists
   └─ Logout: Destroy session

3. Email Verification
   ├─ User registers
   ├─ Server: Generate random token
   ├─ Database: Store token + expiry
   ├─ Email: Send verification link
   ├─ User clicks link
   ├─ Server: Verify token + expiry
   └─ Mark user verified in database

4. SQL Injection Prevention
   ├─ All queries use prepared statements
   ├─ User input never directly in SQL
   ├─ Placeholders (?) used for values
   ├─ bind_param() binds typed values
   └─ Prevents SQL injection attacks

ARCHITECTURE PATTERNS
====================

1. MVC-like Architecture
   Model (Classes):
   ├─ User.php - User data & methods
   ├─ Course.php - Course data & methods
   └─ Attendance.php - Attendance data & methods

   View (HTML):
   ├─ login.html - Login interface
   ├─ dashboard.html - Dashboard interface
   └─ Other HTML pages

   Controller (API):
   ├─ auth.php - Route auth requests
   ├─ courses.php - Route course requests
   └─ attendance.php - Route attendance requests

2. Separation of Concerns
   ├─ Database layer (Database.php)
   ├─ Business logic (Classes/)
   ├─ API layer (api/)
   ├─ Presentation (HTML/CSS)
   └─ Client-side logic (JavaScript)

3. Request/Response Pattern
   Client Request:
   ├─ Method: POST/GET
   ├─ URL: ../api/endpoint.php?action=xyz
   ├─ Headers: Content-Type: application/json
   └─ Body: JSON data

   Server Response:
   ├─ Status: success/failure
   ├─ Data: JSON object
   ├─ Message: Human readable text
   └─ Additional fields as needed

PERFORMANCE OPTIMIZATION
=======================

Database:
├─ Indexes on foreign keys
├─ Indexes on search fields
├─ Efficient queries
└─ Prepared statements

Frontend:
├─ Minimize CSS/JS files
├─ Cache static assets
├─ Lazy load if needed
└─ Optimize images

Server:
├─ Connection pooling ready
├─ Efficient queries
├─ No N+1 query problems
└─ Session storage optimized

SCALABILITY CONSIDERATIONS
==========================

Current Setup (Single Server):
├─ Suitable for: Small to medium institutions
├─ Max users: ~5000 concurrent
├─ Max courses: ~1000
├─ Max sessions: ~50,000

Improvements for Scale:
├─ Database Replication
├─ Caching layer (Redis)
├─ Load balancing
├─ Database optimization
├─ Queue system for emails
└─ Cloud deployment options

DEPLOYMENT ARCHITECTURE
=======================

Local Development:
├─ XAMPP (Apache + MySQL + PHP)
├─ Single machine setup
├─ File-based database
└─ Direct file access

Small Business Deployment:
├─ Shared hosting
├─ cPanel/Plesk dashboard
├─ MySQL database
├─ PHP 7.4+
└─ SSL certificate

Enterprise Deployment:
├─ Cloud platform (AWS/Azure/GCP)
├─ Dedicated server
├─ Managed database
├─ Load balancer
├─ CDN for static files
├─ Automated backups
└─ High availability setup

MONITORING & MAINTENANCE
======================

Monitoring:
├─ Error logs
├─ Email delivery logs
├─ Database query logs
├─ User activity logs
└─ System performance metrics

Regular Maintenance:
├─ Database backups (daily)
├─ Log rotation
├─ Unused data cleanup
├─ Security patches
├─ Performance tuning
└─ User feedback review

FUTURE ENHANCEMENTS
==================

Short Term (1-2 months):
├─ Export attendance to Excel
├─ Bulk attendance upload
├─ Attendance by calendar view
├─ Advanced reporting
└─ Custom attendance threshold per student

Medium Term (3-6 months):
├─ Mobile app (React Native/Flutter)
├─ QR code attendance
├─ REST API v2
├─ WebSocket for real-time updates
└─ Advanced analytics dashboard

Long Term (6-12 months):
├─ Biometric attendance integration
├─ AI-based attendance prediction
├─ Learning management system integration
├─ Video conferencing integration
├─ Blockchain for certificates
└─ Multi-language support

TECHNICAL STACK SUMMARY
=======================

Frontend:
├─ HTML5
├─ CSS3 (Flexbox, Grid)
├─ Vanilla JavaScript (ES6+)
└─ No external dependencies (lightweight)

Backend:
├─ PHP 7.4+ (Object-Oriented)
├─ MySQL 5.7+ (Relational Database)
├─ SMTP (Email)
└─ Sessions (Authentication)

Development:
├─ Code Editor: VS Code
├─ Version Control: Git
├─ Package Manager: Composer (optional)
└─ Testing: Manual/Automated

Deployment:
├─ Server: Apache 2.4+
├─ Runtime: PHP 7.4+
├─ Database: MySQL 5.7+
└─ Storage: 100MB+ disk space

API SPECIFICATION
=================

Base URL: http://localhost/ams/api/

Authentication Endpoints:
POST /auth.php?action=register
POST /auth.php?action=login
POST /auth.php?action=verify-email
POST /auth.php?action=forgot-password
POST /auth.php?action=reset-password
GET /auth.php?action=get-profile

Course Endpoints:
POST /courses.php?action=create (Faculty)
GET /courses.php?action=get-my-courses (Faculty)
GET /courses.php?action=get-all-courses
GET /courses.php?action=get-course?id=X
POST /courses.php?action=update (Faculty)
POST /courses.php?action=delete (Faculty)
GET /courses.php?action=get-students?id=X (Faculty)
GET /courses.php?action=get-enrollment-requests?id=X (Faculty)
POST /courses.php?action=approve-enrollment (Faculty)
POST /courses.php?action=reject-enrollment (Faculty)
POST /courses.php?action=request-join (Student)
GET /courses.php?action=get-my-enrolled-courses (Student)
GET /courses.php?action=get-enrollment-status (Student)

Attendance Endpoints:
POST /attendance.php?action=create-session (Faculty)
GET /attendance.php?action=get-sessions?course_id=X
GET /attendance.php?action=get-session?id=X
POST /attendance.php?action=mark-attendance (Faculty)
GET /attendance.php?action=get-session-attendance?session_id=X (Faculty)
GET /attendance.php?action=get-my-attendance?course_id=X (Student)
GET /attendance.php?action=get-attendance-stats?course_id=X (Student)
GET /attendance.php?action=get-defaulters?course_id=X (Faculty)
POST /attendance.php?action=send-defaulter-alerts (Faculty)
GET /attendance.php?action=get-course-stats?course_id=X (Faculty)
POST /attendance.php?action=complete-session (Faculty)
POST /attendance.php?action=delete-session (Faculty)

All endpoints return JSON:
{
    "success": true/false,
    "message": "Human readable message",
    "data": { /* endpoint specific data */ }
}

---

This architecture ensures:
✓ Scalability
✓ Maintainability
✓ Security
✓ Performance
✓ User Experience
✓ Data Integrity
