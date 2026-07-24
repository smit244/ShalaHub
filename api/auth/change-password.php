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
require_once '../helpers/ErrorHandler.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    ApiResponse::error("Method not allowed", [], 405);
}

// Authenticate user
$user = authenticate();

$data = json_decode(file_get_contents("php://input"));
$validator = new Validator();

if (!$validator->validate($data, [
    'old_password' => 'required',
    'new_password' => 'required|min:6'
])) {
    ApiResponse::error("Validation failed", $validator->getErrors(), 400);
}

$database = new Database();
$db = $database->getConnection();

$query = "SELECT password FROM users WHERE id = :id LIMIT 1";
$stmt = $db->prepare($query);
$stmt->bindParam(":id", $user['id']);
$stmt->execute();

if ($stmt->rowCount() > 0) {
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    if (password_verify($data->old_password, $row['password'])) {
        $newPasswordHash = password_hash($data->new_password, PASSWORD_BCRYPT);
        
        $updateQuery = "UPDATE users SET password = :password WHERE id = :id";
        $updateStmt = $db->prepare($updateQuery);
        $updateStmt->bindParam(":password", $newPasswordHash);
        $updateStmt->bindParam(":id", $user['id']);
        
        if ($updateStmt->execute()) {
            ApiResponse::success("Password changed successfully.");
        } else {
            ApiResponse::error("Failed to update password.", [], 500);
        }
    } else {
        ApiResponse::error("Incorrect old password.", [], 400);
    }
} else {
    ApiResponse::error("User not found.", [], 404);
}
?>
