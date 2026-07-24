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
require_once '../config/jwt.php';
require_once '../config/response.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    Response::json(["success" => false, "message" => "Method not allowed"], 405);
}

$headers = apache_request_headers();
if (!isset($headers['Authorization'])) {
    Response::json(["success" => false, "message" => "Authorization header is missing"], 401);
}

$token = str_replace('Bearer ', '', $headers['Authorization']);
$decoded = JWT::decode($token);

// We allow refresh even if expired, but the signature must be valid.
// In our simple JWT::decode, it doesn't check exp, so it will pass if the signature is valid.
if (!$decoded || !isset($decoded['data']['id'])) {
    Response::json(["success" => false, "message" => "Invalid token format or signature"], 401);
}

// Ensure the user actually still exists in DB
$database = new Database();
$db = $database->getConnection();
$user_id = $decoded['data']['id'];

$query = "SELECT id, email, role FROM users WHERE id = :id LIMIT 1";
$stmt = $db->prepare($query);
$stmt->bindParam(":id", $user_id);
$stmt->execute();

if ($stmt->rowCount() > 0) {
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    // Generate new token
    $tokenPayload = [
        "iat" => time(),
        "exp" => time() + (60 * 60 * 24 * 7), // 7 days valid
        "data" => [
            "id" => $user['id'],
            "email" => $user['email'],
            "role" => $user['role']
        ]
    ];

    $newToken = JWT::encode($tokenPayload);

    Response::json([
        "success" => true,
        "token" => $newToken,
        "message" => "Token refreshed successfully"
    ], 200);
} else {
    Response::json(["success" => false, "message" => "User no longer exists"], 401);
}
?>
