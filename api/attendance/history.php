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
$start_date = $_GET['start_date'] ?? date('Y-m-d', strtotime('-30 days'));
$end_date = $_GET['end_date'] ?? date('Y-m-d');

$student_id = null;
if ($role === 'student') {
    $stmt = $db->prepare("SELECT id FROM students WHERE email = :email LIMIT 1");
    $stmt->execute(['email' => $user['email']]);
    $student_id = $stmt->fetchColumn();
} else {
    $student_id = $_GET['student_id'] ?? null;
}

if (!$student_id) {
    Response::json(["success" => false, "message" => "student_id parameter is required"], 400);
}

try {
    $stmt = $db->prepare("
        SELECT attendance_date, status 
        FROM attendance_students 
        WHERE student_id = :sid AND attendance_date BETWEEN :start AND :end
        ORDER BY attendance_date DESC
    ");
    $stmt->execute(['sid' => $student_id, 'start' => $start_date, 'end' => $end_date]);
    $attendance = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    Response::json([
        "success" => true,
        "data" => $attendance
    ], 200);
} catch (Exception $e) {
    Response::json(["success" => false, "message" => "Database error: " . $e->getMessage()], 500);
}
?>
