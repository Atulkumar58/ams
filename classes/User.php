<?php
require '../config/Database.php';

class User {
    private $conn;
    private $table = 'users';

    public function __construct() {
        $db = new Database();
        $this->conn = $db->connect();
    }

    public function register($name, $email, $password, $role, $phone = '') {
        $checkQuery = "SELECT * FROM " . $this->table . " WHERE email = ?";
        $stmt = $this->conn->prepare($checkQuery);
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows > 0) {
            return ['success' => false, 'message' => 'Email already exists'];
        }

        $hashedPassword = password_hash($password, PASSWORD_BCRYPT);
        $verificationToken = bin2hex(random_bytes(32));
        $tokenExpiry = date('Y-m-d H:i:s', strtotime('+1 hour'));

        $query = "INSERT INTO " . $this->table . " (name, email, password, role, phone, verification_token, token_expiry) 
                  VALUES (?, ?, ?, ?, ?, ?, ?)";
        $stmt = $this->conn->prepare($query);
        $stmt->bind_param("sssssss", $name, $email, $hashedPassword, $role, $phone, $verificationToken, $tokenExpiry);

        if ($stmt->execute()) {
            return ['success' => true, 'message' => 'Registration successful', 'token' => $verificationToken, 'user_id' => $this->conn->insert_id];
        } else {
            return ['success' => false, 'message' => 'Registration failed'];
        }
    }

    public function login($email, $password) {
        $query = "SELECT * FROM " . $this->table . " WHERE email = ?";
        $stmt = $this->conn->prepare($query);
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows === 0) {
            return ['success' => false, 'message' => 'User not found'];
        }

        $user = $result->fetch_assoc();

        if ($user['is_verified'] === 0) {
            return ['success' => false, 'message' => 'Email not verified. Please verify your email first'];
        }

        if (!password_verify($password, $user['password'])) {
            return ['success' => false, 'message' => 'Invalid password'];
        }

        return ['success' => true, 'message' => 'Login successful', 'user' => $user];
    }

    public function verifyEmail($email, $token) {
        $query = "SELECT * FROM " . $this->table . " WHERE email = ? AND verification_token = ?";
        $stmt = $this->conn->prepare($query);
        $stmt->bind_param("ss", $email, $token);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows === 0) {
            return ['success' => false, 'message' => 'Invalid verification token'];
        }

        $user = $result->fetch_assoc();
        $now = date('Y-m-d H:i:s');

        if ($user['token_expiry'] < $now) {
            return ['success' => false, 'message' => 'Token expired. Please register again'];
        }

        $updateQuery = "UPDATE " . $this->table . " SET is_verified = 1, verification_token = NULL WHERE id = ?";
        $stmt = $this->conn->prepare($updateQuery);
        $stmt->bind_param("i", $user['id']);

        if ($stmt->execute()) {
            return ['success' => true, 'message' => 'Email verified successfully', 'user' => $user];
        } else {
            return ['success' => false, 'message' => 'Verification failed'];
        }
    }

    public function requestPasswordReset($email) {
        $query = "SELECT * FROM " . $this->table . " WHERE email = ?";
        $stmt = $this->conn->prepare($query);
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows === 0) {
            return ['success' => false, 'message' => 'Email not found'];
        }

        $resetToken = bin2hex(random_bytes(32));
        $resetExpiry = date('Y-m-d H:i:s', strtotime('+30 minutes'));
        $user = $result->fetch_assoc();

        $updateQuery = "UPDATE " . $this->table . " SET reset_token = ?, reset_token_expiry = ? WHERE email = ?";
        $stmt = $this->conn->prepare($updateQuery);
        $stmt->bind_param("sss", $resetToken, $resetExpiry, $email);

        if ($stmt->execute()) {
            return ['success' => true, 'message' => 'Reset token sent', 'token' => $resetToken, 'user_id' => $user['id']];
        } else {
            return ['success' => false, 'message' => 'Failed to generate reset token'];
        }
    }

    public function resetPassword($email, $token, $newPassword) {
        $query = "SELECT * FROM " . $this->table . " WHERE email = ? AND reset_token = ?";
        $stmt = $this->conn->prepare($query);
        $stmt->bind_param("ss", $email, $token);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows === 0) {
            return ['success' => false, 'message' => 'Invalid reset token'];
        }

        $user = $result->fetch_assoc();
        $now = date('Y-m-d H:i:s');

        if ($user['reset_token_expiry'] < $now) {
            return ['success' => false, 'message' => 'Reset token expired'];
        }

        $hashedPassword = password_hash($newPassword, PASSWORD_BCRYPT);
        $updateQuery = "UPDATE " . $this->table . " SET password = ?, reset_token = NULL, reset_token_expiry = NULL WHERE id = ?";
        $stmt = $this->conn->prepare($updateQuery);
        $stmt->bind_param("si", $hashedPassword, $user['id']);

        if ($stmt->execute()) {
            return ['success' => true, 'message' => 'Password reset successful'];
        } else {
            return ['success' => false, 'message' => 'Password reset failed'];
        }
    }

    public function getUserById($id) {
        $query = "SELECT id, name, email, role, phone, profile_pic, is_verified, created_at FROM " . $this->table . " WHERE id = ?";
        $stmt = $this->conn->prepare($query);
        $stmt->bind_param("i", $id);
        $stmt->execute();
        return $stmt->get_result()->fetch_assoc();
    }

    public function updateProfile($id, $name, $phone) {
        $query = "UPDATE " . $this->table . " SET name = ?, phone = ? WHERE id = ?";
        $stmt = $this->conn->prepare($query);
        $stmt->bind_param("ssi", $name, $phone, $id);
        return $stmt->execute() ? ['success' => true, 'message' => 'Profile updated'] : ['success' => false, 'message' => 'Update failed'];
    }
}
