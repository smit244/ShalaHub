<?php
// Location: api/v1/controllers/office/OfficeDashboardController.php

require_once __DIR__ . '/../../helpers/dashboard/ResponseHelper.php';
require_once __DIR__ . '/../../../../Super admin/config/database.php';

class OfficeDashboardController {
    
    private $conn;

    public function __construct() {
        $database = new Database();
        $this->conn = $database->getConnection();
    }

    /**
     * GET /api/v1/office/dashboard
     */
    public function getDashboardData() {
        // Fallback to session if JWT middleware is not actively enforcing
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        $office_executive_id = $_GET['office_executive_id'] ?? $_SESSION['office_executive_id'] ?? 0;
        $school_id = $_GET['school_id'] ?? $_SESSION['school_id'] ?? 0;

        if (!$office_executive_id || !$school_id) {
            ResponseHelper::unauthorized("Invalid session or missing token parameters. Office Executive access required.");
        }

        try {
            // Data to be returned
            $data = [
                'total_students' => 0,
                'total_teachers' => 0,
                'fee_collection_today' => 0,
                'monthly_revenue' => 0,
                'upcoming_exams_count' => 0,
                'recent_admissions' => [],
                'latest_notices' => []
            ];

            // Total Students
            $stmt = $this->conn->prepare("SELECT COUNT(*) FROM students WHERE school_id = :sid AND status = 'active'");
            $stmt->bindParam(':sid', $school_id); 
            $stmt->execute();
            $data['total_students'] = (int) $stmt->fetchColumn();

            // Total Teachers
            $stmt = $this->conn->prepare("SELECT COUNT(*) FROM teachers WHERE school_id = :sid AND status = 'active'");
            $stmt->bindParam(':sid', $school_id); 
            $stmt->execute();
            $data['total_teachers'] = (int) $stmt->fetchColumn();

            // Fee Collection Today
            $today = date('Y-m-d');
            $stmt = $this->conn->prepare("SELECT SUM(fp.amount) FROM fee_payments fp JOIN students s ON fp.student_id = s.id WHERE s.school_id = :sid AND fp.payment_date = :today");
            $stmt->bindParam(':sid', $school_id); 
            $stmt->bindParam(':today', $today); 
            $stmt->execute();
            $data['fee_collection_today'] = (float) $stmt->fetchColumn() ?: 0;

            // Monthly Revenue
            $currentMonth = date('m'); 
            $currentYear = date('Y');
            $stmt = $this->conn->prepare("SELECT SUM(fp.amount) FROM fee_payments fp JOIN students s ON fp.student_id = s.id WHERE s.school_id = :sid AND MONTH(fp.payment_date) = :m AND YEAR(fp.payment_date) = :y");
            $stmt->bindParam(':sid', $school_id); 
            $stmt->bindParam(':m', $currentMonth); 
            $stmt->bindParam(':y', $currentYear);
            $stmt->execute(); 
            $data['monthly_revenue'] = (float) $stmt->fetchColumn() ?: 0;

            // Recent Admissions
            $stmt = $this->conn->prepare("SELECT id, first_name, last_name, admission_no, email FROM students WHERE school_id = :sid ORDER BY id DESC LIMIT 5");
            $stmt->bindParam(':sid', $school_id); 
            $stmt->execute();
            $data['recent_admissions'] = $stmt->fetchAll(PDO::FETCH_ASSOC);

            // Upcoming Exams
            $stmt = $this->conn->prepare("SELECT COUNT(*) FROM exams WHERE school_id = :sid AND exam_date >= :today");
            $stmt->bindParam(':sid', $school_id); 
            $stmt->bindParam(':today', $today); 
            $stmt->execute();
            $data['upcoming_exams_count'] = (int) $stmt->fetchColumn();

            // Latest Notices
            $stmt = $this->conn->prepare("SELECT id, title, date FROM notices WHERE school_id = :sid ORDER BY date DESC LIMIT 4");
            $stmt->bindParam(':sid', $school_id); 
            $stmt->execute();
            $data['latest_notices'] = $stmt->fetchAll(PDO::FETCH_ASSOC);

            ResponseHelper::success("Dashboard data loaded successfully", $data);

        } catch (PDOException $e) {
            ResponseHelper::serverError("Database error occurred while fetching dashboard data.");
        }
    }
}

// For direct endpoint testing (Mock Router)
if (basename($_SERVER['PHP_SELF']) == 'OfficeDashboardController.php') {
    $controller = new OfficeDashboardController();
    $controller->getDashboardData();
}
?>
