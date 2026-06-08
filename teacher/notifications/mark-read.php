<?php
require_once $_SERVER['DOCUMENT_ROOT'] . '/shalahub/includes/security.php';
require_once __DIR__ . '/../../Super admin/config/database.php';

if (!isset($_SESSION['teacher_id'])) {
    echo json_encode(['success' => false, 'error' => 'Unauthorized']);
    exit;
}

$school_id = $_SESSION['school_id'];
$teacher_id = $_SESSION['teacher_id'];

$database = new Database();
$conn = $database->getConnection();

if ($conn) {
    if (isset($_GET['all']) && $_GET['all'] == 1) {
        $stmt = $conn->prepare("UPDATE notifications SET is_read = 1 WHERE school_id = :sid AND user_type = 'teacher' AND user_id = :tid");
        $stmt->execute([':sid' => $school_id, ':tid' => $teacher_id]);
        echo json_encode(['success' => true]);
        exit;
    } 
    elseif (isset($_GET['id'])) {
        $id = intval($_GET['id']);
        $stmt = $conn->prepare("UPDATE notifications SET is_read = 1 WHERE id = :id AND school_id = :sid AND user_type = 'teacher' AND user_id = :tid");
        $stmt->execute([':id' => $id, ':sid' => $school_id, ':tid' => $teacher_id]);
        echo json_encode(['success' => true]);
        exit;
    }
}

echo json_encode(['success' => false]);
exit;
?>
