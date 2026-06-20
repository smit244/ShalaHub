<?php
require_once $_SERVER['DOCUMENT_ROOT'] . '/shalahub/includes/security.php';
require_once __DIR__ . '/../../Super admin/config/database.php';

if (!isset($_SESSION['office_executive_id'])) {
    header("Location: ../login.php");
    exit;
}

$school_id = $_SESSION['school_id'] ?? 0;
$fee_id = $_GET['id'] ?? 0;

if ($fee_id) {
    $database = new Database();
    $conn = $database->getConnection();

    if ($conn) {
        try {
            $query = "DELETE FROM fee_structure WHERE id = :id AND school_id = :sid";
            $stmt = $conn->prepare($query);
            $stmt->bindParam(':id', $fee_id);
            $stmt->bindParam(':sid', $school_id);
            $stmt->execute();
            
            if ($stmt->rowCount() > 0) {
                $_SESSION['success'] = "Fee deleted successfully.";
            } else {
                $_SESSION['error'] = "Fee not found or you don't have permission to delete.";
            }
        } catch (PDOException $e) {
            $_SESSION['error'] = "Error deleting fee. It might have dependent records.";
        }
    }
}

header("Location: index.php");
exit;
?>
