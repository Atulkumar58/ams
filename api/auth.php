<?php
// Start output buffering to prevent any output before JSON
ob_start();

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, GET, PUT, DELETE');
header('Access-Control-Allow-Headers: Content-Type');

require '../config/config.php';
require '../classes/User.php';
require '../mailer/Mailer.php';

$action = $_GET['action'] ?? '';
$user = new User();

switch ($action) {
    case 'register':
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $data = json_decode(file_get_contents('php://input'), true);
            $name = $data['name'] ?? '';
            $email = $data['email'] ?? '';
            $password = $data['password'] ?? '';
            $confirmPassword = $data['confirmPassword'] ?? '';
            $role = $data['role'] ?? '';
            $phone = $data['phone'] ?? '';

            if (!$name || !$email || !$password || !$role) {
                echo json_encode(['success' => false, 'message' => 'All fields required']);
                exit;
            }

            if ($password !== $confirmPassword) {
                echo json_encode(['success' => false, 'message' => 'Passwords do not match']);
                exit;
            }

            if (strlen($password) < 6) {
                echo json_encode(['success' => false, 'message' => 'Password must be at least 6 characters']);
                exit;
            }

            $result = $user->register($name, $email, $password, $role, $phone);
            if ($result['success']) {
                $verificationLink = APP_URL . "verify-email.html?email=" . urlencode($email) . "&token=" . $result['token'];
                Mailer::sendVerificationEmail($email, $name, $verificationLink);
            }
            echo json_encode($result);
        }
        break;

    case 'login':
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $data = json_decode(file_get_contents('php://input'), true);
            $email = $data['email'] ?? '';
            $password = $data['password'] ?? '';

            if (!$email || !$password) {
                echo json_encode(['success' => false, 'message' => 'Email and password required']);
                exit;
            }

            $result = $user->login($email, $password);
            if ($result['success']) {
                $_SESSION['user_id'] = $result['user']['id'];
                $_SESSION['user_role'] = $result['user']['role'];
                $_SESSION['user_name'] = $result['user']['name'];
                $_SESSION['user_email'] = $result['user']['email'];
            }
            echo json_encode($result);
        }
        break;

    case 'verify-email':
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $data = json_decode(file_get_contents('php://input'), true);
            $email = $data['email'] ?? '';
            $token = $data['token'] ?? '';

            if (!$email || !$token) {
                echo json_encode(['success' => false, 'message' => 'Email and token required']);
                exit;
            }

            $result = $user->verifyEmail($email, $token);
            if ($result['success']) {
                Mailer::sendWelcomeEmail($email, $result['user']['name'], $result['user']['role']);
            }
            echo json_encode($result);
        }
        break;

    case 'forgot-password':
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $data = json_decode(file_get_contents('php://input'), true);
            $email = $data['email'] ?? '';

            if (!$email) {
                echo json_encode(['success' => false, 'message' => 'Email required']);
                exit;
            }

            $result = $user->requestPasswordReset($email);
            if ($result['success']) {
                $resetLink = APP_URL . "reset-password.html?email=" . urlencode($email) . "&token=" . $result['token'];
                $userData = $user->getUserById($result['user_id']);
                Mailer::sendPasswordResetEmail($email, $userData['name'], $resetLink);
            }
            echo json_encode(['success' => $result['success'], 'message' => 'If email exists, reset link sent']);
        }
        break;

    case 'reset-password':
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $data = json_decode(file_get_contents('php://input'), true);
            $email = $data['email'] ?? '';
            $token = $data['token'] ?? '';
            $password = $data['password'] ?? '';
            $confirmPassword = $data['confirmPassword'] ?? '';

            if (!$email || !$token || !$password) {
                echo json_encode(['success' => false, 'message' => 'All fields required']);
                exit;
            }

            if ($password !== $confirmPassword) {
                echo json_encode(['success' => false, 'message' => 'Passwords do not match']);
                exit;
            }

            $result = $user->resetPassword($email, $token, $password);
            echo json_encode($result);
        }
        break;

    case 'logout':
        session_destroy();
        echo json_encode(['success' => true, 'message' => 'Logged out']);
        break;

    case 'get-profile':
        if (isset($_SESSION['user_id'])) {
            $userData = $user->getUserById($_SESSION['user_id']);
            echo json_encode(['success' => true, 'user' => $userData]);
        } else {
            echo json_encode(['success' => false, 'message' => 'Not logged in']);
        }
        break;

    case 'update-profile':
        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_SESSION['user_id'])) {
            $data = json_decode(file_get_contents('php://input'), true);
            $name = $data['name'] ?? '';
            $phone = $data['phone'] ?? '';

            $result = $user->updateProfile($_SESSION['user_id'], $name, $phone);
            echo json_encode($result);
        }
        break;

    default:
        echo json_encode(['success' => false, 'message' => 'Invalid action']);
}
