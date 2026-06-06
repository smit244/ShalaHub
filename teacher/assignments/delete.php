<?php
require_once __DIR__ . '/../../Super admin/config/database.php';

// In a real scenario, you'd check for teacher authentication here
// session_start();
// if (!isset($_SESSION['teacher_id'])) { header('Location: login.php'); exit; }

$assignment_id = $_GET['id'] ?? null;

if ($assignment_id) {
    // Delete logic goes here. For example:
    // $database = new Database();
    // $conn = $database->getConnection();
    // $stmt = $conn->prepare("DELETE FROM assignments WHERE id = :id");
    // $stmt->bindParam(':id', $assignment_id);
    // $stmt->execute();
    
    // Redirect back with success message (in a real app, use sessions to pass message)
    header("Location: index.php?msg=deleted");
    exit;
} else {
    // Redirect back with error
    header("Location: index.php?msg=error");
    exit;
}
