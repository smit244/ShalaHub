<?php
// Location: api/v1/controllers/student/StudentProfileController.php

require_once __DIR__ . '/../../helpers/dashboard/ResponseHelper.php';
require_once __DIR__ . '/../../../../Super admin/config/database.php';

class StudentProfileController {
    
    private $conn;

    public function __construct() {
        $database = new Database();
        $this->conn = $database->getConnection();
    }

    /**
     * GET /api/v1/student/profile
     */
    public function getProfile() {
        // In a real API, these would come from the JWT middleware.
        // For testing, we fallback to session if available.
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        $student_profile_id = $_GET['student_profile_id'] ?? $_SESSION['student_profile_id'] ?? 0;
        $school_id = $_GET['school_id'] ?? $_SESSION['school_id'] ?? 0;

        if (!$student_profile_id || !$school_id) {
            ResponseHelper::unauthorized("Invalid session or missing token parameters.");
        }

        try {
            $stmt = $this->conn->prepare("
                SELECT 
                    s.id, s.first_name, s.last_name, s.email, s.mobile, 
                    s.admission_no, s.roll_no, s.dob, s.gender, s.blood_group,
                    s.address, s.status,
                    c.class_name, 
                    sec.section_name, 
                    u.photo as user_photo,
                    s.photo as student_photo
                FROM students s
                LEFT JOIN classes c ON s.class_id = c.id
                LEFT JOIN sections sec ON s.section_id = sec.id
                JOIN users u ON s.email = u.email
                WHERE s.id = :id AND s.school_id = :sid
                LIMIT 1
            ");
            
            $stmt->bindParam(':id', $student_profile_id);
            $stmt->bindParam(':sid', $school_id);
            $stmt->execute();
            
            $student = $stmt->fetch(PDO::FETCH_ASSOC);

            if ($student) {
                // Determine the correct photo path (Mobile apps prefer absolute URLs, but we return relative for now)
                $photoPath = !empty($student['student_photo']) ? $student['student_photo'] : $student['user_photo'];
                $photoUrl = null;
                if (!empty($photoPath)) {
                    $photoUrl = "/schoolos/uploads/school_{$school_id}/profiles/{$photoPath}";
                }

                $data = [
                    'id' => $student['id'],
                    'first_name' => $student['first_name'],
                    'last_name' => $student['last_name'],
                    'email' => $student['email'],
                    'mobile' => $student['mobile'],
                    'admission_no' => $student['admission_no'],
                    'roll_no' => $student['roll_no'],
                    'date_of_birth' => $student['dob'],
                    'gender' => $student['gender'],
                    'blood_group' => $student['blood_group'],
                    'address' => $student['address'],
                    'status' => $student['status'],
                    'academic' => [
                        'class_name' => $student['class_name'] ?? 'N/A',
                        'section_name' => $student['section_name'] ?? 'N/A'
                    ],
                    'photo_url' => $photoUrl
                ];

                ResponseHelper::success("Profile fetched successfully", $data);
            } else {
                ResponseHelper::error("Student profile not found.", 404);
            }

        } catch (PDOException $e) {
            ResponseHelper::serverError("Database error occurred while fetching profile.");
        }
    }
}

// For direct endpoint testing (Mock Router)
if (basename($_SERVER['PHP_SELF']) == 'StudentProfileController.php') {
    $controller = new StudentProfileController();
    $controller->getProfile();
}
?>
