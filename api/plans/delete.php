<?php
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Methods: DELETE, OPTIONS");
header("Access-Control-Max-Age: 3600");
header("Access-Control-Allow-Headers: Content-Type, Access-Control-Allow-Headers, Authorization, X-Requested-With");

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

require_once '../config/database.php';
require_once '../config/auth_middleware.php';
require_once '../helpers/ApiResponse.php';

if ($_SERVER['REQUEST_METHOD'] !== 'DELETE') {
    ApiResponse::error("Method not allowed", [], 405);
}

$user = authenticate();
if ($user['role'] !== 'super_admin') {
    ApiResponse::error("Unauthorized access", [], 403);
}

$data = json_decode(file_get_contents("php://input"));

if (!isset($data->id) || empty($data->id)) {
    ApiResponse::error("Plan ID is required", [], 400);
}

$database = new Database();
$db = $database->getConnection();
$id = (int)$data->id;

try {
    $query = "DELETE FROM plans WHERE id = :id";
    $stmt = $db->prepare($query);
    $stmt->bindParam(":id", $id);

    if ($stmt->execute()) {
        if ($stmt->rowCount() > 0) {
            ApiResponse::success("Plan deleted successfully.");
        } else {
            ApiResponse::error("Plan not found.", [], 404);
        }
    } else {
        ApiResponse::error("Failed to delete plan.", [], 500);
    }
} catch (Exception $e) {
    if ($e->getCode() == 23000) {
        ApiResponse::error("Cannot delete plan because it has associated subscriptions.", [], 400);
    }
    ApiResponse::error("Failed to delete plan: " . $e->getMessage(), [], 500);
}
?>
