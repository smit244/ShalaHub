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
if ($user['role'] !== 'admin' && $user['role'] !== 'school_admin' && $user['role'] !== 'teacher' && $user['role'] !== 'super_admin') {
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

$db = clone (new Database())->getConnection();
$id = (int) $data->id;

$fields = [];
$params = [':id' => $id];

if (isset($data->title)) { $fields[] = "title = :title"; $params[':title'] = Validator::sanitize($data->title); }
if (isset($data->description)) { $fields[] = "description = :description"; $params[':description'] = Validator::sanitize($data->description); }
if (isset($data->subject)) { $fields[] = "subject = :subject"; $params[':subject'] = Validator::sanitize($data->subject); }
if (isset($data->date)) { $fields[] = "date = :date"; $params[':date'] = Validator::sanitize($data->date); }
if (isset($data->start_time)) { $fields[] = "start_time = :start_time"; $params[':start_time'] = Validator::sanitize($data->start_time); }
if (isset($data->end_time)) { $fields[] = "end_time = :end_time"; $params[':end_time'] = Validator::sanitize($data->end_time); }
if (isset($data->total_marks)) { $fields[] = "total_marks = :total_marks"; $params[':total_marks'] = (int) $data->total_marks; }
if (isset($data->passing_marks)) { $fields[] = "passing_marks = :passing_marks"; $params[':passing_marks'] = (int) $data->passing_marks; }

if (empty($fields)) {
    ApiResponse::error("No fields to update", [], 400);
}

$query = "UPDATE exams SET " . implode(", ", $fields) . " WHERE id = :id";
$stmt = $db->prepare($query);

try {
    if ($stmt->execute($params)) {
        ApiResponse::success("Exam updated successfully.");
    } else {
        ApiResponse::error("Failed to update exam.", [], 500);
    }
} catch (Exception $e) {
    ApiResponse::error("Failed to update exam: " . $e->getMessage(), [], 500);
}
?>
