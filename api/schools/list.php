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
    $query = "SELECT id, school_name, school_code, email, phone, address, logo, status, custom_domain, subdomain, theme_color, trial_ends_at, features, created_at FROM schools ORDER BY id DESC";
    $stmt = $db->prepare($query);
    $stmt->execute();
    
    $schools = $stmt->fetchAll(PDO::FETCH_ASSOC);
    ApiResponse::success("Schools fetched successfully", $schools);
} catch (Exception $e) {
    ApiResponse::error("Failed to fetch schools: " . $e->getMessage(), [], 500);
}
?>
