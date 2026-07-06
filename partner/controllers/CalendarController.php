<?php
require_once $_SERVER['DOCUMENT_ROOT'] . '/schoolos/includes/security.php';
require_once __DIR__ . '/../../Super admin/config/database.php';
require_once $_SERVER['DOCUMENT_ROOT'] . '/schoolos/includes/auth_helper.php';

if (!isset($_SESSION['partner_id'])) {
    header("Location: ../login.php");
    exit;
}

class CalendarController {
    private $conn;
    private $partner_id;
    private $user_id;

    public function __construct() {
        $db = new Database();
        $this->conn = $db->getConnection();
        $this->partner_id = $_SESSION['partner_id'];
        $this->user_id = $_SESSION['user_id'];
    }

    public function handleRequest() {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            verify_csrf_token();
            $action = $_POST['action'] ?? '';

            if ($action === 'update_event_status') {
                $this->updateEventStatus();
            }
        }
    }

    private function updateEventStatus() {
        $event_id = $_POST['event_id'] ?? 0;
        $event_type = $_POST['event_type'] ?? '';
        $new_status = $_POST['new_status'] ?? '';
        
        if (!$event_id || !$event_type || !$new_status) {
            $_SESSION['error'] = "Invalid request.";
            header("Location: ../calendar.php");
            exit;
        }

        try {
            $table = ($event_type === 'demo') ? 'partner_demos' : 'partner_follow_ups';
            $actionWord = ($event_type === 'demo') ? 'Demo' : 'Follow-up';
            
            // Check ownership and get lead_id
            $stmtCheck = $this->conn->prepare("SELECT lead_id FROM $table WHERE id = ? AND partner_id = ?");
            $stmtCheck->execute([$event_id, $this->partner_id]);
            
            if ($stmtCheck->rowCount() === 0) {
                $_SESSION['error'] = "Event not found or unauthorized.";
                header("Location: ../calendar.php");
                exit;
            }
            
            $lead_id = $stmtCheck->fetchColumn();

            // Update status
            $stmtUpdate = $this->conn->prepare("UPDATE $table SET status = ? WHERE id = ?");
            $stmtUpdate->execute([$new_status, $event_id]);
            
            // Log to timeline
            $this->logTimeline($lead_id, 'Note', "$actionWord status updated to $new_status.", $this->user_id);
            
            $_SESSION['success'] = "Event updated successfully.";
            header("Location: ../calendar.php");
            exit;
        } catch (PDOException $e) {
            $_SESSION['error'] = "Database error: " . $e->getMessage();
            header("Location: ../calendar.php");
            exit;
        }
    }

    private function logTimeline($lead_id, $type, $description, $user_id) {
        $stmt = $this->conn->prepare("INSERT INTO partner_lead_timeline (lead_id, activity_type, description, created_by) VALUES (?, ?, ?, ?)");
        $stmt->execute([$lead_id, $type, $description, $user_id]);
    }
}

$controller = new CalendarController();
$controller->handleRequest();
?>
