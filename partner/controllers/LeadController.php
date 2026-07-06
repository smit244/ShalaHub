<?php
require_once $_SERVER['DOCUMENT_ROOT'] . '/schoolos/includes/security.php';
require_once __DIR__ . '/../../Super admin/config/database.php';
require_once $_SERVER['DOCUMENT_ROOT'] . '/schoolos/includes/auth_helper.php';

if (!isset($_SESSION['partner_id']) || !isset($_SESSION['user_id'])) {
    header("Location: ../login.php");
    exit;
}

class LeadController {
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

            switch ($action) {
                case 'create':
                    $this->createLead();
                    break;
                case 'update':
                    $this->updateLead();
                    break;
                case 'add_timeline':
                    $this->addTimeline();
                    break;
                case 'update_status':
                    $this->updateStatus();
                    break;
                case 'schedule_demo':
                    $this->scheduleDemo();
                    break;
                case 'schedule_followup':
                    $this->scheduleFollowup();
                    break;
                case 'convert_lead':
                    $this->convertLead();
                    break;
            }
        } elseif ($_SERVER['REQUEST_METHOD'] === 'GET') {
            $action = $_GET['action'] ?? '';
            if ($action === 'delete') {
                $this->deleteLead();
            }
        }
    }
    
    private function scheduleDemo() {
        $lead_id = $_POST['lead_id'] ?? 0;
        
        try {
            $stmt = $this->conn->prepare("
                INSERT INTO partner_demos (partner_id, lead_id, scheduled_date, scheduled_time, meeting_link, presenter_name, agenda, status)
                VALUES (?, ?, ?, ?, ?, ?, ?, 'Pending')
            ");
            $stmt->execute([
                $this->partner_id,
                $lead_id,
                $_POST['scheduled_date'],
                $_POST['scheduled_time'],
                $_POST['meeting_link'] ?? null,
                $_POST['presenter_name'] ?? null,
                $_POST['agenda'] ?? null
            ]);
            
            $formatted_time = date('M d, Y h:i A', strtotime($_POST['scheduled_date'] . ' ' . $_POST['scheduled_time']));
            $this->logTimeline($lead_id, 'Meeting', "Demo scheduled for $formatted_time", $this->user_id);
            
            // Phase 11: Gamification Points for Demo
            require_once __DIR__ . '/../services/GamificationService.php';
            $gService = new GamificationService($this->conn);
            $gService->awardPoints($this->partner_id, 'Demo', 50, 'Demo Scheduled', $lead_id);

            
            $_SESSION['success'] = "Demo scheduled successfully.";
        } catch (PDOException $e) {
            $_SESSION['error'] = "Database error: " . $e->getMessage();
        }
        header("Location: ../leads/view.php?id=" . $lead_id);
        exit;
    }
    
    private function scheduleFollowup() {
        $lead_id = $_POST['lead_id'] ?? 0;
        
        try {
            $stmt = $this->conn->prepare("
                INSERT INTO partner_follow_ups (partner_id, lead_id, follow_up_type, priority, scheduled_date, scheduled_time, notes, status)
                VALUES (?, ?, ?, ?, ?, ?, ?, 'Pending')
            ");
            $stmt->execute([
                $this->partner_id,
                $lead_id,
                $_POST['follow_up_type'],
                $_POST['priority'],
                $_POST['scheduled_date'],
                $_POST['scheduled_time'],
                $_POST['notes'] ?? null
            ]);
            
            $formatted_time = date('M d, Y h:i A', strtotime($_POST['scheduled_date'] . ' ' . $_POST['scheduled_time']));
            $this->logTimeline($lead_id, 'Call', "{$_POST['follow_up_type']} Follow-up scheduled for $formatted_time", $this->user_id);
            
            $_SESSION['success'] = "Follow-up scheduled successfully.";
        } catch (PDOException $e) {
            $_SESSION['error'] = "Database error: " . $e->getMessage();
        }
        header("Location: ../leads/view.php?id=" . $lead_id);
        exit;
    }
    
    private function convertLead() {
        require_once __DIR__ . '/../services/SchoolConversionService.php';
        
        $lead_id = $_POST['lead_id'] ?? 0;
        
        $service = new SchoolConversionService($this->conn, $this->partner_id, $this->user_id);
        
        $data = [
            'school_name' => trim($_POST['school_name'] ?? ''),
            'school_code' => trim($_POST['school_code'] ?? ''),
            'admin_email' => trim($_POST['admin_email'] ?? ''),
            'admin_mobile' => trim($_POST['admin_mobile'] ?? ''),
            'plan_name' => $_POST['plan_name'] ?? '',
            'amount' => $_POST['amount'] ?? 0,
            'start_date' => $_POST['start_date'] ?? '',
            'end_date' => $_POST['end_date'] ?? '',
            'student_capacity' => $_POST['student_capacity'] ?? 0,
            'gateway_name' => $_POST['gateway_name'] ?? ''
        ];
        
        $result = $service->convertLead($lead_id, $data);
        
        if ($result['success']) {
            $_SESSION['success'] = $result['message'];
        } else {
            $_SESSION['error'] = $result['message'];
        }
        
        header("Location: ../leads/view.php?id=" . $lead_id);
        exit;
    }

    private function createLead() {
        // Prevent Duplicates globally by School Name + City
        $school_name = trim($_POST['school_name'] ?? '');
        $city = trim($_POST['city'] ?? '');
        
        $stmtCheck = $this->conn->prepare("SELECT id FROM partner_leads WHERE school_name = ? AND city = ? AND deleted_at IS NULL LIMIT 1");
        $stmtCheck->execute([$school_name, $city]);
        
        if ($stmtCheck->rowCount() > 0) {
            $_SESSION['error'] = "A lead for this school in this city already exists in the system.";
            header("Location: ../leads/create.php");
            exit;
        }

        try {
            $this->conn->beginTransaction();

            $stmt = $this->conn->prepare("
                INSERT INTO partner_leads 
                (partner_id, school_name, principal_name, contact_person, mobile, email, city, state, address, 
                 school_type, student_strength, current_erp, interested_modules, source, priority, status)
                VALUES 
                (:pid, :sn, :pn, :cp, :mob, :em, :cit, :st, :add, :stype, :ss, :erp, :mod, :src, :pri, 'New')
            ");

            $stmt->execute([
                ':pid' => $this->partner_id,
                ':sn' => $school_name,
                ':pn' => $_POST['principal_name'] ?? null,
                ':cp' => $_POST['contact_person'] ?? null,
                ':mob' => $_POST['mobile'] ?? '',
                ':em' => $_POST['email'] ?? null,
                ':cit' => $city,
                ':st' => $_POST['state'] ?? null,
                ':add' => $_POST['address'] ?? null,
                ':stype' => $_POST['school_type'] ?? null,
                ':ss' => !empty($_POST['student_strength']) ? $_POST['student_strength'] : null,
                ':erp' => $_POST['current_erp'] ?? null,
                ':mod' => $_POST['interested_modules'] ?? null,
                ':src' => $_POST['source'] ?? 'Other',
                ':pri' => $_POST['priority'] ?? 'Medium'
            ]);

            $lead_id = $this->conn->lastInsertId();

            // Log timeline
            $this->logTimeline($lead_id, 'Created', "Lead captured by Partner.", $this->user_id);

            // Phase 11: Gamification Points for New Lead
            require_once __DIR__ . '/../services/GamificationService.php';
            $gService = new GamificationService($this->conn);
            $gService->awardPoints($this->partner_id, 'Lead', 10, 'New Lead Added', $lead_id);

            // Send Email Notification
            require_once __DIR__ . '/../services/PartnerEmailService.php';
            $emailService = new PartnerEmailService($this->conn);
            $emailService->sendLeadCreatedEmail($this->partner_id, $school_name);

            $this->conn->commit();
            $_SESSION['success'] = "Lead successfully added.";
            header("Location: ../leads/view.php?id=" . $lead_id);
            exit;
        } catch (PDOException $e) {
            $this->conn->rollBack();
            $_SESSION['error'] = "Database error: " . $e->getMessage();
            header("Location: ../leads/create.php");
            exit;
        }
    }
    
    private function updateLead() {
        $lead_id = $_POST['lead_id'] ?? 0;
        $school_name = trim($_POST['school_name'] ?? '');
        
        try {
            $stmt = $this->conn->prepare("
                UPDATE partner_leads SET
                school_name = :sn, principal_name = :pn, contact_person = :cp
                WHERE id = :id AND partner_id = :pid
            ");
            $stmt->execute([
                ':sn' => $school_name,
                ':pn' => $_POST['principal_name'] ?? null,
                ':cp' => $_POST['contact_person'] ?? null,
                ':id' => $lead_id,
                ':pid' => $this->partner_id
            ]);
            
            $this->logTimeline($lead_id, 'Note', 'Lead basic details updated.', $this->user_id);
            $_SESSION['success'] = "Lead updated successfully.";
            header("Location: ../leads/view.php?id=" . $lead_id);
            exit;
        } catch (PDOException $e) {
            $_SESSION['error'] = "Database error: " . $e->getMessage();
            header("Location: ../leads/edit.php?id=" . $lead_id);
            exit;
        }
    }
    
    private function updateStatus() {
        // Update Status and log timeline
        $lead_id = $_POST['lead_id'] ?? 0;
        $status = $_POST['status'] ?? 'New';
        
        $stmt = $this->conn->prepare("UPDATE partner_leads SET status = ? WHERE id = ? AND partner_id = ?");
        $stmt->execute([$status, $lead_id, $this->partner_id]);
        
        if ($stmt->rowCount() > 0) {
            $this->logTimeline($lead_id, 'Status Changed', "Status updated to $status", $this->user_id);
            $_SESSION['success'] = "Status updated to $status.";
        }
        
        header("Location: ../leads/view.php?id=" . $lead_id);
        exit;
    }
    
    private function addTimeline() {
        $lead_id = $_POST['lead_id'] ?? 0;
        $activity = $_POST['activity_type'] ?? 'Note';
        $desc = $_POST['description'] ?? '';
        
        // Verify ownership
        $check = $this->conn->prepare("SELECT id FROM partner_leads WHERE id = ? AND partner_id = ?");
        $check->execute([$lead_id, $this->partner_id]);
        if ($check->rowCount() > 0) {
            $this->logTimeline($lead_id, $activity, $desc, $this->user_id);
            $_SESSION['success'] = "Activity logged successfully.";
        }
        
        header("Location: ../leads/view.php?id=" . $lead_id);
        exit;
    }

    private function deleteLead() {
        $lead_id = $_GET['id'] ?? 0;
        // Soft delete
        $stmt = $this->conn->prepare("UPDATE partner_leads SET deleted_at = NOW() WHERE id = ? AND partner_id = ?");
        $stmt->execute([$lead_id, $this->partner_id]);
        
        $_SESSION['success'] = "Lead moved to trash.";
        header("Location: ../leads/index.php");
        exit;
    }

    private function logTimeline($lead_id, $type, $description, $user_id) {
        $stmt = $this->conn->prepare("INSERT INTO partner_lead_timeline (lead_id, activity_type, description, created_by) VALUES (?, ?, ?, ?)");
        $stmt->execute([$lead_id, $type, $description, $user_id]);
    }
}

$controller = new LeadController();
$controller->handleRequest();
?>
