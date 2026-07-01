<?php
require_once $_SERVER['DOCUMENT_ROOT'] . '/schoolos/includes/security.php';
require_once __DIR__ . '/../../Super admin/config/database.php';

if (!isset($_SESSION['school_id']) || !isset($_SESSION['teacher_id'])) {
    header("Location: ../../index.php");
    exit();
}

$assignment_id = $_GET['id'] ?? 0;
$teacher_id = $_SESSION['teacher_id'];
$school_id = $_SESSION['school_id'];

if ($assignment_id) {
    $database = new Database();
    $conn = $database->getConnection();
    
    if ($conn) {
        // Fetch to ensure it belongs to this teacher & get file path
        $stmt = $conn->prepare("SELECT file_path FROM assignments WHERE id = :id AND teacher_id = :tid AND school_id = :sid");
        $stmt->execute([':id' => $assignment_id, ':tid' => $teacher_id, ':sid' => $school_id]);
        $assignment = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($assignment) {
            // Delete file if exists
            if (!empty($assignment['file_path'])) {
                $file = __DIR__ . '/../../uploads/school_' . $school_id . '/assignments/' . $assignment['file_path'];
                if (file_exists($file)) {
                    unlink($file);
                }
            }
            
            // Delete record
            $del_stmt = $conn->prepare("DELETE FROM assignments WHERE id = :id");
            if ($del_stmt->execute([':id' => $assignment_id])) {
                $_SESSION['success'] = "Assignment deleted successfully.";
            } else {
                $_SESSION['success'] = "Failed to delete assignment.";
            }
        }
    }
}

header("Location: index.php");
exit();
