<?php
session_start();
require_once __DIR__ . '/../Super admin/config/database.php';

header('Content-Type: application/json');

$school_id = $_SESSION['school_id'] ?? null;
$q = isset($_GET['q']) ? trim($_GET['q']) : '';

if (!$school_id || strlen($q) < 2) {
    echo json_encode(['data' => []]);
    exit;
}

$current_role = null;
if (isset($_SESSION['school_admin_id'])) {
    $current_role = 'school_admin';
} elseif (isset($_SESSION['office_executive_id'])) {
    $current_role = 'office_executive';
} elseif (isset($_SESSION['teacher_id'])) {
    $current_role = 'teacher';
} elseif (isset($_SESSION['student_id'])) {
    $current_role = 'student';
}

$database = new Database();
$conn = $database->getConnection();
$results = [];

try {
    $searchParam = "%$q%";
    
    // Students (Everyone can search/message students)
    $stmt = $conn->prepare("SELECT id, first_name, last_name, admission_no FROM students WHERE school_id = :sid AND status = 'active' AND (first_name LIKE :q OR last_name LIKE :q OR CONCAT(first_name, ' ', last_name) LIKE :q)");
    $stmt->execute([':sid' => $school_id, ':q' => $searchParam]);
    $students = $stmt->fetchAll(PDO::FETCH_ASSOC);
    foreach ($students as $s) {
        $results[] = [
            'role' => 'student',
            'id' => $s['id'],
            'name' => $s['first_name'] . ' ' . $s['last_name'],
            'subtext' => 'Student - ' . $s['admission_no']
        ];
    }
    
    // Teachers & Office Executives & Admin (Only School Admin & Students can search them, per requirements office/teacher only message students)
    if ($current_role === 'school_admin' || $current_role === 'student') {
        // Teachers
        $stmt = $conn->prepare("SELECT id, CONCAT(first_name, ' ', last_name) as first_name FROM teachers WHERE school_id = :sid AND (first_name LIKE :q OR last_name LIKE :q OR CONCAT(first_name, ' ', last_name) LIKE :q)");
        $stmt->execute([':sid' => $school_id, ':q' => $searchParam]);
        $teachers = $stmt->fetchAll(PDO::FETCH_ASSOC);
        foreach ($teachers as $t) {
            $results[] = [
                'role' => 'teacher',
                'id' => $t['id'],
                'name' => $t['first_name'],
                'subtext' => 'Teacher'
            ];
        }
        
        // Admins and Office Execs (from users table)
        $stmt = $conn->prepare("SELECT id, name, role FROM users WHERE school_id = :sid AND status = 'active' AND role IN ('office_executive', 'school_admin') AND name LIKE :q");
        $stmt->execute([':sid' => $school_id, ':q' => $searchParam]);
        $users = $stmt->fetchAll(PDO::FETCH_ASSOC);
        foreach ($users as $u) {
            $results[] = [
                'role' => $u['role'],
                'id' => $u['id'],
                'name' => $u['name'],
                'subtext' => str_replace('_', ' ', ucfirst($u['role']))
            ];
        }
    }
    
    echo json_encode(['status' => 'success', 'data' => $results]);

} catch (Exception $e) {
    echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
}
