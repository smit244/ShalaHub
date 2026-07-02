<?php
$page = 'question_bank';
$pageTitle = 'Add Question - Admin Portal';

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
require_once __DIR__ . '/../includes/topbar.php';
require_once __DIR__ . '/../../config/database.php';

$school_id = $_SESSION['school_id'] ?? 0;
$user_id = $_SESSION['school_admin_id'] ?? 0;

// Fetch active classes for this school
$classes = [];
$res = $conn->query("SELECT id, class_name, school_section FROM classes WHERE school_id = $school_id");
if ($res) {
    while($row = $res->fetch_assoc()) $classes[] = $row;
}

require_once __DIR__ . '/../../modules/question_bank/views/create.php';
?>
