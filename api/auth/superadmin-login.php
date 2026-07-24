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

$data = json_decode(file_get_contents("php://input"));

if (!isset($data->email) || !isset($data->password)) {
    Response::json(["success" => false, "message" => "Email and password are required"], 400);
}

$database = new Database();
$db = $database->getConnection();

$email = $data->email;
$password = $data->password;

// Only fetch user if their role is 'super_admin'
$query = "SELECT id, name, email, password, role FROM users WHERE email = :email AND role = 'super_admin' LIMIT 1";
$stmt = $db->prepare($query);
$stmt->bindParam(":email", $email);
$stmt->execute();

if ($stmt->rowCount() > 0) {
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    if (password_verify($password, $user['password'])) {
        $tokenPayload = [
            "iat" => time(),
            "exp" => time() + (60 * 60 * 24 * 7), // 7 days valid
            "data" => [
                "id" => $user['id'],
                "email" => $user['email'],
                "role" => $user['role']
            ]
        ];

        $token = JWT::encode($tokenPayload);

        Response::json([
            "success" => true,
            "token" => $token,
            "user" => [
                "id" => $user['id'],
                "name" => $user['name'],
                "role" => $user['role']
            ]
        ], 200);
    } else {
        Response::json(["success" => false, "message" => "Invalid email or password"], 401);
    }
} else {
    Response::json(["success" => false, "message" => "Invalid email, password, or you do not have Super Admin access"], 401);
}
?>
