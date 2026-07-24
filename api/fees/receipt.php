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
require_once '../helpers/Validator.php';

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    ApiResponse::error("Method not allowed", [], 405);
}

$user = authenticate();
$db = clone (new Database())->getConnection();

$receipt_number = isset($_GET['receipt_number']) ? Validator::sanitize($_GET['receipt_number']) : null;

if (!$receipt_number) {
    ApiResponse::error("receipt_number parameter is required", [], 400);
}

try {
    $stmt = $db->prepare("
        SELECT fc.*, s.first_name, s.last_name, s.roll_no, s.gr_number, c.class_name, sec.section_name, u.name as collected_by_name
        FROM fee_collections fc
        JOIN students s ON fc.student_id = s.id
        LEFT JOIN classes c ON s.class_id = c.id
        LEFT JOIN sections sec ON s.section_id = sec.id
        LEFT JOIN users u ON fc.collected_by = u.id
        WHERE fc.receipt_number = :receipt_number LIMIT 1
    ");
    $stmt->execute(['receipt_number' => $receipt_number]);
    
    $receipt = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$receipt) {
        ApiResponse::error("Receipt not found", [], 404);
    }
    
    // Check access for students
    if ($user['role'] === 'student') {
        $studentStmt = $db->prepare("SELECT id FROM students WHERE email = :email LIMIT 1");
        $studentStmt->execute(['email' => $user['email']]);
        $studentId = $studentStmt->fetchColumn();
        
        if ($receipt['student_id'] != $studentId) {
            ApiResponse::error("Unauthorized access to this receipt", [], 403);
        }
    }
    
    ApiResponse::success("Receipt retrieved", $receipt);
} catch (Exception $e) {
    ApiResponse::error("Database error: " . $e->getMessage(), [], 500);
}
?>
