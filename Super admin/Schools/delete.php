<?php
require_once $_SERVER['DOCUMENT_ROOT'] . '/shalahub/includes/security.php';
require_once __DIR__ . '/../config/database.php';

if (!isset($_SESSION['admin_id'])) {
    header("Location: ../login.php");
    exit;
}

if (isset($_GET['id'])) {
    $id = $_GET['id'];
    
    $database = new Database();
    $conn = $database->getConnection();
    
    try {
        // Start transaction
        $conn->beginTransaction();

        // 1. Set school status to inactive (Soft Delete)
        $updateSchool = "UPDATE schools SET status = 'inactive' WHERE id = :id";
        $stmt = $conn->prepare($updateSchool);
        $stmt->bindParam(':id', $id);
        $stmt->execute();

        // 2. Set related school admin user to inactive as well so they cannot login
        $updateUser = "UPDATE users SET status = 'inactive' WHERE school_id = :id";
        $userStmt = $conn->prepare($updateUser);
        $userStmt->bindParam(':id', $id);
        $userStmt->execute();

        // Commit transaction
        $conn->commit();

        $_SESSION['success'] = "School has been marked as inactive successfully.";
    } catch (PDOException $e) {
        $conn->rollBack();
        $_SESSION['error'] = "Error deleting school: " . $e->getMessage();
    }
}

header("Location: index.php");
exit;
?>
