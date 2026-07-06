<?php
require_once $_SERVER['DOCUMENT_ROOT'] . '/schoolos/includes/security.php';
require_once __DIR__ . '/../config/database.php';

if (!isset($_SESSION['admin_id'])) {
    header("Location: ../login.php");
    exit;
}

$database = new Database();
$conn = $database->getConnection();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
        $_SESSION['error'] = "Security validation failed.";
        header("Location: levels.php");
        exit;
    }

    $action = $_POST['action'] ?? '';

    if ($action === 'update_level') {
        $level_id = intval($_POST['level_id'] ?? 0);
        $target_schools = intval($_POST['target_schools'] ?? 0);
        $commission_percent = floatval($_POST['commission_percent'] ?? 0);

        try {
            $stmt = $conn->prepare("UPDATE partner_levels SET target_schools = ?, commission_percent = ? WHERE id = ?");
            $stmt->execute([$target_schools, $commission_percent, $level_id]);
            $_SESSION['success'] = "Level configuration updated successfully.";
        } catch (PDOException $e) {
            $_SESSION['error'] = "Failed to update level.";
        }
        header("Location: levels.php");
        exit;
    }
}
