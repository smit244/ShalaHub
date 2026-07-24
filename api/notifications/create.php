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
    'message' => 'required'
];

if (!$validator->validate($data, $rules)) {
    ApiResponse::error("Validation failed", $validator->getErrors(), 400);
}

$db = (new Database())->getConnection();

try {
    $query = "INSERT INTO notifications (title, message, created_by, target_role, class_id, created_at) 
              VALUES (:title, :message, :created_by, :target_role, :class_id, NOW())";
    $stmt = $db->prepare($query);
    
    $stmt->execute([
        ':title' => Validator::sanitize($data->title),
        ':message' => Validator::sanitize($data->message),
        ':created_by' => $user['id'],
        ':target_role' => isset($data->target_role) ? Validator::sanitize($data->target_role) : 'all',
        ':class_id' => isset($data->class_id) ? (int) $data->class_id : null
    ]);
    
    ApiResponse::success("Notification created successfully.", ["id" => $db->lastInsertId()], 201);
} catch (Exception $e) {
    ApiResponse::error("Failed to create notification: " . $e->getMessage(), [], 500);
}
?>
