<?php
session_start();
require_once __DIR__ . '/../Super admin/config/database.php';

header('Content-Type: application/json');

$school_id = $_SESSION['school_id'] ?? null;
$other_role = $_GET['role'] ?? null;
$other_id = $_GET['id'] ?? null;

if (!$school_id || !$other_role || $other_id === null) {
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

$database = new Database();
$conn = $database->getConnection();

try {
    if ($other_id == 0) {
        // Fetch group messages
        $stmt = $conn->prepare("
            SELECT * FROM chat_messages
            WHERE school_id = :school_id
            AND receiver_role = :other_role
            AND receiver_id = 0
            ORDER BY created_at ASC
        ");
        
        $stmt->execute([
            ':school_id' => $school_id,
            ':other_role' => $other_role
        ]);
        
        // Mark as read for group broadcasts isn't as simple (need a read-receipt table), but we can just skip it for now or do nothing
    } else {
        // Mark as read
        $updateStmt = $conn->prepare("
            UPDATE chat_messages 
            SET is_read = 1 
            WHERE school_id = :school_id 
            AND receiver_role = :my_role AND receiver_id = :my_id 
            AND sender_role = :other_role AND sender_id = :other_id
        ");
        $updateStmt->execute([
            ':school_id' => $school_id,
            ':my_role' => $current_role,
            ':my_id' => $current_id,
            ':other_role' => $other_role,
            ':other_id' => $other_id
        ]);

        // Fetch direct messages
        $stmt = $conn->prepare("
            SELECT * FROM chat_messages
            WHERE school_id = :school_id
            AND (
                (sender_role = :my_role AND sender_id = :my_id AND receiver_role = :other_role AND receiver_id = :other_id)
                OR
                (sender_role = :other_role AND sender_id = :other_id AND receiver_role = :my_role AND receiver_id = :my_id)
            )
            ORDER BY created_at ASC
        ");
        
        $stmt->execute([
            ':school_id' => $school_id,
            ':my_role' => $current_role,
            ':my_id' => $current_id,
            ':other_role' => $other_role,
            ':other_id' => $other_id
        ]);
    }
    
    $messages = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // For group chats, let's attach sender names to display
    if ($other_id == 0) {
        foreach ($messages as &$msg) {
            $msg['sender_name'] = 'Staff';
            if ($msg['sender_role'] === 'student') {
                $sStmt = $conn->prepare("SELECT first_name FROM students WHERE id = ?");
                $sStmt->execute([$msg['sender_id']]);
                $s = $sStmt->fetch(PDO::FETCH_ASSOC);
                if ($s) $msg['sender_name'] = $s['first_name'];
            } elseif ($msg['sender_role'] === 'teacher') {
                $sStmt = $conn->prepare("SELECT CONCAT(first_name, ' ', last_name) as full_name FROM teachers WHERE id = ?");
                $sStmt->execute([$msg['sender_id']]);
                $s = $sStmt->fetch(PDO::FETCH_ASSOC);
                if ($s) $msg['sender_name'] = $s['full_name'];
            } else {
                $sStmt = $conn->prepare("SELECT name FROM users WHERE id = ?");
                $sStmt->execute([$msg['sender_id']]);
                $s = $sStmt->fetch(PDO::FETCH_ASSOC);
                if ($s) $msg['sender_name'] = $s['name'];
            }
        }
    }
    
    echo json_encode(['status' => 'success', 'data' => $messages, 'me_role' => $current_role, 'me_id' => $current_id, 'is_group' => ($other_id == 0)]);

} catch (Exception $e) {
    echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
}
