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

require_once '../config/auth_middleware.php';

$user = authenticate();
$db = (new Database())->getConnection();

try {
    // Assuming notifications table uses 'user_id'
    $stmt = $db->prepare("
        SELECT id, title, message, created_at, is_read 
        FROM notifications 
        WHERE user_id = :uid 
        ORDER BY created_at DESC LIMIT 50
    ");
    $stmt->execute(['uid' => $user['id']]);
    $notifications = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    Response::json([
        "success" => true,
        "data" => $notifications
    ], 200);
} catch (Exception $e) {
    Response::json(["success" => false, "message" => "Database error: " . $e->getMessage()], 500);
}
?>
