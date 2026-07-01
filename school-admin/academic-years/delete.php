<?php
require_once $_SERVER['DOCUMENT_ROOT'] . '/schoolos/includes/security.php';
require_once __DIR__ . '/../../Super admin/config/database.php';

$school_id = $_SESSION['school_id'] ?? 0;
$year_id = $_GET['id'] ?? null;

if (!$school_id || !$year_id) {
    header('Location: index.php');
    exit;
}

$database = new Database();
$conn = $database->getConnection();

if ($conn) {
    try {
        // First check if the academic year exists and belongs to the school
        $checkStmt = $conn->prepare("SELECT id FROM academic_years WHERE id = :id AND school_id = :sid");
        $checkStmt->bindParam(':id', $year_id);
        $checkStmt->bindParam(':sid', $school_id);
        $checkStmt->execute();
        
        if ($checkStmt->rowCount() > 0) {
            // Delete the record
            $stmt = $conn->prepare("DELETE FROM academic_years WHERE id = :id AND school_id = :sid");
            $stmt->bindParam(':id', $year_id);
            $stmt->bindParam(':sid', $school_id);
            $stmt->execute();
            
            $_SESSION['success'] = "Academic year deleted successfully!";
        } else {
            $_SESSION['error'] = "Academic year not found or access denied.";
        }
    } catch (PDOException $e) {
        $_SESSION['error'] = "Cannot delete this academic year because it is linked to other records.";
    }
} else {
    $_SESSION['error'] = "Database connection failed.";
}

header('Location: index.php');
exit;
