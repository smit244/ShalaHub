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

$role = $user['role'] ?? '';

if ($role !== 'teacher' && $role !== 'school_admin' && $role !== 'office_executive' && $role !== 'super_admin') {
    Response::json(["success" => false, "message" => "Unauthorized access"], 403);
}

$class_id = $_GET['class_id'] ?? null;
if (!$class_id) {
    Response::json(["success" => false, "message" => "class_id parameter is required"], 400);
}

try {
    $stmt = $db->prepare("
        SELECT id, roll_no, CONCAT(first_name, ' ', last_name) as name, email, phone, photo, status
        FROM students 
        WHERE class_id = :cid
        ORDER BY CAST(roll_no AS UNSIGNED) ASC
    ");
    $stmt->execute(['cid' => $class_id]);
    $students = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    foreach($students as &$st) {
        if (empty($st['photo'])) {
            $st['photo'] = 'https://ui-avatars.com/api/?name=' . urlencode($st['name']) . '&background=random';
        }
    }
    
    Response::json([
        "success" => true,
        "data" => $students
    ], 200);
} catch (Exception $e) {
    Response::json(["success" => false, "message" => "Database error: " . $e->getMessage()], 500);
}
?>
