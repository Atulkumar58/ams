# Attendance Management System

## Overview
A comprehensive web-based Attendance Management System built with HTML, CSS, JavaScript (Frontend), PHP (Backend), and MySQL (Database). The system allows faculties to manage courses, mark attendance, track defaulter students, and send automated alerts. Students can enroll in courses, view their attendance, and track their performance.

## Features

### Authentication
- ✅ User Registration with Email Verification
- ✅ Secure Login/Logout
- ✅ Forgot Password with Email Reset
- ✅ Role-based Access (Faculty & Student)
- ✅ Session Management

### Faculty Features
- ✅ Create, Read, Update, Delete (CRUD) Courses
- ✅ Create and Manage Attendance Sessions
- ✅ Mark Student Attendance Efficiently
- ✅ View Defaulter Students (Below Threshold)
- ✅ Send Automated Emails to Defaulter Students
- ✅ View Course Statistics
- ✅ Manage Course Enrollments
- ✅ View Student Attendance History

### Student Features
- ✅ Browse Available Courses
- ✅ Request to Join Courses
- ✅ View Enrolled Courses
- ✅ Track Attendance in Detail
- ✅ View Attendance Statistics (Graphical & Analytical)
- ✅ Check Enrollment Request Status
- ✅ View Attendance Percentage

### Email Features
- ✅ Email Verification on Registration
- ✅ Password Reset via Email
- ✅ Defaulter Alerts to Students
- ✅ Welcome Emails

## Project Structure

```
ams/
├── config/
│   ├── Database.php          # Database connection
│   └── config.php            # Configuration settings
├── classes/
│   ├── User.php              # User authentication & management
│   ├── Course.php            # Course management
│   └── Attendance.php        # Attendance tracking
├── api/
│   ├── auth.php              # Authentication endpoints
│   ├── courses.php           # Course endpoints
│   └── attendance.php        # Attendance endpoints
├── mailer/
│   └── Mailer.php            # Email sending functionality
├── public/
│   ├── css/
│   │   └── style.css         # All CSS styles
│   └── js/
│       ├── helpers.js        # Helper functions
│       └── dashboard.js      # Dashboard functionality
├── views/                    # (Reserved for templates)
├── uploads/                  # (Reserved for file uploads)
├── database.sql              # Database schema
├── index.html                # Landing page
├── login.html                # Login page
├── signup.html               # Registration page
├── forgot-password.html      # Password reset request
├── reset-password.html       # Password reset
├── verify-email.html         # Email verification
└── dashboard.html            # Main dashboard (Faculty & Student)
```

## Installation & Setup

### Prerequisites
- PHP 7.4+
- MySQL 5.7+
- XAMPP or any local server with PHP and MySQL

### Step 1: Clone/Download Project
```bash
# Copy the ams folder to your htdocs directory
cp -r ams c:\xampp\htdocs\
```

