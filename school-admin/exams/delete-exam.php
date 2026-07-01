<?php
require_once $_SERVER['DOCUMENT_ROOT'] . '/schoolos/includes/security.php';
require_once __DIR__ . '/../../Super admin/config/database.php';

$school_id = $_SESSION['school_id'] ?? 0;
$exam_id = isset($_GET['id']) ? intval($_GET['id']) : 0;

if ($exam_id > 0) {
    $database = new Database();
    $conn = $database->getConnection();
    
    if ($conn) {
        try {
            // Check if exam exists and belongs to this school
            $stmt = $conn->prepare("SELECT id FROM exams WHERE id = :id AND school_id = :sid");
            $stmt->execute([':id' => $exam_id, ':sid' => $school_id]);
            
            if ($stmt->rowCount() > 0) {
                // Delete exam
                $delStmt = $conn->prepare("DELETE FROM exams WHERE id = :id AND school_id = :sid");
                $delStmt->execute([':id' => $exam_id, ':sid' => $school_id]);
                
                $_SESSION['message'] = "Exam deleted successfully.";
            } else {
                $_SESSION['message'] = "Exam not found or you don't have permission.";
            }
        } catch (PDOException $e) {
            $_SESSION['message'] = "Error deleting exam. It may have associated records.";
        }
    } else {
        $_SESSION['message'] = "Database connection failed.";
    }
}

header('Location: exam-list.php');
exit;
?>
