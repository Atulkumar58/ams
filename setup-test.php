<?php
echo "=== AMS SETUP TEST ===\n\n";

// Test 1: Configuration File
echo "1. Testing Configuration File...\n";
if (file_exists('config/config.php')) {
    require 'config/config.php';
    echo "✓ config.php loaded\n";
    echo "  - Database: " . DB_NAME . "\n";
    echo "  - Host: " . DB_HOST . "\n";
    echo "  - SMTP User: " . (SMTP_USER !== 'your_email@gmail.com' ? '✓ Configured' : '✗ NOT CONFIGURED') . "\n";
} else {
    echo "✗ config.php not found\n";
}

// Test 2: Database Connection
echo "\n2. Testing Database Connection...\n";
require 'config/Database.php';
$db = new Database();
$conn = $db->connect();
if ($conn) {
    echo "✓ Database connected\n";
    
    // Check if users table exists
    $result = $conn->query("SHOW TABLES LIKE 'users'");
    if ($result && $result->num_rows > 0) {
        echo "✓ Users table exists\n";
    } else {
        echo "✗ Users table NOT found - Database not initialized\n";
        echo "  ACTION REQUIRED: Import database.sql into MySQL\n";
    }
} else {
    echo "✗ Database connection failed\n";
    echo "  ERROR: " . $conn->connect_error . "\n";
}

// Test 3: Required Classes
echo "\n3. Testing Required Classes...\n";
$files = [
    'classes/User.php',
    'classes/Course.php',
    'classes/Attendance.php',
    'mailer/Mailer.php'
];

foreach ($files as $file) {
    if (file_exists($file)) {
        echo "✓ $file exists\n";
    } else {
        echo "✗ $file NOT found\n";
    }
}

// Test 4: API Endpoints
echo "\n4. Testing API Endpoints...\n";
$endpoints = [
    'api/auth.php',
    'api/courses.php',
    'api/attendance.php'
];

foreach ($endpoints as $endpoint) {
    if (file_exists($endpoint)) {
        echo "✓ $endpoint exists\n";
    } else {
        echo "✗ $endpoint NOT found\n";
    }
}

// Test 5: Frontend Files
echo "\n5. Testing Frontend Files...\n";
$pages = [
    'index.html',
    'login.html',
    'signup.html',
    'dashboard.html'
];

foreach ($pages as $page) {
    if (file_exists($page)) {
        echo "✓ $page exists\n";
    } else {
        echo "✗ $page NOT found\n";
    }
}

echo "\n=== SETUP TEST COMPLETE ===\n";
echo "\nCRITICAL STEPS REQUIRED:\n";
echo "1. Import database.sql into MySQL (create the database)\n";
echo "2. Configure email in config/config.php (SMTP_USER and SMTP_PASS)\n";
echo "3. Then try signup again\n";
?>
