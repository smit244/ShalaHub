<?php
require_once $_SERVER['DOCUMENT_ROOT'] . '/schoolos/includes/security.php';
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
        // Hard delete: remove plan from database
        $deleteQuery = "DELETE FROM plans WHERE id = :id";
        $stmt = $conn->prepare($deleteQuery);
        $stmt->bindParam(':id', $id);
        $stmt->execute();
        
        $_SESSION['success'] = "Plan has been permanently deleted.";
    } catch (PDOException $e) {
        // Check for foreign key constraint failure
        if ($e->getCode() == '23000') {
            $_SESSION['error'] = "Cannot delete plan because it is currently in use by one or more schools/subscriptions.";
        } else {
            $_SESSION['error'] = "Error deleting plan: " . $e->getMessage();
        }
    }
}

header("Location: index.php");
exit;
?>
