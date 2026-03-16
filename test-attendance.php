<?php
// Test attendance system
session_start();

// Simulate a faculty session
$_SESSION['user_id'] = 1;
$_SESSION['user_role'] = 'faculty';

require 'config/config.php';
require 'config/Database.php';
require 'classes/Attendance.php';

echo "=== ATTENDANCE SYSTEM DIAGNOSTIC ===\n\n";

try {
    // Test 1: Database Connection
    echo "1. Testing Database Connection...\n";
    $db = new Database();
    $conn = $db->connect();
    if ($conn) {
        echo "   ✓ Database connected successfully\n\n";
    }

    // Test 2: Check if sessions table exists
    echo "2. Checking sessions table...\n";
    $result = $conn->query("SHOW TABLES LIKE 'sessions'");
    if ($result && $result->num_rows > 0) {
        echo "   ✓ Sessions table exists\n";
    } else {
        echo "   ✗ Sessions table NOT found\n";
    }

    // Test 3: Check if attendance table exists
    echo "3. Checking attendance table...\n";
    $result = $conn->query("SHOW TABLES LIKE 'attendance'");
    if ($result && $result->num_rows > 0) {
        echo "   ✓ Attendance table exists\n";
    } else {
        echo "   ✗ Attendance table NOT found\n";
    }

    // Test 4: Check sessions table structure
    echo "4. Sessions table structure:\n";
    $result = $conn->query("DESCRIBE sessions");
    if ($result) {
        while ($row = $result->fetch_assoc()) {
            echo "   - " . $row['Field'] . " (" . $row['Type'] . ")\n";
        }
    } else {
        echo "   ✗ Could not describe table: " . $conn->error . "\n";
    }

    echo "\n5. Attendance table structure:\n";
    $result = $conn->query("DESCRIBE attendance");
    if ($result) {
        while ($row = $result->fetch_assoc()) {
            echo "   - " . $row['Field'] . " (" . $row['Type'] . ")\n";
        }
    } else {
        echo "   ✗ Could not describe table: " . $conn->error . "\n";
    }

    // Test 6: Test Attendance class
    echo "\n6. Testing Attendance class instantiation...\n";
    $attendance = new Attendance();
    echo "   ✓ Attendance class created successfully\n";

    // Test 7: Try to get sessions for course 1
    echo "\n7. Testing getSessionsByCourse(1)...\n";
    $sessions = $attendance->getSessionsByCourse(1);
    echo "   Found " . count($sessions) . " sessions\n";
    if (count($sessions) > 0) {
        print_r($sessions[0]);
    }

} catch (Exception $e) {
    echo "ERROR: " . $e->getMessage() . "\n";
    echo "File: " . $e->getFile() . "\n";
    echo "Line: " . $e->getLine() . "\n";
}

?>
