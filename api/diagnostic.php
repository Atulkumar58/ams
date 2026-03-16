<?php
// Diagnostic endpoint for testing attendance system
header('Content-Type: application/json');
require_once 'config/config.php';
require_once 'config/Database.php';
require_once 'classes/Attendance.php';
require_once 'classes/Course.php';

$output = [];

try {
    // Test 1: Database Connection
    $output['database'] = 'Testing...';
    $db = new Database();
    $conn = $db->connect();
    $output['database'] = 'Connected';

    // Test 2: Attendance Class
    $output['attendance_class'] = 'Testing...';
    $attendance = new Attendance();
    $output['attendance_class'] = 'Loaded';

    // Test 3: Get Sessions for Course 1
    $output['sessions_test'] = [];
    $sessions = $attendance->getSessionsByCourse(1);
    $output['sessions_test']['count'] = count($sessions);
    $output['sessions_test']['first'] = isset($sessions[0]) ? $sessions[0] : 'No sessions';

    // Test 4: Get Courses Count
    $output['courses_test'] = [];
    if (isset($_SESSION['user_id'])) {
        $course = new Course();
        $courses = $course->getCoursesForFaculty($_SESSION['user_id']);
        $output['courses_test']['count'] = count($courses);
        $output['courses_test']['first'] = isset($courses[0]) ? $courses[0] : 'No courses';
    } else {
        $output['courses_test']['error'] = 'Not logged in - session data not available';
    }

    // Test 5: Database Tables Status
    $output['tables'] = [];
    
    $result = $conn->query("SHOW TABLES LIKE 'sessions'");
    $output['tables']['sessions'] = $result && $result->num_rows > 0 ? 'Exists' : 'Missing';
    
    $result = $conn->query("SHOW TABLES LIKE 'attendance'");
    $output['tables']['attendance'] = $result && $result->num_rows > 0 ? 'Exists' : 'Missing';
    
    $result = $conn->query("SHOW TABLES LIKE 'courses'");
    $output['tables']['courses'] = $result && $result->num_rows > 0 ? 'Exists' : 'Missing';
    
    $result = $conn->query("SHOW TABLES LIKE 'users'");
    $output['tables']['users'] = $result && $result->num_rows > 0 ? 'Exists' : 'Missing';

    // Test 6: Session Status
    $output['session'] = [];
    $output['session']['user_id'] = $_SESSION['user_id'] ?? 'Not set';
    $output['session']['user_role'] = $_SESSION['user_role'] ?? 'Not set';
    $output['session']['user_name'] = $_SESSION['user_name'] ?? 'Not set';

    // Test 7: API is working
    $output['api_status'] = 'API is responding correctly';

} catch (Exception $e) {
    $output['error'] = $e->getMessage();
    $output['error_file'] = $e->getFile();
    $output['error_line'] = $e->getLine();
}

echo json_encode($output, JSON_PRETTY_PRINT);
