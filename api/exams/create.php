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

require_once '../config/database.php';
require_once '../config/auth_middleware.php';
require_once '../helpers/ApiResponse.php';
require_once '../helpers/Validator.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    ApiResponse::error("Method not allowed", [], 405);
}

$user = authenticate();
if ($user['role'] !== 'admin' && $user['role'] !== 'school_admin' && $user['role'] !== 'teacher' && $user['role'] !== 'super_admin') {
    ApiResponse::error("Unauthorized access", [], 403);
}

$data = json_decode(file_get_contents("php://input"));
$validator = new Validator();

$rules = [
    'title' => 'required',
    'class_id' => 'required|numeric',
    'subject' => 'required',
    'date' => 'required',
    'total_marks' => 'required|numeric',
    'passing_marks' => 'required|numeric'
];

if (!$validator->validate($data, $rules)) {
    ApiResponse::error("Validation failed", $validator->getErrors(), 400);
}

$db = (new Database())->getConnection();

try {
    $query = "INSERT INTO exams (title, description, class_id, section_id, subject, date, start_time, end_time, total_marks, passing_marks) 
              VALUES (:title, :description, :class_id, :section_id, :subject, :date, :start_time, :end_time, :total_marks, :passing_marks)";
    $stmt = $db->prepare($query);
    
    $stmt->execute([
        ':title' => Validator::sanitize($data->title),
        ':description' => isset($data->description) ? Validator::sanitize($data->description) : null,
        ':class_id' => (int) $data->class_id,
        ':section_id' => isset($data->section_id) ? (int) $data->section_id : null,
        ':subject' => Validator::sanitize($data->subject),
        ':date' => Validator::sanitize($data->date),
        ':start_time' => isset($data->start_time) ? Validator::sanitize($data->start_time) : null,
        ':end_time' => isset($data->end_time) ? Validator::sanitize($data->end_time) : null,
        ':total_marks' => (int) $data->total_marks,
        ':passing_marks' => (int) $data->passing_marks
    ]);
    
    ApiResponse::success("Exam created successfully.", ["id" => $db->lastInsertId()], 201);
} catch (Exception $e) {
    ApiResponse::error("Failed to create exam: " . $e->getMessage(), [], 500);
}
?>
