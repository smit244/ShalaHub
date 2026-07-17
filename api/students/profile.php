<?php
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Methods: GET, OPTIONS");
header("Access-Control-Max-Age: 3600");
header("Access-Control-Allow-Headers: Content-Type, Access-Control-Allow-Headers, Authorization, X-Requested-With");

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

require_once '../config/auth_middleware.php';

$user = authenticate();
$db = (new Database())->getConnection();

$role = $user['role'] ?? '';
$student_id = null;

if ($role === 'student') {
    $stmt = $db->prepare("SELECT id FROM students WHERE email = :email LIMIT 1");
    $stmt->execute(['email' => $user['email']]);
    $student_id = $stmt->fetchColumn();
} else {
    $student_id = $_GET['id'] ?? null;
}

if (!$student_id) {
    Response::json(["success" => false, "message" => "Student ID is required"], 400);
}

try {
    // Some basic fields, actual schema may have more
    $stmt = $db->prepare("
        SELECT s.id, s.roll_no, s.first_name, s.last_name, s.email, s.phone, s.dob, s.gender, s.address, s.photo,
               c.class_name, sec.section_name
        FROM students s
        LEFT JOIN classes c ON s.class_id = c.id
        LEFT JOIN sections sec ON s.section_id = sec.id
        WHERE s.id = :id LIMIT 1
    ");
    $stmt->execute(['id' => $student_id]);
    $student = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($student) {
        if (empty($student['photo'])) {
            $student['photo'] = 'https://ui-avatars.com/api/?name=' . urlencode($student['first_name'] . ' ' . $student['last_name']) . '&background=random';
        }
        Response::json([
            "success" => true,
            "data" => $student
        ], 200);
    } else {
        Response::json(["success" => false, "message" => "Student not found"], 404);
    }
} catch (Exception $e) {
    Response::json(["success" => false, "message" => "Database error: " . $e->getMessage()], 500);
}
?>
