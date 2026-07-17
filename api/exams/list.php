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

try {
    $exams = [];
    if ($role === 'student') {
        $stmt = $db->prepare("SELECT class_id FROM students WHERE email = :email LIMIT 1");
        $stmt->execute(['email' => $user['email']]);
        $class_id = $stmt->fetchColumn();
        
        if ($class_id) {
            $stmt = $db->prepare("SELECT * FROM exams WHERE class_id = :cid ORDER BY start_date DESC");
            $stmt->execute(['cid' => $class_id]);
            $exams = $stmt->fetchAll(PDO::FETCH_ASSOC);
        }
    } else {
        $class_id = $_GET['class_id'] ?? null;
        if ($class_id) {
            $stmt = $db->prepare("SELECT * FROM exams WHERE class_id = :cid ORDER BY start_date DESC");
            $stmt->execute(['cid' => $class_id]);
            $exams = $stmt->fetchAll(PDO::FETCH_ASSOC);
        } else {
            $stmt = $db->query("SELECT * FROM exams ORDER BY start_date DESC LIMIT 50");
            $exams = $stmt->fetchAll(PDO::FETCH_ASSOC);
        }
    }
    
    Response::json([
        "success" => true,
        "data" => $exams
    ], 200);
} catch (Exception $e) {
    Response::json(["success" => false, "message" => "Database error: " . $e->getMessage()], 500);
}
?>
