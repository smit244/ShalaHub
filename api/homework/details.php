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
$db = clone (new Database())->getConnection();

$id = isset($_GET['id']) ? (int) $_GET['id'] : 0;
if ($id <= 0) {
    ApiResponse::error("Invalid homework ID", [], 400);
}

try {
    $stmt = $db->prepare("
        SELECT h.id, h.title, h.description, h.subject, h.date_assigned, h.due_date, h.attachment_url,
               c.class_name, sec.section_name, tc.first_name as teacher_first_name, tc.last_name as teacher_last_name
        FROM homework h
        LEFT JOIN classes c ON h.class_id = c.id
        LEFT JOIN sections sec ON h.section_id = sec.id
        LEFT JOIN teachers tc ON h.teacher_id = tc.id
        WHERE h.id = :id LIMIT 1
    ");
    $stmt->execute(['id' => $id]);
    
    $homework = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$homework) {
        ApiResponse::error("Homework not found", [], 404);
    }
    
    // If student, get submission status
    if ($user['role'] === 'student') {
        $studentStmt = $db->prepare("SELECT id FROM students WHERE email = :email LIMIT 1");
        $studentStmt->execute(['email' => $user['email']]);
        $studentId = $studentStmt->fetchColumn();
        
        $subStmt = $db->prepare("SELECT id, submission_date, file_url, status, remarks FROM homework_submissions WHERE homework_id = :hid AND student_id = :sid LIMIT 1");
        $subStmt->execute(['hid' => $id, 'sid' => $studentId]);
        
        $homework['submission'] = $subStmt->fetch(PDO::FETCH_ASSOC) ?: null;
    }
    
    ApiResponse::success("Homework details retrieved", $homework);
} catch (Exception $e) {
    ApiResponse::error("Database error: " . $e->getMessage(), [], 500);
}
?>
