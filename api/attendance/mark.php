<?php
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Methods: POST, OPTIONS");
header("Access-Control-Max-Age: 3600");
header("Access-Control-Allow-Headers: Content-Type, Access-Control-Allow-Headers, Authorization, X-Requested-With");

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

require_once '../config/auth_middleware.php';

$user = authenticate();
if ($user['role'] !== 'teacher' && $user['role'] !== 'school_admin' && $user['role'] !== 'super_admin') {
    Response::json(["success" => false, "message" => "Unauthorized access"], 403);
}

$db = (new Database())->getConnection();

$data = json_decode(file_get_contents("php://input"));
if (!isset($data->class_id) || !isset($data->attendance_data)) {
    Response::json(["success" => false, "message" => "class_id and attendance_data are required"], 400);
}

$class_id = $data->class_id;
$date = $data->date ?? date('Y-m-d');
$attendance_data = $data->attendance_data; // Expected: [{"student_id": 1, "status": "Present"}, ...]

try {
    $db->beginTransaction();
    $insertStmt = $db->prepare("INSERT INTO attendance_students (student_id, attendance_date, status) VALUES (:sid, :adate, :status) ON DUPLICATE KEY UPDATE status = :status");

    foreach ($attendance_data as $item) {
        if (isset($item->student_id) && isset($item->status)) {
            $insertStmt->execute([
                'sid' => $item->student_id, 
                'adate' => $date, 
                'status' => $item->status
            ]);
        }
    }
    
    $db->commit();
    Response::json(["success" => true, "message" => "Attendance marked successfully"], 200);
} catch (Exception $e) {
    $db->rollBack();
    Response::json(["success" => false, "message" => "Database error: " . $e->getMessage()], 500);
}
?>
