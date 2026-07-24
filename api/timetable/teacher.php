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

require_once '../config/database.php';
require_once '../config/auth_middleware.php';
require_once '../helpers/ApiResponse.php';

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    ApiResponse::error("Method not allowed", [], 405);
}

$user = authenticate();
$db = (new Database())->getConnection();

$teacher_id = isset($_GET['teacher_id']) ? (int) $_GET['teacher_id'] : null;
if (!$teacher_id) {
    if ($user['role'] === 'teacher') {
        $stmt = $db->prepare("SELECT id FROM teachers WHERE email = :email LIMIT 1");
        $stmt->execute(['email' => $user['email']]);
        $teacher_id = $stmt->fetchColumn();
    } else {
        ApiResponse::error("teacher_id parameter is required", [], 400);
    }
}

try {
    $stmt = $db->prepare("
        SELECT t.id, t.day_of_week, t.start_time, t.end_time, t.subject, c.class_name, sec.section_name
        FROM timetable t
        LEFT JOIN classes c ON t.class_id = c.id
        LEFT JOIN sections sec ON t.section_id = sec.id
        WHERE t.teacher_id = :teacher_id
        ORDER BY FIELD(t.day_of_week, 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday'), t.start_time ASC
    ");
    $stmt->execute(['teacher_id' => $teacher_id]);
    
    $records = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    ApiResponse::success("Teacher timetable retrieved", $records);
} catch (Exception $e) {
    ApiResponse::error("Database error: " . $e->getMessage(), [], 500);
}
?>
