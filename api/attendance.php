<?php
// Start output buffering to prevent any output before JSON
ob_start();

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, GET, PUT, DELETE');
header('Access-Control-Allow-Headers: Content-Type');

require '../config/config.php';
require '../classes/Attendance.php';
require '../classes/Course.php';
require '../classes/User.php';
require '../mailer/Mailer.php';

$action = $_GET['action'] ?? '';
$attendance = new Attendance();
$course = new Course();
$user = new User();

switch ($action) {
    case 'create-session':
        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_SESSION['user_id']) && $_SESSION['user_role'] === 'faculty') {
            $data = json_decode(file_get_contents('php://input'), true);
            $result = $attendance->createSession(
                $data['course_id'],
                $data['session_date'],
                $data['session_time'],
                $data['description'] ?? ''
            );
            echo json_encode($result);
        } else {
            echo json_encode(['success' => false, 'message' => 'Unauthorized']);
        }
        break;

    case 'get-sessions':
        if (isset($_GET['course_id'])) {
            $sessions = $attendance->getSessionsByCourse($_GET['course_id']);
            echo json_encode(['success' => true, 'sessions' => $sessions]);
        } else {
            echo json_encode(['success' => false, 'message' => 'Course ID required']);
        }
        break;

    case 'get-session':
        if (isset($_GET['id'])) {
            $session = $attendance->getSessionById($_GET['id']);
            if ($session) {
                echo json_encode(['success' => true, 'session' => $session]);
            } else {
                echo json_encode(['success' => false, 'message' => 'Session not found']);
            }
        }
        break;

    case 'mark-attendance':
        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_SESSION['user_id']) && $_SESSION['user_role'] === 'faculty') {
            $data = json_decode(file_get_contents('php://input'), true);
            $result = $attendance->markAttendance(
                $data['session_id'],
                $data['student_id'],
                $data['status'],
                $data['remarks'] ?? ''
            );
            echo json_encode($result);
        } else {
            echo json_encode(['success' => false, 'message' => 'Unauthorized']);
        }
        break;

    case 'get-session-attendance':
        if (isset($_GET['session_id']) && isset($_SESSION['user_id']) && $_SESSION['user_role'] === 'faculty') {
            $records = $attendance->getSessionAttendance($_GET['session_id']);
            echo json_encode(['success' => true, 'records' => $records]);
        } else {
            echo json_encode(['success' => false, 'message' => 'Unauthorized']);
        }
        break;

    case 'get-my-attendance':
        if (isset($_GET['course_id']) && isset($_SESSION['user_id']) && $_SESSION['user_role'] === 'student') {
            $records = $attendance->getStudentAttendance($_SESSION['user_id'], $_GET['course_id']);
            $stats = $attendance->calculateAttendancePercentage($_SESSION['user_id'], $_GET['course_id']);
            echo json_encode(['success' => true, 'records' => $records, 'stats' => $stats]);
        } else {
            echo json_encode(['success' => false, 'message' => 'Unauthorized']);
        }
        break;

    case 'get-attendance-stats':
        if (isset($_GET['course_id']) && isset($_SESSION['user_id']) && $_SESSION['user_role'] === 'student') {
            $stats = $attendance->calculateAttendancePercentage($_SESSION['user_id'], $_GET['course_id']);
            echo json_encode(['success' => true, 'stats' => $stats]);
        } else {
            echo json_encode(['success' => false, 'message' => 'Unauthorized']);
        }
        break;

    case 'get-defaulters':
        if (isset($_GET['course_id']) && isset($_SESSION['user_id']) && $_SESSION['user_role'] === 'faculty') {
            $defaulters = $attendance->getDefaulterStudents($_GET['course_id']);
            $courseData = $course->getCourseById($_GET['course_id']);
            echo json_encode(['success' => true, 'defaulters' => $defaulters, 'course' => $courseData]);
        } else {
            echo json_encode(['success' => false, 'message' => 'Unauthorized']);
        }
        break;

    case 'send-defaulter-alerts':
        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_SESSION['user_id']) && $_SESSION['user_role'] === 'faculty') {
            $data = json_decode(file_get_contents('php://input'), true);
            $courseId = $data['course_id'];
            $defaulters = $attendance->getDefaulterStudents($courseId);
            $courseData = $course->getCourseById($courseId);

            $sentCount = 0;
            foreach ($defaulters as $defaulter) {
                $emailSent = Mailer::sendDefaulterAlert(
                    $defaulter['email'],
                    $defaulter['name'],
                    $courseData['course_name'],
                    $defaulter['attendance_percentage'],
                    $courseData['attendance_threshold']
                );
                if ($emailSent) {
                    $sentCount++;
                }
            }

            echo json_encode(['success' => true, 'message' => $sentCount . ' emails sent', 'count' => $sentCount]);
        } else {
            echo json_encode(['success' => false, 'message' => 'Unauthorized']);
        }
        break;

    case 'get-course-stats':
        if (isset($_GET['course_id']) && isset($_SESSION['user_id']) && $_SESSION['user_role'] === 'faculty') {
            $stats = $attendance->getAttendanceStats($_GET['course_id']);
            echo json_encode(['success' => true, 'stats' => $stats]);
        } else {
            echo json_encode(['success' => false, 'message' => 'Unauthorized']);
        }
        break;

    case 'complete-session':
        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_SESSION['user_id']) && $_SESSION['user_role'] === 'faculty') {
            $data = json_decode(file_get_contents('php://input'), true);
            $result = $attendance->completeSession($data['session_id']);
            echo json_encode($result);
        } else {
            echo json_encode(['success' => false, 'message' => 'Unauthorized']);
        }
        break;

    case 'delete-session':
        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_SESSION['user_id']) && $_SESSION['user_role'] === 'faculty') {
            $data = json_decode(file_get_contents('php://input'), true);
            $result = $attendance->deleteSession($data['session_id']);
            echo json_encode($result);
        } else {
            echo json_encode(['success' => false, 'message' => 'Unauthorized']);
        }
        break;

    default:
        echo json_encode(['success' => false, 'message' => 'Invalid action']);
}
