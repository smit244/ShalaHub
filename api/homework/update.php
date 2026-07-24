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
if ($user['role'] !== 'teacher' && $user['role'] !== 'admin' && $user['role'] !== 'school_admin' && $user['role'] !== 'super_admin') {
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
if (isset($data->due_date)) { $fields[] = "due_date = :due_date"; $params[':due_date'] = Validator::sanitize($data->due_date); }
if (isset($data->attachment_url)) { $fields[] = "attachment_url = :attachment_url"; $params[':attachment_url'] = Validator::sanitize($data->attachment_url); }

if (empty($fields)) {
    ApiResponse::error("No fields to update", [], 400);
}

$query = "UPDATE homework SET " . implode(", ", $fields) . " WHERE id = :id";
$stmt = $db->prepare($query);

try {
    if ($stmt->execute($params)) {
        ApiResponse::success("Homework updated successfully.");
    } else {
        ApiResponse::error("Failed to update homework.", [], 500);
    }
} catch (Exception $e) {
    ApiResponse::error("Failed to update homework: " . $e->getMessage(), [], 500);
}
?>