### Step 2: Create Database
1. Open phpMyAdmin (http://localhost/phpmyadmin)
2. Create a new database named `ams_db`
3. Import the database schema:
   - Go to SQL tab
   - Copy contents from `database.sql`
   - Execute the queries

Alternatively, run in terminal:
```bash
mysql -u root -p < database.sql
```

### Step 3: Configure Email (Important)
Edit `config/config.php`:

```php
define('SMTP_USER', 'your_email@gmail.com');      // Your Gmail
define('SMTP_PASS', 'your_app_password');         // Gmail App Password
define('SENDER_EMAIL', 'your_email@gmail.com');
```

To get Gmail App Password:
1. Enable 2-Factor Authentication on Gmail
2. Go to https://myaccount.google.com/apppasswords
3. Generate an app-specific password
4. Use this password in the config

### Step 4: Start Server
```bash
# If using XAMPP
xampp\apache_start.bat
xampp\mysql_start.bat
```

### Step 5: Access Application
Open browser and go to: `http://localhost/ams/`

## Usage Guide

### For Faculty

1. **Sign Up / Login**
   - Register as Faculty
   - Verify email
   - Login with credentials

2. **Create Course**
   - Click "Create Course"
   - Fill course details (code, name, threshold, etc.)
   - Submit

3. **Manage Enrollments**
   - View course details
   - Accept/Reject enrollment requests
   - See enrolled students

4. **Mark Attendance**
   - Go to Sessions under course
   - Create new session
   - Mark attendance for each student
   - Add remarks if needed

5. **Monitor Defaulters**
   - Click "View Defaulters"
   - See students below attendance threshold
   - Send automated alerts via email

### For Students

1. **Sign Up / Login**
   - Register as Student
   - Verify email
   - Login

2. **Browse Courses**
   - Go to "Browse Courses"
   - See all available courses by faculty
   - Click "Request Join"

3. **Track Attendance**
   - Go to "My Courses"
   - Click "View Attendance"
   - See graphical and analytical view
   - Check attendance percentage

## Database Schema

### Users Table
```sql
- id (Primary Key)
- name
- email (Unique)
- password (hashed)
- role (faculty/student)
- phone
- is_verified
- verification_token
- reset_token
- created_at
```

### Courses Table
```sql
- id (Primary Key)
- faculty_id (Foreign Key)
- course_code (Unique)
- course_name
- description
- credits
- max_students
- attendance_threshold
- created_at
```

### Sessions Table
```sql
- id (Primary Key)
- course_id (Foreign Key)
- session_date
- session_time
- description
- status (pending/completed)
```

### Attendance Table
```sql
- id (Primary Key)
- session_id (Foreign Key)
- student_id (Foreign Key)
- status (present/absent/leave)
- remarks
- marked_at
```

### Course Enrollments Table
```sql
- id (Primary Key)
- course_id (Foreign Key)
- student_id (Foreign Key)
- enrollment_status (pending/approved/rejected)
- enrolled_date
```

## API Endpoints

### Authentication
- `POST /api/auth.php?action=register` - Register user
- `POST /api/auth.php?action=login` - Login user
- `POST /api/auth.php?action=verify-email` - Verify email
- `POST /api/auth.php?action=forgot-password` - Request password reset
- `POST /api/auth.php?action=reset-password` - Reset password
- `GET /api/auth.php?action=get-profile` - Get user profile

### Courses
- `POST /api/courses.php?action=create` - Create course
- `GET /api/courses.php?action=get-my-courses` - Get faculty courses
- `GET /api/courses.php?action=get-all-courses` - Get all courses
- `GET /api/courses.php?action=get-course&id=X` - Get course details
- `POST /api/courses.php?action=update` - Update course
- `POST /api/courses.php?action=delete` - Delete course
- `GET /api/courses.php?action=get-students&id=X` - Get enrolled students
- `POST /api/courses.php?action=request-join` - Request to join course

### Attendance
- `POST /api/attendance.php?action=create-session` - Create session
- `GET /api/attendance.php?action=get-sessions&course_id=X` - Get sessions
- `POST /api/attendance.php?action=mark-attendance` - Mark attendance
- `GET /api/attendance.php?action=get-session-attendance&session_id=X` - Get session attendance
- `GET /api/attendance.php?action=get-my-attendance&course_id=X` - Get student attendance
- `GET /api/attendance.php?action=get-defaulters&course_id=X` - Get defaulter students
- `POST /api/attendance.php?action=send-defaulter-alerts` - Send defaulter emails

## Security Features

1. **Password Hashing**: bcrypt for secure password storage
2. **Email Verification**: Token-based email verification
3. **Session Management**: Server-side sessions
4. **SQL Injection Prevention**: Prepared statements
5. **CSRF Protection**: Ready for token implementation
6. **Role-based Access Control**: Faculty/Student separation

## Configuration

All settings can be modified in `config/config.php`:

```php
// Database
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'ams_db');

// Email
define('SMTP_HOST', 'smtp.gmail.com');
define('SMTP_PORT', 587);
define('SMTP_USER', '');
define('SMTP_PASS', '');

// Application
define('APP_URL', 'http://localhost/ams/');
define('SESSION_TIMEOUT', 3600);
```

## Troubleshooting

### Database Connection Error
- Check if MySQL is running
- Verify credentials in `config/Database.php`
- Ensure `ams_db` database exists

### Email Not Sending
- Check Gmail credentials and app password
- Enable "Less secure apps" (older Gmail accounts)
- Check PHP mail configuration

### Session Issues
- Clear browser cookies
- Ensure sessions directory has write permissions
- Check `php.ini` session settings

### Attendance Not Saving
- Verify JavaScript console for errors
- Check database permissions
- Ensure attendance table exists

## Customization

### Change Theme Colors
Edit `public/css/style.css`:
```css
/* Change primary gradient */
background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
```

### Add More User Roles
1. Modify users table enum
2. Update role selection in signup
3. Add corresponding dashboard page

### Modify Attendance Threshold
- Can be set per course during creation/edit
- Default is 75% (configurable)

## Future Enhancements

- [ ] SMS notifications
- [ ] QR Code-based attendance
- [ ] Biometric attendance marking
- [ ] Advanced reporting and analytics
- [ ] Bulk attendance import
- [ ] Mobile app
- [ ] Video conferencing integration
- [ ] Department management
- [ ] Performance analytics
- [ ] Excused absences workflow

## Support & Contribution

For issues or feature requests, please document:
1. Steps to reproduce
2. Expected behavior
3. Actual behavior
4. Browser/OS information

## License

This project is provided as-is for educational purposes.

## Credits

Built with:
- HTML5 for structure
- CSS3 for styling
- Vanilla JavaScript for frontend logic
- PHP for backend logic
- MySQL for data persistence

---

**Version**: 1.0.0  
**Last Updated**: March 2026  
**Status**: Production Ready
