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
    ApiResponse::error("School ID is required", [], 400);
}

$database = new Database();
$db = $database->getConnection();
$id = (int)$data->id;

try {
    $query = "DELETE FROM schools WHERE id = :id";
    $stmt = $db->prepare($query);
    $stmt->bindParam(":id", $id);

    if ($stmt->execute()) {
        if ($stmt->rowCount() > 0) {
            ApiResponse::success("School deleted successfully.");
        } else {
            ApiResponse::error("School not found.", [], 404);
        }
    } else {
        ApiResponse::error("Failed to delete school.", [], 500);
    }
} catch (Exception $e) {
    // Check for foreign key constraint errors
    if ($e->getCode() == 23000) {
        ApiResponse::error("Cannot delete school because it has associated records.", [], 400);
    }
    ApiResponse::error("Failed to delete school: " . $e->getMessage(), [], 500);
}
?>
