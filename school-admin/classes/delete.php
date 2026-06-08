<?php
require_once $_SERVER['DOCUMENT_ROOT'] . '/shalahub/includes/security.php';
require_once __DIR__ . '/../../Super admin/config/database.php';

$school_id = $_SESSION['school_id'] ?? 0;
$class_id = $_GET['id'] ?? null;

if (!$school_id || !$class_id) {
    header('Location: index.php');
    exit;
}

$database = new Database();
$conn = $database->getConnection();

if ($conn) {
    try {
        // First check if the class exists and belongs to the school
        $checkStmt = $conn->prepare("SELECT id FROM classes WHERE id = :id AND school_id = :sid");
        $checkStmt->bindParam(':id', $class_id);
        $checkStmt->bindParam(':sid', $school_id);
        $checkStmt->execute();
        
        if ($checkStmt->rowCount() > 0) {
            // Delete associated sections first (if desired/required depending on foreign keys)
            // But usually we can let the database handle cascade, or manually handle it.
            $delSections = $conn->prepare("DELETE FROM sections WHERE class_id = :id");
            $delSections->bindParam(':id', $class_id);
            $delSections->execute();

            // Delete the class record
            $stmt = $conn->prepare("DELETE FROM classes WHERE id = :id AND school_id = :sid");
            $stmt->bindParam(':id', $class_id);
            $stmt->bindParam(':sid', $school_id);
            $stmt->execute();
            
            $_SESSION['success'] = "Class and its associated sections deleted successfully!";
        } else {
            $_SESSION['error'] = "Class not found or access denied.";
        }
    } catch (PDOException $e) {
        $_SESSION['error'] = "Cannot delete this class because it is linked to other records (like students or exams).";
    }
} else {
    $_SESSION['error'] = "Database connection failed.";
}

header('Location: index.php');
exit;
