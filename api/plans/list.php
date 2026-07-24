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
    $query = "SELECT p.*, s.school_name FROM plans p LEFT JOIN schools s ON p.school_id = s.id ORDER BY p.id DESC";
    $stmt = $db->prepare($query);
    $stmt->execute();
    
    $plans = $stmt->fetchAll(PDO::FETCH_ASSOC);
    ApiResponse::success("Plans fetched successfully", $plans);
} catch (Exception $e) {
    ApiResponse::error("Failed to fetch plans: " . $e->getMessage(), [], 500);
}
?>
