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
if ($user['role'] !== 'super_admin') {
    ApiResponse::error("Unauthorized access", [], 403);
}

$data = json_decode(file_get_contents("php://input"));
$validator = new Validator();

$rules = [
    'id' => 'required|numeric',
    'status' => 'required'
];

if (!$validator->validate($data, $rules)) {
    ApiResponse::error("Validation failed", $validator->getErrors(), 400);
}

$status = Validator::sanitize($data->status);
if ($status !== 'active' && $status !== 'inactive') {
    ApiResponse::error("Invalid status. Must be active or inactive.", [], 400);
}

$database = new Database();
$db = $database->getConnection();
$id = (int)$data->id;

try {
    $query = "UPDATE schools SET status = :status WHERE id = :id";
    $stmt = $db->prepare($query);
    $stmt->bindParam(":id", $id);
    $stmt->bindParam(":status", $status);

    if ($stmt->execute()) {
        if ($stmt->rowCount() > 0) {
            ApiResponse::success("School status updated successfully.");
        } else {
            ApiResponse::error("School not found or status is already the same.", [], 404);
        }
    } else {
        ApiResponse::error("Failed to update status.", [], 500);
    }
} catch (Exception $e) {
    ApiResponse::error("Failed to update status: " . $e->getMessage(), [], 500);
}
?>
