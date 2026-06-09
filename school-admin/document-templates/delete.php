<?php
session_start();
$schoolId = $_SESSION['school_id'] ?? 0;
$templateId = $_GET['id'] ?? 0;

if ($schoolId && $templateId) {
    try {
        $pdo = new PDO('mysql:host=localhost;dbname=shalahub', 'root', '');
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

        $stmt = $pdo->prepare("DELETE FROM document_templates WHERE id = ? AND school_id = ?");
        $stmt->execute([$templateId, $schoolId]);

        header("Location: index.php?success=Template deleted successfully");
        exit;
    } catch (PDOException $e) {
        header("Location: index.php?error=Database Error: " . urlencode($e->getMessage()));
        exit;
    }
}

header("Location: index.php");
exit;
?>
