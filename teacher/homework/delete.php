<?php
require_once $_SERVER['DOCUMENT_ROOT'] . '/schoolos/includes/security.php';
require_once __DIR__ . '/../../Super admin/config/database.php';

if (!isset($_SESSION['teacher_id'])) {
    header("Location: ../login.php");
    exit;
}

$database = new Database();
$conn = $database->getConnection();
$teacher_id = $_SESSION['teacher_id'];
$homework_id = $_GET['id'] ?? 0;

if ($conn && $homework_id) {
    try {
        $query = "DELETE FROM homework WHERE id = :id AND teacher_id = :tid";
        $stmt = $conn->prepare($query);
        $stmt->bindParam(':id', $homework_id);
        $stmt->bindParam(':tid', $teacher_id);
        
        if ($stmt->execute()) {
            $_SESSION['success'] = "Homework deleted successfully.";
        } else {
            $_SESSION['error'] = "Failed to delete homework.";
        }
    } catch(PDOException $e) {
        $_SESSION['error'] = "Database error: " . $e->getMessage();
    }
}

header("Location: index.php");
exit;
?>
