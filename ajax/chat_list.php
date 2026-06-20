<?php
session_start();
require_once __DIR__ . '/../Super admin/config/database.php';

header('Content-Type: application/json');

$school_id = $_SESSION['school_id'] ?? null;
if (!$school_id) {
    echo json_encode(['error' => 'Not authenticated']);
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

$all_role = 'all_' . $current_role . 's';
if ($current_role === 'office_executive') $all_role = 'all_office_executives';
if ($current_role === 'school_admin') $all_role = 'all_school_admins'; // just in case

$database = new Database();
$conn = $database->getConnection();

try {
    $sql = "
        SELECT 
            m.id as msg_id,
            CASE 
                WHEN m.receiver_id = 0 THEN m.receiver_role
                WHEN m.sender_role = :role AND m.sender_id = :id THEN m.receiver_role
                ELSE m.sender_role 
            END as other_role,
            CASE 
                WHEN m.receiver_id = 0 THEN 0
                WHEN m.sender_role = :role AND m.sender_id = :id THEN m.receiver_id
                ELSE m.sender_id 
            END as other_id,
            m.message,
            m.created_at,
            m.is_read,
            m.sender_role as actual_sender_role,
            m.sender_id as actual_sender_id
        FROM chat_messages m
        INNER JOIN (
            SELECT 
                CASE WHEN receiver_id = 0 THEN receiver_role WHEN sender_role = :role AND sender_id = :id THEN receiver_role ELSE sender_role END as other_role,
                CASE WHEN receiver_id = 0 THEN 0 WHEN sender_role = :role AND sender_id = :id THEN receiver_id ELSE sender_id END as other_id,
                MAX(id) as max_id
            FROM chat_messages
            WHERE school_id = :school_id
            AND (
                (sender_role = :role AND sender_id = :id) 
                OR (receiver_role = :role AND receiver_id = :id)
                OR (receiver_id = 0 AND receiver_role = :all_role)
                OR (receiver_id = 0 AND receiver_role = 'all_staff' AND :role IN ('teacher', 'office_executive', 'school_admin'))
                OR (receiver_id = 0 AND sender_role = :role AND sender_id = :id) 
            )
            GROUP BY other_role, other_id
        ) latest ON m.id = latest.max_id
        ORDER BY m.created_at DESC
    ";
    
    $stmt = $conn->prepare($sql);
    $stmt->execute([
        ':role' => $current_role,
        ':id' => $current_id,
        ':school_id' => $school_id,
        ':all_role' => $all_role
    ]);
    
    $chats = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    foreach ($chats as &$chat) {
        if ($chat['other_id'] == 0) {
            $chat['other_name'] = ucwords(str_replace('_', ' ', $chat['other_role']));
            $chat['other_subtitle'] = 'Group Broadcast';
        } else {
            $chat['other_name'] = 'Unknown User';
            if ($chat['other_role'] === 'student') {
                $sStmt = $conn->prepare("SELECT first_name, last_name, admission_no FROM students WHERE id = ?");
                $sStmt->execute([$chat['other_id']]);
                $student = $sStmt->fetch(PDO::FETCH_ASSOC);
                if ($student) {
                    $chat['other_name'] = $student['first_name'] . ' ' . $student['last_name'];
                    $chat['other_subtitle'] = $student['admission_no'];
                }
            } elseif ($chat['other_role'] === 'teacher') {
                $tStmt = $conn->prepare("SELECT CONCAT(first_name, ' ', last_name) as first_name FROM teachers WHERE id = ?");
                $tStmt->execute([$chat['other_id']]);
                $teacher = $tStmt->fetch(PDO::FETCH_ASSOC);
                if ($teacher) {
                    $chat['other_name'] = $teacher['first_name'];
                    $chat['other_subtitle'] = 'Teacher';
                }
            } elseif ($chat['other_role'] === 'office_executive' || $chat['other_role'] === 'school_admin') {
                $uStmt = $conn->prepare("SELECT name FROM users WHERE id = ?");
                $uStmt->execute([$chat['other_id']]);
                $user = $uStmt->fetch(PDO::FETCH_ASSOC);
                if ($user) {
                    $chat['other_name'] = $user['name'];
                    $chat['other_subtitle'] = str_replace('_', ' ', ucfirst($chat['other_role']));
                }
            }
        }
    }

    echo json_encode(['status' => 'success', 'data' => $chats]);

} catch (Exception $e) {
    echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
}
