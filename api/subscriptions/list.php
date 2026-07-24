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
require_once '../config/auth_middleware.php';
require_once '../helpers/ApiResponse.php';

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    ApiResponse::error("Method not allowed", [], 405);
}

$user = authenticate();
if ($user['role'] !== 'super_admin') {
    ApiResponse::error("Unauthorized access", [], 403);
}

$database = new Database();
$db = $database->getConnection();

try {
    $query = "SELECT sub.*, s.school_name FROM subscriptions sub JOIN schools s ON sub.school_id = s.id ORDER BY sub.id DESC";
    $stmt = $db->prepare($query);
    $stmt->execute();
    
    $subscriptions = $stmt->fetchAll(PDO::FETCH_ASSOC);
    ApiResponse::success("Subscriptions fetched successfully", $subscriptions);
} catch (Exception $e) {
    ApiResponse::error("Failed to fetch subscriptions: " . $e->getMessage(), [], 500);
}
?>
