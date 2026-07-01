<?php
require_once $_SERVER['DOCUMENT_ROOT'] . '/schoolos/includes/security.php';
require_once __DIR__ . '/../../Super admin/config/database.php';

$school_id = $_SESSION['school_id'] ?? 0;
$teacher_id = $_SESSION['teacher_id'] ?? 0;
$id = $_GET['id'] ?? 0;

if (!$school_id || !$teacher_id || !$id) {
    $_SESSION['error'] = "Invalid request.";
    header("Location: index.php");
    exit;
}

$database = new Database();
$conn = $database->getConnection();

if ($conn) {
    try {
        // Fetch the file path to delete it
        $stmt = $conn->prepare("SELECT file_path FROM syllabus WHERE id = :id AND teacher_id = :tid AND school_id = :sid");
        $stmt->execute([':id' => $id, ':tid' => $teacher_id, ':sid' => $school_id]);
        $syllabus = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($syllabus) {
            // Delete file if exists
            if (!empty($syllabus['file_path'])) {
                $file = __DIR__ . '/../../uploads/school_' . $school_id . '/syllabus/' . $syllabus['file_path'];
                if (file_exists($file)) {
                    unlink($file);
                }
            }

            // Delete record
            $deleteStmt = $conn->prepare("DELETE FROM syllabus WHERE id = :id AND teacher_id = :tid AND school_id = :sid");
            if ($deleteStmt->execute([':id' => $id, ':tid' => $teacher_id, ':sid' => $school_id])) {
                $_SESSION['success'] = "Syllabus deleted successfully.";
            } else {
                $_SESSION['error'] = "Failed to delete syllabus.";
            }
        } else {
            $_SESSION['error'] = "Syllabus not found or access denied.";
        }
    } catch (PDOException $e) {
        $_SESSION['error'] = "Database error: " . $e->getMessage();
    }
} else {
    $_SESSION['error'] = "Database connection failed.";
}

header("Location: index.php");
exit;
