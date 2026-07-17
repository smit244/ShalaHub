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
    // Basic teacher list. If it was multi-tenant, we would filter by school_id
    $stmt = $db->query("
        SELECT id, CONCAT(first_name, ' ', last_name) as name, email, phone, photo
        FROM teachers 
        WHERE status = 'active'
    ");
    $teachers = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    foreach($teachers as &$t) {
        if (empty($t['photo'])) {
            $t['photo'] = 'https://ui-avatars.com/api/?name=' . urlencode($t['name']) . '&background=random';
        }
    }
    
    Response::json([
        "success" => true,
        "data" => $teachers
    ], 200);
} catch (Exception $e) {
    Response::json(["success" => false, "message" => "Database error: " . $e->getMessage()], 500);
}
?>
