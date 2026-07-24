<?php
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Methods: GET, OPTIONS");
header("Access-Control-Max-Age: 3600");
header("Access-Control-Allow-Headers: Content-Type, Access-Control-Allow-Headers, Authorization, X-Requested-With");

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

require_once '../config/database.php';
require_once '../config/jwt.php';
require_once '../config/response.php';

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    Response::json(["success" => false, "message" => "Method not allowed"], 405);
}

$headers = apache_request_headers();
if (!isset($headers['Authorization'])) {
    Response::json(["success" => false, "message" => "Authorization header is missing"], 401);
}

$token = str_replace('Bearer ', '', $headers['Authorization']);
$decoded = JWT::decode($token);

if (!$decoded || !isset($decoded['data']['id'])) {
    Response::json(["success" => false, "message" => "Invalid or expired token"], 401);
}

// Check expiration manually since JWT::decode doesn't do it
if (isset($decoded['exp']) && $decoded['exp'] < time()) {
    Response::json(["success" => false, "message" => "Token has expired"], 401);
}

$database = new Database();
$db = $database->getConnection();

$user_id = $decoded['data']['id'];

$query = "SELECT id, name, email, role FROM users WHERE id = :id LIMIT 1";
$stmt = $db->prepare($query);
$stmt->bindParam(":id", $user_id);
$stmt->execute();

if ($stmt->rowCount() > 0) {
    $user = $stmt->fetch(PDO::FETCH_ASSOC);
    Response::json([
        "success" => true,
        "profile" => $user
    ], 200);
} else {
    Response::json(["success" => false, "message" => "User not found"], 404);
}
?>
