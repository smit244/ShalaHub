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

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    ApiResponse::error("Method not allowed", [], 405);
}

$user = authenticate();
$data = json_decode(file_get_contents("php://input"));
$id = isset($data->id) ? (int) $data->id : 0;

if ($id <= 0) {
    ApiResponse::error("Invalid notification ID", [], 400);
}

$db = (new Database())->getConnection();

try {
    $stmt = $db->prepare("INSERT INTO notification_reads (notification_id, user_id, read_at) VALUES (:nid, :uid, NOW()) ON DUPLICATE KEY UPDATE read_at = NOW()");
    if ($stmt->execute(['nid' => $id, 'uid' => $user['id']])) {
        ApiResponse::success("Notification marked as read.");
    } else {
        ApiResponse::error("Failed to mark as read.", [], 500);
    }
} catch (Exception $e) {
    ApiResponse::error("Failed to mark as read: " . $e->getMessage(), [], 500);
}
?>
