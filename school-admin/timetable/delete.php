<?php
require_once $_SERVER['DOCUMENT_ROOT'] . '/schoolos/includes/security.php';
require_once __DIR__ . '/../../Super admin/config/database.php';

if (!isset($_SESSION['school_admin_id']) || !isset($_SESSION['school_id'])) {
    header("Location: ../../index.php");
    exit();
}

$id = $_GET['id'] ?? 0;

if ($id) {
    $database = new Database();
    $conn = $database->getConnection();
    
    if ($conn) {
        try {
            // First fetch class_id and section_id so we can redirect back to the same view
            $s_stmt = $conn->prepare("SELECT class_id, section_id FROM timetable WHERE id = :id");
            $s_stmt->execute([':id' => $id]);
            $period = $s_stmt->fetch(PDO::FETCH_ASSOC);
            
            $query = "DELETE FROM timetable WHERE id = :id";
            $stmt = $conn->prepare($query);
            $stmt->bindParam(':id', $id);
            
            if ($stmt->execute()) {
                $_SESSION['success'] = "Period deleted successfully.";
            } else {
                $_SESSION['error'] = "Failed to delete period.";
            }
            
            if ($period) {
                header("Location: index.php?class_id={$period['class_id']}&section_id={$period['section_id']}");
                exit();
            }
            
        } catch (PDOException $e) {
            $_SESSION['error'] = "Database error: " . $e->getMessage();
        }
    } else {
        $_SESSION['error'] = "Database connection failed.";
    }
}

header("Location: index.php");
exit();
?>
