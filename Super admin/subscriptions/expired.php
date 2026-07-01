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
        $updateQuery = "UPDATE subscriptions SET status = 'expired' WHERE id = :id";
        $stmt = $conn->prepare($updateQuery);
        $stmt->bindParam(':id', $id);
        $stmt->execute();
        
        $_SESSION['success'] = "Subscription has been marked as expired.";
    } catch (PDOException $e) {
        $_SESSION['error'] = "Error expiring subscription: " . $e->getMessage();
    }
}

header("Location: index.php");
exit;
?>
