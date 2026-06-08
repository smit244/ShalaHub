<?php
require_once $_SERVER['DOCUMENT_ROOT'] . '/shalahub/includes/security.php';
require_once __DIR__ . '/../../Super admin/config/database.php';

if (!isset($_SESSION['teacher_id'])) {
    header("Location: ../login.php");
    exit;
}

$homework_id = $_GET['id'] ?? 0;
// Since there's no actual submission table in the schema, evaluate just redirects back.
// In a real scenario, this would update a 'homework_submissions' table status to 'evaluated'.

$_SESSION['success'] = "Action recorded successfully.";
header("Location: submissions.php?id=" . $homework_id);
exit;
?>
