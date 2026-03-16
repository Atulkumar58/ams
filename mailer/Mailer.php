<?php
require '../config/config.php';

class Mailer {
    public static function sendEmail($to, $subject, $body, $type = 'general') {
        $headers = "MIME-Version: 1.0" . "\r\n";
        $headers .= "Content-type: text/html; charset=UTF-8" . "\r\n";
        $headers .= "From: " . SENDER_NAME . " <" . SENDER_EMAIL . ">" . "\r\n";
        $headers .= "Reply-To: " . SENDER_EMAIL . "\r\n";
        $headers .= "X-Mailer: PHP/" . phpversion() . "\r\n";

        $fullBody = "<html><body>";
        $fullBody .= "<div style='font-family: Arial, sans-serif; max-width: 600px; margin: 0 auto;'>";
        $fullBody .= "<div style='background-color: #2c3e50; color: white; padding: 20px; text-align: center;'>";
        $fullBody .= "<h1>" . APP_NAME . "</h1>";
        $fullBody .= "</div>";
        $fullBody .= "<div style='padding: 20px; border: 1px solid #ddd;'>";
        $fullBody .= $body;
        $fullBody .= "</div>";
        $fullBody .= "<div style='background-color: #ecf0f1; padding: 15px; text-align: center; font-size: 12px;'>";
        $fullBody .= "<p>This is an automated email. Please do not reply directly.</p>";
        $fullBody .= "</div>";
        $fullBody .= "</div>";
        $fullBody .= "</body></html>";

        $result = mail($to, $subject, $fullBody, $headers);
        
        return $result;
    }

    public static function sendVerificationEmail($email, $name, $verificationLink) {
        $subject = APP_NAME . " - Email Verification";
        $body = "<p>Hello $name,</p>";
        $body .= "<p>Thank you for registering with " . APP_NAME . ". Please verify your email by clicking the button below:</p>";
        $body .= "<div style='text-align: center; margin: 20px 0;'>";
        $body .= "<a href='" . $verificationLink . "' style='background-color: #3498db; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px;'>Verify Email</a>";
        $body .= "</div>";
        $body .= "<p style='font-size: 12px; color: #7f8c8d;'>Or copy this link: " . $verificationLink . "</p>";
        $body .= "<p>If you didn't create this account, please ignore this email.</p>";

        return self::sendEmail($email, $subject, $body, 'verification');
    }

    public static function sendPasswordResetEmail($email, $name, $resetLink) {
        $subject = APP_NAME . " - Password Reset Request";
        $body = "<p>Hello $name,</p>";
        $body .= "<p>We received a password reset request for your account. Click the button below to reset your password:</p>";
        $body .= "<div style='text-align: center; margin: 20px 0;'>";
        $body .= "<a href='" . $resetLink . "' style='background-color: #e74c3c; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px;'>Reset Password</a>";
        $body .= "</div>";
        $body .= "<p style='font-size: 12px; color: #7f8c8d;'>This link will expire in 30 minutes.</p>";
        $body .= "<p>If you didn't request this, please ignore this email.</p>";

        return self::sendEmail($email, $subject, $body, 'password_reset');
    }

    public static function sendDefaulterAlert($email, $name, $courseName, $attendancePercentage, $threshold) {
        $subject = APP_NAME . " - Attendance Alert";
        $body = "<p>Hello $name,</p>";
        $body .= "<p style='color: #e74c3c; font-weight: bold;'>Your attendance in <strong>$courseName</strong> is below the required threshold.</p>";
        $body .= "<div style='background-color: #ffeaa7; padding: 15px; border-radius: 5px; margin: 15px 0;'>";
        $body .= "<p><strong>Current Attendance:</strong> $attendancePercentage%</p>";
        $body .= "<p><strong>Required Attendance:</strong> $threshold%</p>";
        $body .= "</div>";
        $body .= "<p>Please contact your faculty member to improve your attendance. Continued low attendance may affect your performance evaluation.</p>";

        return self::sendEmail($email, $subject, $body, 'attendance_alert');
    }

    public static function sendWelcomeEmail($email, $name, $role) {
        $subject = APP_NAME . " - Welcome!";
        $body = "<p>Hello $name,</p>";
        $body .= "<p>Welcome to " . APP_NAME . "! Your account has been verified and you can now log in.</p>";
        if ($role === 'faculty') {
            $body .= "<p>You can now create courses, manage sessions, and track student attendance.</p>";
        } else {
            $body .= "<p>You can now browse available courses and join them.</p>";
        }
        $body .= "<p><a href='" . APP_URL . "' style='color: #3498db; text-decoration: none;'>Log in to your account</a></p>";

        return self::sendEmail($email, $subject, $body, 'general');
    }
}
