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
if ($user['role'] !== 'admin' && $user['role'] !== 'school_admin' && $user['role'] !== 'teacher' && $user['role'] !== 'super_admin') {
    ApiResponse::error("Unauthorized access", [], 403);
}

// In a real application, this would trigger push notifications via FCM, APNS, or SMS.
// Here we just mark it as sent or queue it.
$data = json_decode(file_get_contents("php://input"));
$id = isset($data->id) ? (int) $data->id : 0;

if ($id <= 0) {
    ApiResponse::error("Invalid notification ID", [], 400);
}

$db = (new Database())->getConnection();

try {
    // We update a 'sent' flag or timestamp
    // Assuming 'sent_at' column exists or similar. Using placeholder logic.
    $stmt = $db->prepare("UPDATE notifications SET is_sent = 1, sent_at = NOW() WHERE id = :id");
    if ($stmt->execute(['id' => $id])) {
        // Pseudo code for actual sending: PushNotificationService::send($notification);
        ApiResponse::success("Notification sent to queue.");
    } else {
        ApiResponse::error("Failed to send notification.", [], 500);
    }
} catch (Exception $e) {
    ApiResponse::error("Failed to send notification: " . $e->getMessage(), [], 500);
}
?>
