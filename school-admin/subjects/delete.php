<?php
require_once $_SERVER['DOCUMENT_ROOT'] . '/schoolos/includes/security.php';
require_once __DIR__ . '/../../Super admin/config/database.php';

if (!isset($_SESSION['school_admin_id']) || !isset($_SESSION['school_id'])) {
    header('Location: ../login.php');
    exit;
}

$school_id = $_SESSION['school_id'];
$id = isset($_GET['id']) ? intval($_GET['id']) : 0;

$database = new Database();
$conn = $database->getConnection();

if ($conn && $id > 0) {
    try {
        $stmt = $conn->prepare("DELETE FROM subjects WHERE id = :id AND school_id = :sid");
        $stmt->execute([':id' => $id, ':sid' => $school_id]);
        $_SESSION['message'] = "Subject deleted successfully.";
    } catch (PDOException $e) {
        $_SESSION['message'] = "Cannot delete this subject. It might be linked to existing exams or timetables.";
    }
}

header('Location: index.php');
exit;
?>
