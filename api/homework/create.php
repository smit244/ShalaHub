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
if ($user['role'] !== 'teacher' && $user['role'] !== 'admin' && $user['role'] !== 'school_admin' && $user['role'] !== 'super_admin') {
    ApiResponse::error("Unauthorized access", [], 403);
}

$data = json_decode(file_get_contents("php://input"));
$validator = new Validator();

$rules = [
    'class_id' => 'required|numeric',
    'section_id' => 'required|numeric',
    'subject' => 'required',
    'title' => 'required',
    'description' => 'required',
    'due_date' => 'required'
];

if (!$validator->validate($data, $rules)) {
    ApiResponse::error("Validation failed", $validator->getErrors(), 400);
}

$db = (new Database())->getConnection();

// Get teacher ID
$teacherId = null;
if ($user['role'] === 'teacher') {
    $stmt = $db->prepare("SELECT id FROM teachers WHERE email = :email LIMIT 1");
    $stmt->execute(['email' => $user['email']]);
    $teacherId = $stmt->fetchColumn();
} else {
    $teacherId = isset($data->teacher_id) ? (int) $data->teacher_id : null;
}

$title = Validator::sanitize($data->title);
$description = Validator::sanitize($data->description);
$subject = Validator::sanitize($data->subject);
$classId = (int) $data->class_id;
$sectionId = (int) $data->section_id;
$dueDate = Validator::sanitize($data->due_date);
$attachmentUrl = isset($data->attachment_url) ? Validator::sanitize($data->attachment_url) : null;
$dateAssigned = date('Y-m-d');

try {
    $query = "INSERT INTO homework (title, description, subject, class_id, section_id, teacher_id, date_assigned, due_date, attachment_url) 
              VALUES (:title, :description, :subject, :class_id, :section_id, :teacher_id, :date_assigned, :due_date, :attachment_url)";
    $stmt = $db->prepare($query);
    
    $stmt->execute([
        ':title' => $title,
        ':description' => $description,
        ':subject' => $subject,
        ':class_id' => $classId,
        ':section_id' => $sectionId,
        ':teacher_id' => $teacherId,
        ':date_assigned' => $dateAssigned,
        ':due_date' => $dueDate,
        ':attachment_url' => $attachmentUrl
    ]);
    
    ApiResponse::success("Homework created successfully.", ["id" => $db->lastInsertId()], 201);
} catch (Exception $e) {
    ApiResponse::error("Failed to create homework: " . $e->getMessage(), [], 500);
}
?>
