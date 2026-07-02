<?php
// Location: api/v1/controllers/finance/FinanceDashboardController.php

require_once __DIR__ . '/../../helpers/dashboard/ResponseHelper.php';
require_once __DIR__ . '/../../../../Super admin/config/database.php';

class FinanceDashboardController {
    
    private $conn;

    public function __construct() {
        $database = new Database();
        $this->conn = $database->getConnection();
    }

    /**
     * GET /api/v1/finance/dashboard
     */
    public function getDashboardData() {
        // Fallback to session if JWT middleware is not actively enforcing
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        $user_id = $_GET['user_id'] ?? $_SESSION['user_id'] ?? 0;
        $school_id = $_GET['school_id'] ?? $_SESSION['school_id'] ?? 0;

        if (!$user_id || !$school_id) {
            ResponseHelper::unauthorized("Invalid session or missing token parameters. Access required.");
        }

        try {
            // Data to be returned
            $data = [
                'fee_collection_today' => 0,
                'monthly_revenue' => 0,
                'total_pending_fees' => 0,
                'active_fee_structures' => 0,
                'recent_transactions' => []
            ];

            // Fee Collection Today
            $today = date('Y-m-d');
            $stmt = $this->conn->prepare("SELECT SUM(fp.amount) FROM fee_payments fp JOIN students s ON fp.student_id = s.id WHERE s.school_id = :sid AND fp.payment_date = :today");
            $stmt->bindParam(':sid', $school_id); 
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

            // Active Fee Structures
            $stmt = $this->conn->prepare("SELECT COUNT(*) FROM fee_structure WHERE school_id = :sid AND status = 'active'");
            $stmt->bindParam(':sid', $school_id);
            $stmt->execute();
            $data['active_fee_structures'] = (int) $stmt->fetchColumn();

            // Total Pending Fees (Required Fees - Paid Fees)
            // Simplified sum of all active fees for all students vs total paid (approximate dashboard metric)
            // Reusing logic seen in due-fees calculations
            $totalRequired = 0;
            $stmt = $this->conn->prepare("SELECT SUM(fs.amount) FROM fee_structure fs JOIN students s ON fs.class_id = s.class_id WHERE fs.school_id = :sid AND fs.status = 'active' AND s.status = 'active' AND s.school_id = :sid");
            $stmt->bindParam(':sid', $school_id);
            $stmt->execute();
            $totalRequired = (float) $stmt->fetchColumn() ?: 0;

            $totalPaid = 0;
            $stmt = $this->conn->prepare("SELECT SUM(fp.amount) FROM fee_payments fp JOIN students s ON fp.student_id = s.id WHERE s.school_id = :sid AND s.status = 'active'");
            $stmt->bindParam(':sid', $school_id);
            $stmt->execute();
            $totalPaid = (float) $stmt->fetchColumn() ?: 0;

            $data['total_pending_fees'] = max(0, $totalRequired - $totalPaid);

            // Recent Transactions
            $stmt = $this->conn->prepare("
                SELECT fp.id, fp.amount, fp.payment_date, fp.payment_mode, s.first_name, s.last_name, s.admission_no 
                FROM fee_payments fp 
                JOIN students s ON fp.student_id = s.id 
                WHERE s.school_id = :sid 
                ORDER BY fp.id DESC LIMIT 5
            ");
            $stmt->bindParam(':sid', $school_id);
            $stmt->execute();
            $data['recent_transactions'] = $stmt->fetchAll(PDO::FETCH_ASSOC);

            ResponseHelper::success("Finance dashboard data loaded successfully", $data);

        } catch (PDOException $e) {
            ResponseHelper::serverError("Database error occurred while fetching finance dashboard data.");
        }
    }
}

// For direct endpoint testing (Mock Router)
if (basename($_SERVER['PHP_SELF']) == 'FinanceDashboardController.php') {
    $controller = new FinanceDashboardController();
    $controller->getDashboardData();
}
?>
