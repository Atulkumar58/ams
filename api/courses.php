<?php
// Start output buffering to prevent any output before JSON
ob_start();

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, GET, PUT, DELETE');
header('Access-Control-Allow-Headers: Content-Type');

require '../config/config.php';
require '../classes/Course.php';

$action = $_GET['action'] ?? '';
$course = new Course();

switch ($action) {
    case 'create':
        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_SESSION['user_id']) && $_SESSION['user_role'] === 'faculty') {
            $data = json_decode(file_get_contents('php://input'), true);
            $result = $course->createCourse(
                $_SESSION['user_id'],
                $data['course_code'],
                $data['course_name'],
                $data['description'] ?? '',
                $data['credits'] ?? 3,
                $data['max_students'] ?? 50,
                $data['threshold'] ?? 75
            );
            echo json_encode($result);
        } else {
            echo json_encode(['success' => false, 'message' => 'Unauthorized']);
        }
        break;

    case 'get-my-courses':
        if (isset($_SESSION['user_id']) && $_SESSION['user_role'] === 'faculty') {
            $courses = $course->getCoursesByFaculty($_SESSION['user_id']);
            echo json_encode(['success' => true, 'courses' => $courses]);
        } else {
            echo json_encode(['success' => false, 'message' => 'Unauthorized']);
        }
        break;

    case 'get-all-courses':
        if (isset($_SESSION['user_id'])) {
            $courses = $course->getAllAvailableCourses();
            echo json_encode(['success' => true, 'courses' => $courses]);
        } else {
            echo json_encode(['success' => false, 'message' => 'Not logged in']);
        }
        break;

    case 'get-course':
        if (isset($_GET['id'])) {
            $courseData = $course->getCourseById($_GET['id']);
            if ($courseData) {
                echo json_encode(['success' => true, 'course' => $courseData]);
            } else {
                echo json_encode(['success' => false, 'message' => 'Course not found']);
            }
        }
        break;

    case 'update':
        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_SESSION['user_id']) && $_SESSION['user_role'] === 'faculty') {
            $data = json_decode(file_get_contents('php://input'), true);
            $result = $course->updateCourse(
                $data['course_id'],
                $data['course_name'],
                $data['description'] ?? '',
                $data['credits'] ?? 3,
                $data['max_students'] ?? 50,
                $data['threshold'] ?? 75
            );
            echo json_encode($result);
        } else {
            echo json_encode(['success' => false, 'message' => 'Unauthorized']);
        }
        break;

    case 'delete':
        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_SESSION['user_id']) && $_SESSION['user_role'] === 'faculty') {
            $data = json_decode(file_get_contents('php://input'), true);
            $result = $course->deleteCourse($data['course_id']);
            echo json_encode($result);
        } else {
            echo json_encode(['success' => false, 'message' => 'Unauthorized']);
        }
        break;

    case 'get-students':
        if (isset($_GET['id']) && isset($_SESSION['user_id']) && $_SESSION['user_role'] === 'faculty') {
            $students = $course->getStudentsByCourse($_GET['id']);
            echo json_encode(['success' => true, 'students' => $students]);
        } else {
            echo json_encode(['success' => false, 'message' => 'Unauthorized']);
        }
        break;

    case 'get-enrollment-requests':
        if (isset($_GET['id']) && isset($_SESSION['user_id']) && $_SESSION['user_role'] === 'faculty') {
            $requests = $course->getEnrollmentRequests($_GET['id']);
            echo json_encode(['success' => true, 'requests' => $requests]);
        } else {
            echo json_encode(['success' => false, 'message' => 'Unauthorized']);
        }
        break;

    case 'approve-enrollment':
        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_SESSION['user_id']) && $_SESSION['user_role'] === 'faculty') {
            $data = json_decode(file_get_contents('php://input'), true);
            $result = $course->approveEnrollment($data['enrollment_id']);
            echo json_encode($result);
        } else {
            echo json_encode(['success' => false, 'message' => 'Unauthorized']);
        }
        break;

    case 'reject-enrollment':
        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_SESSION['user_id']) && $_SESSION['user_role'] === 'faculty') {
            $data = json_decode(file_get_contents('php://input'), true);
            $result = $course->rejectEnrollment($data['enrollment_id']);
            echo json_encode($result);
        } else {
            echo json_encode(['success' => false, 'message' => 'Unauthorized']);
        }
        break;

    case 'request-join':
        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_SESSION['user_id']) && $_SESSION['user_role'] === 'student') {
            $data = json_decode(file_get_contents('php://input'), true);
            $result = $course->requestCourseJoin($data['course_id'], $_SESSION['user_id']);
            echo json_encode($result);
        } else {
            echo json_encode(['success' => false, 'message' => 'Unauthorized']);
        }
        break;

    case 'get-my-enrolled-courses':
        if (isset($_SESSION['user_id']) && $_SESSION['user_role'] === 'student') {
            $courses = $course->getStudentCourses($_SESSION['user_id']);
            echo json_encode(['success' => true, 'courses' => $courses]);
        } else {
            echo json_encode(['success' => false, 'message' => 'Unauthorized']);
        }
        break;

    case 'get-enrollment-status':
        if (isset($_SESSION['user_id']) && $_SESSION['user_role'] === 'student') {
            $requests = $course->getStudentEnrollmentRequests($_SESSION['user_id']);
            echo json_encode(['success' => true, 'requests' => $requests]);
        } else {
            echo json_encode(['success' => false, 'message' => 'Unauthorized']);
        }
        break;

    default:
        echo json_encode(['success' => false, 'message' => 'Invalid action']);
}
