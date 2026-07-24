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
    // Optionally filter by role if provided
    $whereClause = "";
    $params = [];
    if (isset($_GET['role']) && !empty($_GET['role'])) {
        $whereClause = "WHERE u.role = :role";
        $params[':role'] = $_GET['role'];
    }

    $query = "
        SELECT u.id, u.email, u.role, u.status, u.created_at, s.school_name 
        FROM users u 
        LEFT JOIN schools s ON u.school_id = s.id 
        $whereClause 
        ORDER BY u.id DESC
    ";

    $stmt = $db->prepare($query);
    foreach ($params as $key => &$val) {
        $stmt->bindParam($key, $val);
    }
    $stmt->execute();
    
    $usersList = $stmt->fetchAll(PDO::FETCH_ASSOC);

    ApiResponse::success("Users fetched successfully", $usersList);

} catch (PDOException $e) {
    // In case `school_id` does not exist on users table, fallback to just users table
    try {
        $query = "SELECT id, email, role, status, created_at FROM users $whereClause ORDER BY id DESC";
        $stmt = $db->prepare($query);
        foreach ($params as $key => &$val) {
            $stmt->bindParam($key, $val);
        }
        $stmt->execute();
        
        $usersList = $stmt->fetchAll(PDO::FETCH_ASSOC);
        ApiResponse::success("Users fetched successfully", $usersList);
    } catch (PDOException $e2) {
        ApiResponse::error("Failed to fetch users", [$e2->getMessage()], 500);
    }
}
?>
