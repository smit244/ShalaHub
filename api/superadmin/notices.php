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

// Authenticate user and check role
$user = authenticate();
if ($user['role'] !== 'super_admin') {
    ApiResponse::error("Unauthorized access", [], 403);
}

$database = new Database();
$db = $database->getConnection();

try {
    $whereClause = "";
    $params = [];
    if (isset($_GET['school_id']) && !empty($_GET['school_id'])) {
        $whereClause = "WHERE n.school_id = :school_id";
        $params[':school_id'] = $_GET['school_id'];
    }

    $query = "
        SELECT n.*, s.school_name 
        FROM notices n 
        LEFT JOIN schools s ON n.school_id = s.id 
        $whereClause 
        ORDER BY n.id DESC
    ";

    $stmt = $db->prepare($query);
    foreach ($params as $key => &$val) {
        $stmt->bindParam($key, $val);
    }
    $stmt->execute();
    
    $notices = $stmt->fetchAll(PDO::FETCH_ASSOC);

    ApiResponse::success("Notices fetched successfully", $notices);

} catch (PDOException $e) {
    // Some instances might use 'notifications' table instead
    try {
        $query = "
            SELECT n.*, s.school_name 
            FROM notifications n 
            LEFT JOIN schools s ON n.school_id = s.id 
            $whereClause 
            ORDER BY n.id DESC
        ";
        $stmt = $db->prepare($query);
        foreach ($params as $key => &$val) {
            $stmt->bindParam($key, $val);
        }
        $stmt->execute();
        $notices = $stmt->fetchAll(PDO::FETCH_ASSOC);
        ApiResponse::success("Notifications fetched successfully", $notices);
    } catch (PDOException $e2) {
        ApiResponse::error("Failed to fetch notices/notifications", [$e->getMessage(), $e2->getMessage()], 500);
    }
}
?>
