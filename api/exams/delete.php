<?php
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Methods: DELETE, OPTIONS");
header("Access-Control-Max-Age: 3600");
header("Access-Control-Allow-Headers: Content-Type, Access-Control-Allow-Headers, Authorization, X-Requested-With");

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

require_once '../config/database.php';
require_once '../config/auth_middleware.php';
require_once '../helpers/ApiResponse.php';

if ($_SERVER['REQUEST_METHOD'] !== 'DELETE') {
    ApiResponse::error("Method not allowed", [], 405);
}

$user = authenticate();
if ($user['role'] !== 'admin' && $user['role'] !== 'school_admin' && $user['role'] !== 'teacher' && $user['role'] !== 'super_admin') {
    ApiResponse::error("Unauthorized access", [], 403);
}

$id = isset($_GET['id']) ? (int) $_GET['id'] : 0;

if ($id <= 0) {
    ApiResponse::error("Invalid exam ID", [], 400);
}

$db = clone (new Database())->getConnection();

try {
    $stmt = $db->prepare("DELETE FROM exams WHERE id = :id");
    if ($stmt->execute(['id' => $id])) {
        // Optional: Also delete exam results
        $resStmt = $db->prepare("DELETE FROM exam_results WHERE exam_id = :id");
        $resStmt->execute(['id' => $id]);
        
        ApiResponse::success("Exam deleted successfully.");
    } else {
        ApiResponse::error("Failed to delete exam.", [], 500);
    }
} catch (Exception $e) {
    ApiResponse::error("Failed to delete exam: " . $e->getMessage(), [], 500);
}
?>
