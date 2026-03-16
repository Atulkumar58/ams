<?php
// Database Configuration
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'ams_db');

// Email Configuration (Use Gmail SMTP)
define('SMTP_HOST', 'smtp.gmail.com');
define('SMTP_PORT', 587);
define('SMTP_USER', 'your_email@gmail.com');  // Change this to your email
define('SMTP_PASS', 'your_app_password');      // Change this to your app password
define('SENDER_EMAIL', 'your_email@gmail.com');
define('SENDER_NAME', 'AMS System');

// Application Settings
define('APP_URL', 'http://localhost/ams/');
define('APP_NAME', 'Attendance Management System');
define('SESSION_TIMEOUT', 3600); // 1 hour

// Token Settings
define('TOKEN_EXPIRY', 3600); // 1 hour for email verification
define('RESET_TOKEN_EXPIRY', 1800); // 30 minutes for password reset

// Error Reporting
error_reporting(E_ALL);
ini_set('display_errors', 0); // Don't display errors to output
ini_set('log_errors', 1); // Log errors instead

// Session Configuration
session_start();
