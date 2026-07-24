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

$user = authenticate();
$db = (new Database())->getConnection();

$id = isset($_GET['id']) ? (int) $_GET['id'] : 0;
if ($id <= 0) {
    ApiResponse::error("Invalid exam ID", [], 400);
}

try {
    $stmt = $db->prepare("
        SELECT e.id, e.title, e.description, e.date, e.start_time, e.end_time, e.subject, e.total_marks, e.passing_marks,
               c.class_name, sec.section_name
        FROM exams e
        LEFT JOIN classes c ON e.class_id = c.id
        LEFT JOIN sections sec ON e.section_id = sec.id
        WHERE e.id = :id LIMIT 1
    ");
    $stmt->execute(['id' => $id]);
    
    $exam = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$exam) {
        ApiResponse::error("Exam not found", [], 404);
    }
    
    ApiResponse::success("Exam details retrieved", $exam);
} catch (Exception $e) {
    ApiResponse::error("Database error: " . $e->getMessage(), [], 500);
}
?>
