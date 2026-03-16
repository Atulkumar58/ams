<?php
// Debug registration process
header('Content-Type: application/json');

require 'config/config.php';
require 'config/Database.php';
require 'classes/User.php';

// Check if debug key is provided
if (!isset($_GET['debug_key']) || $_GET['debug_key'] !== 'debug123') {
    echo json_encode(['error' => 'Unauthorized']);
    exit;
}

$action = $_GET['action'] ?? '';

switch ($action) {
    case 'test-register':
        // Test registration and capture what happens to the token
        $testEmail = 'test_debug_' . time() . '@test.com';
        $testName = 'Test User';
        $testPassword = 'test123456';
        $testRole = 'student';
        $testPhone = '1234567890';

        echo json_encode([
            'action' => 'Testing registration process',
            'test_email' => $testEmail,
            'step_1' => 'Creating token manually...'
        ]);
        
        // Manually create what the register function should do
        $verificationToken = bin2hex(random_bytes(32));
        $tokenExpiry = date('Y-m-d H:i:s', strtotime('+1 hour'));
        $hashedPassword = password_hash($testPassword, PASSWORD_BCRYPT);

        echo json_encode([
            'action' => 'Manual token creation',
            'token' => $verificationToken,
            'token_length' => strlen($verificationToken),
            'token_expiry' => $tokenExpiry,
            'hashed_password_length' => strlen($hashedPassword)
        ]);

        // Now try the actual register function
        $user = new User();
        
        // Use reflection to get access to the register function's internals
        $db = new Database();
        $conn = $db->connect();

        // First check if email exists
        $checkQuery = "SELECT * FROM users WHERE email = ?";
        $stmt = $conn->prepare($checkQuery);
        $stmt->bind_param("s", $testEmail);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows > 0) {
            echo json_encode(['error' => 'Email already exists']);
            exit;
        }

        // Now attempt insert with debug output
        $query = "INSERT INTO users (name, email, password, role, phone, verification_token, token_expiry) 
                  VALUES (?, ?, ?, ?, ?, ?, ?)";
        $stmt = $conn->prepare($query);

        if ($stmt === false) {
            echo json_encode(['error' => 'Prepare failed: ' . $conn->error]);
            exit;
        }

        // Bind parameters
        $bindResult = $stmt->bind_param(
            "sssssss",
            $testName,
            $testEmail,
            $hashedPassword,
            $testRole,
            $testPhone,
            $verificationToken,
            $tokenExpiry
        );

        if ($bindResult === false) {
            echo json_encode(['error' => 'Bind failed: ' . $stmt->error]);
            exit;
        }

        // Execute
        $execResult = $stmt->execute();

        if ($execResult === false) {
            echo json_encode(['error' => 'Execute failed: ' . $stmt->error]);
            exit;
        }

        // Now query the database to see what was stored
        $verifyQuery = "SELECT id, email, name, role, phone, verification_token, token_expiry FROM users WHERE email = ?";
        $verifyStmt = $conn->prepare($verifyQuery);
        $verifyStmt->bind_param("s", $testEmail);
        $verifyStmt->execute();
        $verifyResult = $verifyStmt->get_result();
        $storedUser = $verifyResult->fetch_assoc();

        echo json_encode([
            'success' => true,
            'test_email' => $testEmail,
            'token_we_sent' => $verificationToken,
            'token_in_database' => $storedUser['verification_token'],
            'tokens_match' => ($verificationToken === $storedUser['verification_token']),
            'stored_user' => $storedUser,
            'note' => 'If tokens_match is false, there is a database storage issue'
        ]);
        break;

    case 'check-last-registration':
        // Check the most recent registration
        $db = new Database();
        $conn = $db->connect();
        
        $query = "SELECT id, email, name, verification_token, token_expiry, is_verified, created_at 
                 FROM users ORDER BY created_at DESC LIMIT 5";
        $result = $conn->query($query);
        
        $users = [];
        while ($row = $result->fetch_assoc()) {
            $users[] = [
                'id' => $row['id'],
                'email' => $row['email'],
                'name' => $row['name'],
                'token_stored' => !empty($row['verification_token']),
                'token_value' => $row['verification_token'] ?: 'NULL',
                'token_length' => strlen($row['verification_token'] ?? ''),
                'token_expiry' => $row['token_expiry'],
                'is_verified' => $row['is_verified'],
                'created_at' => $row['created_at']
            ];
        }
        
        echo json_encode([
            'last_5_registrations' => $users,
            'problem' => 'If token_stored is false for recent users, tokens are not being saved'
        ]);
        break;

    case 'show-columns':
        // Show users table structure
        $db = new Database();
        $conn = $db->connect();
        
        $result = $conn->query("DESCRIBE users");
        
        $columns = [];
        while ($row = $result->fetch_assoc()) {
            $columns[] = $row;
        }
        
        echo json_encode([
            'table_structure' => $columns,
            'verification_token_info' => array_values(array_filter($columns, fn($col) => $col['Field'] === 'verification_token'))[0] ?? null,
            'token_expiry_info' => array_values(array_filter($columns, fn($col) => $col['Field'] === 'token_expiry'))[0] ?? null
        ]);
        break;

    default:
        echo json_encode([
            'available_actions' => [
                'test-register' => 'Test the registration process manually',
                'check-last-registration' => 'Check the 5 most recent registrations',
                'show-columns' => 'Show users table structure'
            ],
            'usage' => '?debug_key=debug123&action=ACTION',
        ]);
}
