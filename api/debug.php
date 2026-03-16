<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');

require 'config/config.php';
require 'classes/User.php';

// Only allow this during debugging - REMOVE IN PRODUCTION!
if (!isset($_GET['debug_key']) || $_GET['debug_key'] !== 'debug123') {
    echo json_encode(['error' => 'Unauthorized']);
    exit;
}

$action = $_GET['action'] ?? '';

switch ($action) {
    case 'check-tokens':
        // Show all unverified users with their tokens
        $db = new Database();
        $conn = $db->connect();
        $query = "SELECT id, email, name, is_verified, verification_token, token_expiry FROM users WHERE is_verified = 0";
        $result = $conn->query($query);
        
        $users = [];
        while ($row = $result->fetch_assoc()) {
            $users[] = [
                'id' => $row['id'],
                'email' => $row['email'],
                'name' => $row['name'],
                'is_verified' => $row['is_verified'],
                'token' => $row['verification_token'],
                'token_length' => strlen($row['verification_token']),
                'token_expiry' => $row['token_expiry'],
                'expired' => strtotime($row['token_expiry']) < time(),
                'verification_link' => APP_URL . 'verify-email.html?email=' . urlencode($row['email']) . '&token=' . urlencode($row['verification_token'])
            ];
        }
        echo json_encode(['unverified_users' => $users]);
        break;

    case 'test-verify':
        // Test verification with provided email and token
        $email = $_GET['email'] ?? '';
        $token = $_GET['token'] ?? '';
        
        if (!$email || !$token) {
            echo json_encode(['error' => 'email and token required']);
            exit;
        }

        $db = new Database();
        $conn = $db->connect();
        
        // Check what's in database for this email
        $query = "SELECT id, email, verification_token, token_expiry, is_verified FROM users WHERE email = ?";
        $stmt = $conn->prepare($query);
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows === 0) {
            echo json_encode(['error' => 'User not found', 'email' => $email]);
            exit;
        }

        $user = $result->fetch_assoc();
        $now = date('Y-m-d H:i:s');
        
        echo json_encode([
            'email' => $email,
            'provided_token' => $token,
            'provided_token_length' => strlen($token),
            'database_token' => $user['verification_token'],
            'database_token_length' => strlen($user['verification_token']),
            'tokens_match' => ($token === $user['verification_token']),
            'is_verified' => $user['is_verified'],
            'token_expiry' => $user['token_expiry'],
            'current_time' => $now,
            'expired' => strtotime($user['token_expiry']) < time(),
            'time_remaining_seconds' => strtotime($user['token_expiry']) - time()
        ]);
        break;

    case 'manual-verify':
        // Manually verify a user (for testing purposes)
        $email = $_GET['email'] ?? '';
        
        if (!$email) {
            echo json_encode(['error' => 'email required']);
            exit;
        }

        $db = new Database();
        $conn = $db->connect();
        
        $query = "UPDATE users SET is_verified = 1, verification_token = NULL WHERE email = ?";
        $stmt = $conn->prepare($query);
        $stmt->bind_param("s", $email);
        
        if ($stmt->execute()) {
            echo json_encode(['success' => true, 'message' => 'User verified', 'email' => $email]);
        } else {
            echo json_encode(['success' => false, 'error' => $stmt->error]);
        }
        break;

    default:
        echo json_encode([
            'available_actions' => [
                'check-tokens' => 'View all unverified users and their tokens',
                'test-verify?email=EMAIL&token=TOKEN' => 'Debug token verification',
                'manual-verify?email=EMAIL' => 'Manually verify a user (testing only)'
            ],
            'usage' => 'Append ?debug_key=debug123 to any request',
            'example' => APP_URL . 'api/debug.php?debug_key=debug123&action=check-tokens'
        ]);
}
