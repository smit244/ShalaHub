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

$class_id = isset($_GET['class_id']) ? (int) $_GET['class_id'] : null;
if (!$class_id) {
    ApiResponse::error("class_id parameter is required", [], 400);
}

try {
    $stmt = $db->prepare("
        SELECT t.id, t.day_of_week, t.start_time, t.end_time, t.subject, tc.first_name as teacher_first_name, tc.last_name as teacher_last_name
        FROM timetable t
        LEFT JOIN teachers tc ON t.teacher_id = tc.id
        WHERE t.class_id = :class_id
        ORDER BY FIELD(t.day_of_week, 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday'), t.start_time ASC
    ");
    $stmt->execute(['class_id' => $class_id]);
    
    $records = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    ApiResponse::success("Class timetable retrieved", $records);
} catch (Exception $e) {
    ApiResponse::error("Database error: " . $e->getMessage(), [], 500);
}
?>
