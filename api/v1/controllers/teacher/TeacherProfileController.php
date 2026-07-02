<?php
// Location: api/v1/controllers/teacher/TeacherProfileController.php

require_once __DIR__ . '/../../helpers/dashboard/ResponseHelper.php';
require_once __DIR__ . '/../../../../Super admin/config/database.php';

class TeacherProfileController {
    
    private $conn;

    public function __construct() {
        $database = new Database();
        $this->conn = $database->getConnection();
    }

    /**
     * GET /api/v1/teacher/profile
     */
    public function getProfile() {
        // In a real API, these would come from the JWT middleware.
        // For testing, we fallback to session if available.
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        $teacher_id = $_GET['teacher_id'] ?? $_SESSION['teacher_id'] ?? 0;
        $school_id = $_GET['school_id'] ?? $_SESSION['school_id'] ?? 0;

        if (!$teacher_id || !$school_id) {
            ResponseHelper::unauthorized("Invalid session or missing token parameters.");
        }

        try {
            // Fetch teacher details joining with users table (reused from my-profile/index.php)
            $stmt = $this->conn->prepare("
                SELECT t.id, t.first_name, t.last_name, t.email, t.phone, t.employee_id, 
                       t.dob, t.gender, t.blood_group, t.address, t.qualifications, t.status,
                       t.photo as teacher_photo, u.photo as user_photo, u.name as user_name 
                FROM teachers t
                JOIN users u ON t.email = u.email
                WHERE t.id = :tid AND t.school_id = :sid 
                LIMIT 1
            ");
            $stmt->bindParam(':tid', $teacher_id);
            $stmt->bindParam(':sid', $school_id);
            $stmt->execute();
            $teacher = $stmt->fetch(PDO::FETCH_ASSOC);

            if ($teacher) {
                // Fetch assigned classes & subjects (reused from my-profile/index.php)
                $assigned_subjects = [];
                $subStmt = $this->conn->prepare("
                    SELECT c.class_name, sub.subject_name
                    FROM teacher_subjects ts
                    JOIN classes c ON ts.class_id = c.id
                    JOIN subjects sub ON ts.subject_id = sub.id
                    WHERE ts.teacher_id = :tid
                    ORDER BY c.class_name ASC, sub.subject_name ASC
                ");
                $subStmt->bindParam(':tid', $teacher_id);
                $subStmt->execute();
                $assigned_subjects = $subStmt->fetchAll(PDO::FETCH_ASSOC);

                // Determine the correct photo path
                $photoPath = !empty($teacher['teacher_photo']) ? $teacher['teacher_photo'] : $teacher['user_photo'];
                $photoUrl = null;
                if (!empty($photoPath)) {
                    $photoUrl = "/schoolos/uploads/school_{$school_id}/profiles/{$photoPath}";
                }

                $data = [
                    'id' => $teacher['id'],
                    'first_name' => $teacher['first_name'],
                    'last_name' => $teacher['last_name'],
                    'email' => $teacher['email'],
                    'phone' => $teacher['phone'],
                    'employee_id' => $teacher['employee_id'],
                    'date_of_birth' => $teacher['dob'],
                    'gender' => $teacher['gender'],
                    'blood_group' => $teacher['blood_group'],
                    'address' => $teacher['address'],
                    'qualifications' => $teacher['qualifications'],
                    'status' => $teacher['status'],
                    'photo_url' => $photoUrl,
                    'assigned_subjects' => $assigned_subjects
                ];

                ResponseHelper::success("Teacher profile fetched successfully", $data);
            } else {
                ResponseHelper::error("Teacher profile not found.", 404);
            }

        } catch (PDOException $e) {
            ResponseHelper::serverError("Database error occurred while fetching teacher profile.");
        }
    }
}

// For direct endpoint testing (Mock Router)
if (basename($_SERVER['PHP_SELF']) == 'TeacherProfileController.php') {
    $controller = new TeacherProfileController();
    $controller->getProfile();
}
?>
