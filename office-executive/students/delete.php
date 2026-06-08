<?php
require_once $_SERVER['DOCUMENT_ROOT'] . '/shalahub/includes/security.php';
require_once __DIR__ . '/../../Super admin/config/database.php';

if (!isset($_SESSION['school_admin_id'])) {
    header("Location: ../login.php");
    exit;
}

$school_id = $_SESSION['school_id'] ?? 0;
$student_id = $_GET['id'] ?? 0;

if ($student_id) {
    $database = new Database();
    $conn = $database->getConnection();

    if ($conn) {
        try {
            // Delete the student ensuring they belong to the current school admin
            $query = "DELETE FROM students WHERE id = :id AND school_id = :sid";
            $stmt = $conn->prepare($query);
            $stmt->bindParam(':id', $student_id);
            $stmt->bindParam(':sid', $school_id);
            $stmt->execute();
            
            if ($stmt->rowCount() > 0) {
                $_SESSION['success'] = "Student deleted successfully.";
            } else {
                $_SESSION['error'] = "Student not found or you don't have permission to delete.";
            }
        } catch (PDOException $e) {
            $_SESSION['error'] = "Error deleting student. They might have dependent records (fees, exams).";
        }
    }
}

header("Location: index.php");
exit;
?>
