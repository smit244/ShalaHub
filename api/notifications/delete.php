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
if ($user['role'] !== 'admin' && $user['role'] !== 'school_admin' && $user['role'] !== 'super_admin') {
    ApiResponse::error("Unauthorized access", [], 403);
}

$id = isset($_GET['id']) ? (int) $_GET['id'] : 0;

if ($id <= 0) {
    ApiResponse::error("Invalid notification ID", [], 400);
}

$db = (new Database())->getConnection();

try {
    $stmt = $db->prepare("DELETE FROM notifications WHERE id = :id");
    if ($stmt->execute(['id' => $id])) {
        // Also delete reads
        $stmt2 = $db->prepare("DELETE FROM notification_reads WHERE notification_id = :id");
        $stmt2->execute(['id' => $id]);
        
        ApiResponse::success("Notification deleted successfully.");
    } else {
        ApiResponse::error("Failed to delete notification.", [], 500);
    }
} catch (Exception $e) {
    ApiResponse::error("Failed to delete notification: " . $e->getMessage(), [], 500);
}
?>
