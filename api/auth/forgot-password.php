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
require_once '../helpers/ApiResponse.php';
require_once '../helpers/Validator.php';
require_once '../helpers/ErrorHandler.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    ApiResponse::error("Method not allowed", [], 405);
}

$data = json_decode(file_get_contents("php://input"));
$validator = new Validator();

if (!$validator->validate($data, ['email' => 'required|email'])) {
    ApiResponse::error("Validation failed", $validator->getErrors(), 400);
}

$database = new Database();
$db = $database->getConnection();
$email = Validator::sanitize($data->email);

$query = "SELECT id FROM users WHERE email = :email LIMIT 1";
$stmt = $db->prepare($query);
$stmt->bindParam(":email", $email);
$stmt->execute();

if ($stmt->rowCount() > 0) {
    // In a real application, send an email with a reset link/token.
    // Here we will just generate a token and pretend to send it.
    $resetToken = bin2hex(random_bytes(16));
    $expiry = date('Y-m-d H:i:s', time() + 3600); // 1 hour

    $updateQuery = "UPDATE users SET reset_token = :token, reset_token_expiry = :expiry WHERE email = :email";
    $updateStmt = $db->prepare($updateQuery);
    $updateStmt->bindParam(":token", $resetToken);
    $updateStmt->bindParam(":expiry", $expiry);
    $updateStmt->bindParam(":email", $email);

    if ($updateStmt->execute()) {
        ApiResponse::success("If an account with that email exists, a password reset link has been sent.", ["reset_token_debug" => $resetToken]); // Included token for testing
    } else {
        ApiResponse::error("Failed to process request.", [], 500);
    }
} else {
    // Return success anyway to prevent email enumeration
    ApiResponse::success("If an account with that email exists, a password reset link has been sent.");
}
?>
