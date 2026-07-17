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
    $fees = [];
    if ($role === 'student') {
        $stmt = $db->prepare("SELECT id FROM students WHERE email = :email LIMIT 1");
        $stmt->execute(['email' => $user['email']]);
        $student_id = $stmt->fetchColumn();
        
        if ($student_id) {
            // Assume student_fees or fees table exists
            $stmt = $db->prepare("SELECT * FROM student_fees WHERE student_id = :sid ORDER BY created_at DESC");
            $stmt->execute(['sid' => $student_id]);
            $fees = $stmt->fetchAll(PDO::FETCH_ASSOC);
        }
    } else {
        $student_id = $_GET['student_id'] ?? null;
        if ($student_id) {
            $stmt = $db->prepare("SELECT * FROM student_fees WHERE student_id = :sid ORDER BY created_at DESC");
            $stmt->execute(['sid' => $student_id]);
            $fees = $stmt->fetchAll(PDO::FETCH_ASSOC);
        } else {
            // Assume fee_types exists
            $stmt = $db->query("SELECT * FROM fee_types");
            $fees = $stmt->fetchAll(PDO::FETCH_ASSOC);
        }
    }
    
    Response::json([
        "success" => true,
        "data" => $fees
    ], 200);
} catch (Exception $e) {
    Response::json(["success" => false, "message" => "Database error: " . $e->getMessage()], 500);
}
?>
