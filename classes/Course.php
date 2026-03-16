<?php
require '../config/Database.php';

class Course {
    private $conn;
    private $table = 'courses';

    public function __construct() {
        $db = new Database();
        $this->conn = $db->connect();
    }

    public function createCourse($facultyId, $courseCode, $courseName, $description, $credits, $maxStudents, $threshold) {
        $checkQuery = "SELECT * FROM " . $this->table . " WHERE course_code = ?";
        $stmt = $this->conn->prepare($checkQuery);
        $stmt->bind_param("s", $courseCode);
        $stmt->execute();

        if ($stmt->get_result()->num_rows > 0) {
            return ['success' => false, 'message' => 'Course code already exists'];
        }

        $query = "INSERT INTO " . $this->table . " (faculty_id, course_code, course_name, description, credits, max_students, attendance_threshold) 
                  VALUES (?, ?, ?, ?, ?, ?, ?)";
        $stmt = $this->conn->prepare($query);
        $stmt->bind_param("issssii", $facultyId, $courseCode, $courseName, $description, $credits, $maxStudents, $threshold);

        if ($stmt->execute()) {
            return ['success' => true, 'message' => 'Course created', 'course_id' => $this->conn->insert_id];
        } else {
            return ['success' => false, 'message' => 'Course creation failed'];
        }
    }

    public function getCoursesByFaculty($facultyId) {
        $query = "SELECT * FROM " . $this->table . " WHERE faculty_id = ? ORDER BY created_at DESC";
        $stmt = $this->conn->prepare($query);
        $stmt->bind_param("i", $facultyId);
        $stmt->execute();
        return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    }

    public function getAllAvailableCourses() {
        $query = "SELECT c.*, u.name as faculty_name, u.email as faculty_email FROM " . $this->table . " c 
                  JOIN users u ON c.faculty_id = u.id ORDER BY c.created_at DESC";
        $stmt = $this->conn->prepare($query);
        $stmt->execute();
        return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    }

    public function getCourseById($courseId) {
        $query = "SELECT c.*, u.name as faculty_name FROM " . $this->table . " c 
                  JOIN users u ON c.faculty_id = u.id WHERE c.id = ?";
        $stmt = $this->conn->prepare($query);
        $stmt->bind_param("i", $courseId);
        $stmt->execute();
        return $stmt->get_result()->fetch_assoc();
    }

    public function updateCourse($courseId, $courseName, $description, $credits, $maxStudents, $threshold) {
        $query = "UPDATE " . $this->table . " SET course_name = ?, description = ?, credits = ?, max_students = ?, attendance_threshold = ? WHERE id = ?";
        $stmt = $this->conn->prepare($query);
        $stmt->bind_param("sssiii", $courseName, $description, $credits, $maxStudents, $threshold, $courseId);
        
        return $stmt->execute() ? ['success' => true, 'message' => 'Course updated'] : ['success' => false, 'message' => 'Update failed'];
    }

    public function deleteCourse($courseId) {
        $query = "DELETE FROM " . $this->table . " WHERE id = ?";
        $stmt = $this->conn->prepare($query);
        $stmt->bind_param("i", $courseId);
        
        return $stmt->execute() ? ['success' => true, 'message' => 'Course deleted'] : ['success' => false, 'message' => 'Deletion failed'];
    }

    public function getStudentsByCourse($courseId) {
        $query = "SELECT u.*, ce.enrollment_status, ce.enrolled_date FROM users u 
                  JOIN course_enrollments ce ON u.id = ce.student_id 
                  WHERE ce.course_id = ? AND ce.enrollment_status = 'approved'";
        $stmt = $this->conn->prepare($query);
        $stmt->bind_param("i", $courseId);
        $stmt->execute();
        return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    }

    public function getEnrollmentRequests($courseId) {
        $query = "SELECT u.*, ce.id as enrollment_id, ce.enrollment_status FROM users u 
                  JOIN course_enrollments ce ON u.id = ce.student_id 
                  WHERE ce.course_id = ? AND ce.enrollment_status = 'pending'";
        $stmt = $this->conn->prepare($query);
        $stmt->bind_param("i", $courseId);
        $stmt->execute();
        return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    }

    public function approveEnrollment($enrollmentId) {
        $query = "UPDATE course_enrollments SET enrollment_status = 'approved' WHERE id = ?";
        $stmt = $this->conn->prepare($query);
        $stmt->bind_param("i", $enrollmentId);
        return $stmt->execute() ? ['success' => true, 'message' => 'Enrollment approved'] : ['success' => false];
    }

    public function rejectEnrollment($enrollmentId) {
        $query = "UPDATE course_enrollments SET enrollment_status = 'rejected' WHERE id = ?";
        $stmt = $this->conn->prepare($query);
        $stmt->bind_param("i", $enrollmentId);
        return $stmt->execute() ? ['success' => true, 'message' => 'Enrollment rejected'] : ['success' => false];
    }

    public function requestCourseJoin($courseId, $studentId) {
        $checkQuery = "SELECT * FROM course_enrollments WHERE course_id = ? AND student_id = ?";
        $stmt = $this->conn->prepare($checkQuery);
        $stmt->bind_param("ii", $courseId, $studentId);
        $stmt->execute();

        if ($stmt->get_result()->num_rows > 0) {
            return ['success' => false, 'message' => 'Already requested or enrolled'];
        }

        $query = "INSERT INTO course_enrollments (course_id, student_id, enrollment_status) VALUES (?, ?, 'pending')";
        $stmt = $this->conn->prepare($query);
        $stmt->bind_param("ii", $courseId, $studentId);

        return $stmt->execute() ? ['success' => true, 'message' => 'Request sent'] : ['success' => false, 'message' => 'Request failed'];
    }

    public function getStudentCourses($studentId) {
        $query = "SELECT c.*, u.name as faculty_name, ce.enrollment_status FROM courses c 
                  JOIN course_enrollments ce ON c.id = ce.course_id 
                  JOIN users u ON c.faculty_id = u.id 
                  WHERE ce.student_id = ? AND ce.enrollment_status = 'approved'
                  ORDER BY c.created_at DESC";
        $stmt = $this->conn->prepare($query);
        $stmt->bind_param("i", $studentId);
        $stmt->execute();
        return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    }

    public function getStudentEnrollmentRequests($studentId) {
        $query = "SELECT c.*, ce.id as enrollment_id, ce.enrollment_status FROM courses c 
                  JOIN course_enrollments ce ON c.id = ce.course_id 
                  WHERE ce.student_id = ? AND ce.enrollment_status IN ('pending', 'rejected')
                  ORDER BY ce.enrolled_date DESC";
        $stmt = $this->conn->prepare($query);
        $stmt->bind_param("i", $studentId);
        $stmt->execute();
        return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    }
}
