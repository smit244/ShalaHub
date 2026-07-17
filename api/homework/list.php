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
    $homework = [];
    if ($role === 'student') {
        $stmt = $db->prepare("SELECT class_id, section_id FROM students WHERE email = :email LIMIT 1");
        $stmt->execute(['email' => $user['email']]);
        $student = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($student) {
            $stmt = $db->prepare("
                SELECT id, title, description, due_date, subject_id
                FROM homework 
                WHERE class_id = :cid 
                ORDER BY due_date DESC
            ");
            $stmt->execute(['cid' => $student['class_id']]);
            $homework = $stmt->fetchAll(PDO::FETCH_ASSOC);
        }
    } else {
        $class_id = $_GET['class_id'] ?? null;
        if ($class_id) {
            $stmt = $db->prepare("
                SELECT id, title, description, due_date, subject_id
                FROM homework 
                WHERE class_id = :cid 
                ORDER BY due_date DESC
            ");
            $stmt->execute(['cid' => $class_id]);
            $homework = $stmt->fetchAll(PDO::FETCH_ASSOC);
        } else {
            Response::json(["success" => false, "message" => "class_id is required for non-student roles"], 400);
        }
    }
    
    Response::json([
        "success" => true,
        "data" => $homework
    ], 200);
} catch (Exception $e) {
    Response::json(["success" => false, "message" => "Database error: " . $e->getMessage()], 500);
}
?>
