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
require_once '../helpers/Validator.php';
require_once '../helpers/ErrorHandler.php';

if ($_SERVER['REQUEST_METHOD'] !== 'DELETE') {
    ApiResponse::error("Method not allowed", [], 405);
}

$user = authenticate();
if ($user['role'] !== 'admin' && $user['role'] !== 'school_admin' && $user['role'] !== 'office_executive' && $user['role'] !== 'super_admin') {
    ApiResponse::error("Unauthorized access", [], 403);
}

$id = isset($_GET['id']) ? (int) $_GET['id'] : 0;

if ($id <= 0) {
    ApiResponse::error("Invalid student ID", [], 400);
}

$database = new Database();
$db = $database->getConnection();

try {
    $db->beginTransaction();
    
    // Get user_id of student
    $stmt = $db->prepare("SELECT user_id FROM students WHERE id = :id LIMIT 1");
    $stmt->execute(['id' => $id]);
    
    if ($stmt->rowCount() === 0) {
        $db->rollBack();
        ApiResponse::error("Student not found", [], 404);
    }
    
    $userId = $stmt->fetchColumn();

    // Delete student
    $stmt = $db->prepare("DELETE FROM students WHERE id = :id");
    $stmt->execute(['id' => $id]);

    // Delete user
    if ($userId) {
        $userStmt = $db->prepare("DELETE FROM users WHERE id = :user_id");
        $userStmt->execute(['user_id' => $userId]);
    }
    
    $db->commit();
    ApiResponse::success("Student deleted successfully.");
} catch (Exception $e) {
    $db->rollBack();
    ApiResponse::error("Failed to delete student: " . $e->getMessage(), [], 500);
}
?>
