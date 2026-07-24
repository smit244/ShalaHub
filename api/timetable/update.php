<?php
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Methods: PUT, OPTIONS");
header("Access-Control-Max-Age: 3600");
header("Access-Control-Allow-Headers: Content-Type, Access-Control-Allow-Headers, Authorization, X-Requested-With");

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

require_once '../config/database.php';
require_once '../config/auth_middleware.php';
require_once '../helpers/ApiResponse.php';
require_once '../helpers/Validator.php';

if ($_SERVER['REQUEST_METHOD'] !== 'PUT') {
    ApiResponse::error("Method not allowed", [], 405);
}

$user = authenticate();
if ($user['role'] !== 'admin' && $user['role'] !== 'school_admin' && $user['role'] !== 'office_executive' && $user['role'] !== 'super_admin') {
    ApiResponse::error("Unauthorized access", [], 403);
}

$data = json_decode(file_get_contents("php://input"));
$validator = new Validator();

$rules = [
    'id' => 'required|numeric'
];

if (!$validator->validate($data, $rules)) {
    ApiResponse::error("Validation failed", $validator->getErrors(), 400);
}

$db = (new Database())->getConnection();
$id = (int) $data->id;

$fields = [];
$params = [':id' => $id];

if (isset($data->class_id)) { $fields[] = "class_id = :class_id"; $params[':class_id'] = (int) $data->class_id; }
if (isset($data->section_id)) { $fields[] = "section_id = :section_id"; $params[':section_id'] = (int) $data->section_id; }
if (isset($data->teacher_id)) { $fields[] = "teacher_id = :teacher_id"; $params[':teacher_id'] = (int) $data->teacher_id; }
if (isset($data->subject)) { $fields[] = "subject = :subject"; $params[':subject'] = Validator::sanitize($data->subject); }
if (isset($data->day_of_week)) { $fields[] = "day_of_week = :day_of_week"; $params[':day_of_week'] = Validator::sanitize($data->day_of_week); }
if (isset($data->start_time)) { $fields[] = "start_time = :start_time"; $params[':start_time'] = Validator::sanitize($data->start_time); }
if (isset($data->end_time)) { $fields[] = "end_time = :end_time"; $params[':end_time'] = Validator::sanitize($data->end_time); }

if (empty($fields)) {
    ApiResponse::error("No fields to update", [], 400);
}

$query = "UPDATE timetable SET " . implode(", ", $fields) . " WHERE id = :id";
$stmt = $db->prepare($query);

try {
    if ($stmt->execute($params)) {
        ApiResponse::success("Timetable updated successfully.");
    } else {
        ApiResponse::error("Failed to update timetable.", [], 500);
    }
} catch (Exception $e) {
    ApiResponse::error("Failed to update timetable: " . $e->getMessage(), [], 500);
}
?>
