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
require_once '../helpers/ErrorHandler.php';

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

$database = new Database();
$db = $database->getConnection();

$id = (int) $data->id;

// Check if student exists
$stmt = $db->prepare("SELECT id FROM students WHERE id = :id LIMIT 1");
$stmt->execute(['id' => $id]);
if ($stmt->rowCount() === 0) {
    ApiResponse::error("Student not found.", [], 404);
}

// Build dynamic update query
$fields = [];
$params = [':id' => $id];

if (isset($data->first_name)) { $fields[] = "first_name = :first_name"; $params[':first_name'] = Validator::sanitize($data->first_name); }
if (isset($data->last_name)) { $fields[] = "last_name = :last_name"; $params[':last_name'] = Validator::sanitize($data->last_name); }
if (isset($data->email)) { $fields[] = "email = :email"; $params[':email'] = Validator::sanitize($data->email); }
if (isset($data->phone)) { $fields[] = "phone = :phone"; $params[':phone'] = Validator::sanitize($data->phone); }
if (isset($data->roll_no)) { $fields[] = "roll_no = :roll_no"; $params[':roll_no'] = Validator::sanitize($data->roll_no); }
if (isset($data->gr_number)) { $fields[] = "gr_number = :gr_number"; $params[':gr_number'] = Validator::sanitize($data->gr_number); }
if (isset($data->class_id)) { $fields[] = "class_id = :class_id"; $params[':class_id'] = (int) $data->class_id; }
if (isset($data->section_id)) { $fields[] = "section_id = :section_id"; $params[':section_id'] = (int) $data->section_id; }
if (isset($data->status)) { $fields[] = "status = :status"; $params[':status'] = Validator::sanitize($data->status); }

if (empty($fields)) {
    ApiResponse::error("No fields to update", [], 400);
}

$query = "UPDATE students SET " . implode(", ", $fields) . " WHERE id = :id";
$stmt = $db->prepare($query);

try {
    if ($stmt->execute($params)) {
        ApiResponse::success("Student updated successfully.");
    } else {
        ApiResponse::error("Failed to update student.", [], 500);
    }
} catch (Exception $e) {
    ApiResponse::error("Failed to update student: " . $e->getMessage(), [], 500);
}
?>
