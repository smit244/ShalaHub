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
$teacher_id = null;

if ($role === 'teacher') {
    $stmt = $db->prepare("SELECT id FROM teachers WHERE email = :email LIMIT 1");
    $stmt->execute(['email' => $user['email']]);
    $teacher_id = $stmt->fetchColumn();
} else {
    $teacher_id = $_GET['id'] ?? null;
}

if (!$teacher_id) {
    Response::json(["success" => false, "message" => "Teacher ID is required"], 400);
}

try {
    $stmt = $db->prepare("
        SELECT id, first_name, last_name, email, phone, address, gender, photo
        FROM teachers 
        WHERE id = :id LIMIT 1
    ");
    $stmt->execute(['id' => $teacher_id]);
    $teacher = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($teacher) {
        if (empty($teacher['photo'])) {
            $teacher['photo'] = 'https://ui-avatars.com/api/?name=' . urlencode($teacher['first_name'] . ' ' . $teacher['last_name']) . '&background=random';
        }
        Response::json([
            "success" => true,
            "data" => $teacher
        ], 200);
    } else {
        Response::json(["success" => false, "message" => "Teacher not found"], 404);
    }
} catch (Exception $e) {
    Response::json(["success" => false, "message" => "Database error: " . $e->getMessage()], 500);
}
?>
