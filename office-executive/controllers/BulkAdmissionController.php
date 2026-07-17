<?php
require_once $_SERVER['DOCUMENT_ROOT'] . '/schoolos/includes/security.php';
require_once __DIR__ . '/../../Super admin/config/database.php';
require_once __DIR__ . '/../../school-admin/services/BulkAdmissionService.php';

class BulkAdmissionController {
    private $conn;
    private $service;
    private $school_id;

    public function __construct() {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        
        if (!isset($_SESSION['office_executive_id'])) {
            header('Location: /schoolos/office-executive/login.php');
            exit;
        }
        
        $this->school_id = $_SESSION['school_id'];
        $database = new Database();
        $this->conn = $database->getConnection();
        $this->service = new BulkAdmissionService($this->conn, $this->school_id);
    }

    public function handleRequest() {
        ini_set('memory_limit', '1024M');
        set_time_limit(600);
        $action = $_GET['action'] ?? ($_POST['action'] ?? '');
        
        try {
            switch ($action) {
                case 'download_template':
                    $this->downloadTemplate();
                    break;
                case 'upload_preview':
                    $this->uploadPreview();
                    break;
                case 'execute_import':
                    $this->executeImport();
                    break;
                case 'download_errors':
                    $this->downloadErrors();
                    break;
                case 'history':
                    $this->getHistory();
                    break;
                default:
                    // Load Main View (Handled by the router/page load directly)
                    break;
            }
        } catch (Exception $e) {
            echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
            exit;
        }
    }

    private function downloadTemplate() {
        $this->service->generateTemplate();
    }

    private function uploadPreview() {
        header('Content-Type: application/json');
        
        if (!isset($_FILES['import_file']) || $_FILES['import_file']['error'] !== UPLOAD_ERR_OK) {
            echo json_encode(['status' => 'error', 'message' => 'Please upload a valid Excel file.']);
            return;
        }
        
        $fileInfo = pathinfo($_FILES['import_file']['name']);
        if (strtolower($fileInfo['extension']) !== 'xlsx') {
            echo json_encode(['status' => 'error', 'message' => 'Only .xlsx files are allowed.']);
            return;
        }

        if ($_FILES['import_file']['size'] > 10 * 1024 * 1024) {
            echo json_encode(['status' => 'error', 'message' => 'File size exceeds 10MB limit.']);
            return;
        }

        $result = $this->service->parseAndValidateFile($_FILES['import_file']['tmp_name']);
        echo json_encode($result);
    }

    private function executeImport() {
        header('Content-Type: application/json');
        
        // Data usually passed as JSON or from session
        $data = json_decode(file_get_contents('php://input'), true);
        if (empty($data['records'])) {
            echo json_encode(['status' => 'error', 'message' => 'No valid records to import.']);
            return;
        }
        
        $fileName = $data['file_name'] ?? 'Import_' . date('Ymd_His') . '.xlsx';
        $adminId = $_SESSION['office_executive_id'];
        
        $result = $this->service->importValidRecords($data['records'], $fileName, $adminId);
        echo json_encode($result);
    }
    
    private function downloadErrors() {
        // Generates an excel with errors from session or passed array
        $errors = json_decode($_POST['errors_data'] ?? '[]', true);
        $this->service->generateErrorExcel($errors);
    }
    
    private function getHistory() {
        header('Content-Type: application/json');
        $logs = $this->service->getImportHistory();
        echo json_encode(['status' => 'success', 'data' => $logs]);
    }
}

if (basename($_SERVER['PHP_SELF']) == 'BulkAdmissionController.php') {
    $controller = new BulkAdmissionController();
    $controller->handleRequest();
}
