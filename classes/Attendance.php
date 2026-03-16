<?php
require_once __DIR__ . '/../config/Database.php';

class Attendance {
    private $conn;
    private $sessionsTable = 'sessions';
    private $attendanceTable = 'attendance';

    public function __construct() {
        $db = new Database();
        $this->conn = $db->connect();
    }

    public function createSession($courseId, $sessionDate, $sessionTime, $description = '') {
        $query = "INSERT INTO " . $this->sessionsTable . " (course_id, session_date, session_time, description) 
                  VALUES (?, ?, ?, ?)";
        $stmt = $this->conn->prepare($query);
        $stmt->bind_param("isss", $courseId, $sessionDate, $sessionTime, $description);

        if ($stmt->execute()) {
            return ['success' => true, 'message' => 'Session created', 'session_id' => $this->conn->insert_id];
        } else {
            return ['success' => false, 'message' => 'Session creation failed'];
        }
    }

    public function getSessionsByCourse($courseId) {
        $query = "SELECT * FROM " . $this->sessionsTable . " WHERE course_id = ? ORDER BY session_date DESC, session_time DESC";
        $stmt = $this->conn->prepare($query);
        $stmt->bind_param("i", $courseId);
        $stmt->execute();
        return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    }

    public function getSessionById($sessionId) {
        $query = "SELECT * FROM " . $this->sessionsTable . " WHERE id = ?";
        $stmt = $this->conn->prepare($query);
        $stmt->bind_param("i", $sessionId);
        $stmt->execute();
        return $stmt->get_result()->fetch_assoc();
    }

    public function markAttendance($sessionId, $studentId, $status, $remarks = '') {
        $checkQuery = "SELECT * FROM " . $this->attendanceTable . " WHERE session_id = ? AND student_id = ?";
        $stmt = $this->conn->prepare($checkQuery);
        $stmt->bind_param("ii", $sessionId, $studentId);
        $stmt->execute();

        if ($stmt->get_result()->num_rows > 0) {
            $updateQuery = "UPDATE " . $this->attendanceTable . " SET status = ?, remarks = ? WHERE session_id = ? AND student_id = ?";
            $stmt = $this->conn->prepare($updateQuery);
            $stmt->bind_param("ssii", $status, $remarks, $sessionId, $studentId);
            return $stmt->execute() ? ['success' => true, 'message' => 'Attendance updated'] : ['success' => false];
        } else {
            $insertQuery = "INSERT INTO " . $this->attendanceTable . " (session_id, student_id, status, remarks) 
                            VALUES (?, ?, ?, ?)";
            $stmt = $this->conn->prepare($insertQuery);
            $stmt->bind_param("iiss", $sessionId, $studentId, $status, $remarks);
            return $stmt->execute() ? ['success' => true, 'message' => 'Attendance marked'] : ['success' => false];
        }
    }

    public function getSessionAttendance($sessionId) {
        $query = "SELECT a.*, u.name, u.email FROM " . $this->attendanceTable . " a 
                  JOIN users u ON a.student_id = u.id 
                  WHERE a.session_id = ?";
        $stmt = $this->conn->prepare($query);
        $stmt->bind_param("i", $sessionId);
        $stmt->execute();
        return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    }

    public function getStudentAttendance($studentId, $courseId) {
        $query = "SELECT a.*, s.session_date, s.session_time, c.course_name FROM " . $this->attendanceTable . " a 
                  JOIN sessions s ON a.session_id = s.id 
                  JOIN courses c ON s.course_id = c.id 
                  WHERE a.student_id = ? AND c.id = ?
                  ORDER BY s.session_date DESC, s.session_time DESC";
        $stmt = $this->conn->prepare($query);
        $stmt->bind_param("ii", $studentId, $courseId);
        $stmt->execute();
        return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    }

    public function calculateAttendancePercentage($studentId, $courseId) {
        $query = "SELECT 
                    COUNT(CASE WHEN status IN ('present', 'leave') THEN 1 END) as present_or_leave,
                    COUNT(*) as total,
                    CASE 
                        WHEN COUNT(*) = 0 THEN 0
                        ELSE ROUND((COUNT(CASE WHEN status IN ('present', 'leave') THEN 1 END) / COUNT(*)) * 100, 2)
                    END as percentage
                  FROM " . $this->attendanceTable . " a 
                  JOIN sessions s ON a.session_id = s.id 
                  WHERE a.student_id = ? AND s.course_id = ?";
        $stmt = $this->conn->prepare($query);
        $stmt->bind_param("ii", $studentId, $courseId);
        $stmt->execute();
        return $stmt->get_result()->fetch_assoc();
    }

    public function getDefaulterStudents($courseId) {
        $query = "SELECT DISTINCT u.id, u.name, u.email, c.attendance_threshold,
                    CASE 
                        WHEN COUNT(a.id) = 0 THEN 0
                        ELSE ROUND((COUNT(CASE WHEN a.status IN ('present', 'leave') THEN 1 END) / COUNT(a.id)) * 100, 2)
                    END as attendance_percentage
                  FROM users u 
                  JOIN course_enrollments ce ON u.id = ce.student_id 
                  JOIN courses c ON ce.course_id = c.id 
                  LEFT JOIN sessions s ON c.id = s.course_id 
                  LEFT JOIN " . $this->attendanceTable . " a ON u.id = a.student_id AND s.id = a.session_id
                  WHERE c.id = ? AND ce.enrollment_status = 'approved'
                  GROUP BY u.id, u.name, u.email, c.attendance_threshold
                  HAVING COUNT(a.id) > 0 AND attendance_percentage < c.attendance_threshold
                  ORDER BY attendance_percentage ASC";
        $stmt = $this->conn->prepare($query);
        $stmt->bind_param("i", $courseId);
        $stmt->execute();
        return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    }

    public function getAttendanceStats($courseId) {
        $query = "SELECT 
                    COUNT(DISTINCT a.student_id) as total_students,
                    COUNT(DISTINCT s.id) as total_sessions,
                    COUNT(CASE WHEN a.status = 'present' THEN 1 END) as total_presents,
                    COUNT(CASE WHEN a.status = 'absent' THEN 1 END) as total_absents,
                    COUNT(CASE WHEN a.status = 'leave' THEN 1 END) as total_leaves
                  FROM sessions s 
                  LEFT JOIN " . $this->attendanceTable . " a ON s.id = a.session_id
                  WHERE s.course_id = ?";
        $stmt = $this->conn->prepare($query);
        $stmt->bind_param("i", $courseId);
        $stmt->execute();
        return $stmt->get_result()->fetch_assoc();
    }

    public function completeSession($sessionId) {
        $query = "UPDATE " . $this->sessionsTable . " SET status = 'completed' WHERE id = ?";
        $stmt = $this->conn->prepare($query);
        $stmt->bind_param("i", $sessionId);
        return $stmt->execute() ? ['success' => true] : ['success' => false];
    }

    public function deleteSession($sessionId) {
        $query = "DELETE FROM " . $this->sessionsTable . " WHERE id = ?";
        $stmt = $this->conn->prepare($query);
        $stmt->bind_param("i", $sessionId);
        return $stmt->execute() ? ['success' => true] : ['success' => false];
    }
}
