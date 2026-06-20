<?php
session_start();
require_once __DIR__ . '/../Super admin/config/database.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['error' => 'Invalid request']);
    exit;
}

$school_id = $_SESSION['school_id'] ?? null;
$receiver_role = $_POST['receiver_role'] ?? null;
$receiver_id = $_POST['receiver_id'] ?? null;
$message = trim($_POST['message'] ?? '');

if (!$school_id || !$receiver_role || $receiver_id === null || empty($message)) {
    echo json_encode(['error' => 'Missing parameters']);
    exit;
}

$current_role = null;
$current_id = null;

if (isset($_SESSION['school_admin_id'])) {
    $current_role = 'school_admin';
    $current_id = $_SESSION['school_admin_id'];
} elseif (isset($_SESSION['office_executive_id'])) {
    $current_role = 'office_executive';
    $current_id = $_SESSION['office_executive_id'];
} elseif (isset($_SESSION['teacher_id'])) {
    $current_role = 'teacher';
    $current_id = $_SESSION['teacher_id'];
} elseif (isset($_SESSION['student_id'])) {
    $current_role = 'student';
    $current_id = $_SESSION['student_id'];
}

if (!$current_role || !$current_id) {
    echo json_encode(['error' => 'Role not found']);
    exit;
}

// Simple permission check
// Office exec & Teacher can only send to students
if (($current_role === 'office_executive' || $current_role === 'teacher') && $receiver_role !== 'student') {
    echo json_encode(['error' => 'Permission denied. You can only message students.']);
    exit;
}
// Students can only reply to who messaged them (or message office/teacher/admin, let's allow them to message any staff but restrict student to student)
if ($current_role === 'student' && $receiver_role === 'student') {
    echo json_encode(['error' => 'Permission denied. Students cannot message other students.']);
    exit;
}

$database = new Database();
$conn = $database->getConnection();

try {
    $stmt = $conn->prepare("
        INSERT INTO chat_messages (school_id, sender_role, sender_id, receiver_role, receiver_id, message, is_read, created_at)
        VALUES (:school_id, :sender_role, :sender_id, :receiver_role, :receiver_id, :message, 0, NOW())
    ");
    
    $stmt->execute([
        ':school_id' => $school_id,
        ':sender_role' => $current_role,
        ':sender_id' => $current_id,
        ':receiver_role' => $receiver_role,
        ':receiver_id' => $receiver_id,
        ':message' => $message
    ]);
    
    echo json_encode(['status' => 'success', 'msg_id' => $conn->lastInsertId()]);

} catch (Exception $e) {
    echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
}
