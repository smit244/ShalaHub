<?php
require_once $_SERVER['DOCUMENT_ROOT'] . '/shalahub/includes/security.php';
require_once __DIR__ . '/../config/database.php';

if (!isset($_SESSION['admin_id']) || !isset($_GET['id'])) {
    header("Location: index.php");
    exit;
}

$database = new Database();
$conn = $database->getConnection();
$id = $_GET['id'];

try {
    $stmt = $conn->prepare("SELECT file_name FROM system_backups WHERE id = :id LIMIT 1");
    $stmt->bindParam(':id', $id);
    $stmt->execute();
    $backup = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($backup) {
        $filePath = __DIR__ . '/files/' . $backup['file_name'];
        if (file_exists($filePath)) {
            unlink($filePath);
        }

        $delStmt = $conn->prepare("DELETE FROM system_backups WHERE id = :id");
        $delStmt->bindParam(':id', $id);
        $delStmt->execute();

        $_SESSION['success'] = "Backup deleted successfully.";
    } else {
        $_SESSION['error'] = "Backup record not found.";
    }
} catch (PDOException $e) {
    $_SESSION['error'] = "Database error: " . $e->getMessage();
}

header("Location: index.php");
exit;
?>
