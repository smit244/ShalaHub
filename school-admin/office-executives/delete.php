<?php
require_once $_SERVER['DOCUMENT_ROOT'] . '/shalahub/includes/security.php';
if (!isset($_SESSION['school_admin_id'])) {
    header("Location: ../login.php");
    exit;
}

require_once __DIR__ . '/../../Super admin/config/database.php';

$database = new Database();
$conn = $database->getConnection();
$school_id = $_SESSION['school_id'] ?? 0;

$id = $_GET['id'] ?? null;

if ($id && $conn) {
    try {
        $stmt = $conn->prepare("DELETE FROM users WHERE id = :id AND school_id = :sid AND role = 'office_executive'");
        $stmt->bindParam(':id', $id);
        $stmt->bindParam(':sid', $school_id);
        if ($stmt->execute()) {
            $_SESSION['success'] = "Office Executive deleted successfully.";
        }
    } catch (PDOException $e) {
        $_SESSION['error'] = "Failed to delete office executive.";
    }
}

header("Location: index.php");
exit;
?>
