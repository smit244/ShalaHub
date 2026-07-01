<?php
require_once $_SERVER['DOCUMENT_ROOT'] . '/schoolos/includes/security.php';
require_once __DIR__ . '/../../Super admin/config/database.php';

if (!isset($_SESSION['office_executive_id'])) {
    header("Location: ../login.php");
    exit;
}

$school_id = $_SESSION['school_id'] ?? 0;
$teacher_id = $_GET['id'] ?? 0;

if ($teacher_id) {
    $database = new Database();
    $conn = $database->getConnection();

    if ($conn) {
        try {
            $query = "DELETE FROM teachers WHERE id = :id AND school_id = :sid";
            $stmt = $conn->prepare($query);
            $stmt->bindParam(':id', $teacher_id);
            $stmt->bindParam(':sid', $school_id);
            $stmt->execute();
            
            if ($stmt->rowCount() > 0) {
                $_SESSION['success'] = "Teacher deleted successfully.";
            } else {
                $_SESSION['error'] = "Teacher not found or you don't have permission to delete.";
            }
        } catch (PDOException $e) {
            $_SESSION['error'] = "Error deleting teacher. They might have dependent records.";
        }
    }
}

header("Location: index.php");
exit;
?>
