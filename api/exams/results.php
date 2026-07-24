<?php
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Methods: GET, POST, OPTIONS");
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

$user = authenticate();
$db = clone (new Database())->getConnection();

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    // Get results
    $exam_id = isset($_GET['exam_id']) ? (int) $_GET['exam_id'] : null;
    $student_id = isset($_GET['student_id']) ? (int) $_GET['student_id'] : null;
    
    if ($user['role'] === 'student') {
        $stmt = $db->prepare("SELECT id FROM students WHERE email = :email LIMIT 1");
        $stmt->execute(['email' => $user['email']]);
        $student_id = $stmt->fetchColumn();
    }
    
    if (!$exam_id && !$student_id) {
        ApiResponse::error("exam_id or student_id parameter is required", [], 400);
    }
    
    try {
        $query = "SELECT r.id, r.exam_id, r.student_id, r.marks_obtained, r.remarks, e.title as exam_title, e.subject, e.total_marks, e.date
                  FROM exam_results r
                  JOIN exams e ON r.exam_id = e.id ";
        $params = [];
        
        if ($exam_id && $student_id) {
            $query .= "WHERE r.exam_id = :exam_id AND r.student_id = :student_id LIMIT 1";
            $params = [':exam_id' => $exam_id, ':student_id' => $student_id];
        } elseif ($exam_id) {
            $query .= "WHERE r.exam_id = :exam_id";
            $params = [':exam_id' => $exam_id];
        } else {
            $query .= "WHERE r.student_id = :student_id";
            $params = [':student_id' => $student_id];
        }
        
        $stmt = $db->prepare($query);
        $stmt->execute($params);
        $results = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        ApiResponse::success("Exam results retrieved", $results);
    } catch (Exception $e) {
        ApiResponse::error("Database error: " . $e->getMessage(), [], 500);
    }
} elseif ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Submit results
    if ($user['role'] !== 'admin' && $user['role'] !== 'school_admin' && $user['role'] !== 'teacher' && $user['role'] !== 'super_admin') {
        ApiResponse::error("Unauthorized access", [], 403);
    }

    $data = json_decode(file_get_contents("php://input"));
    $validator = new Validator();
    
    if (!isset($data->exam_id) || !isset($data->results) || !is_array($data->results)) {
        ApiResponse::error("exam_id and results array are required", [], 400);
    }
    
    $examId = (int) $data->exam_id;
    
    try {
        $db->beginTransaction();
        $stmt = $db->prepare("INSERT INTO exam_results (exam_id, student_id, marks_obtained, remarks) VALUES (:eid, :sid, :marks, :remarks) ON DUPLICATE KEY UPDATE marks_obtained = :marks, remarks = :remarks");
        
        foreach ($data->results as $res) {
            if (isset($res->student_id) && isset($res->marks_obtained)) {
                $stmt->execute([
                    ':eid' => $examId,
                    ':sid' => (int) $res->student_id,
                    ':marks' => (float) $res->marks_obtained,
                    ':remarks' => isset($res->remarks) ? Validator::sanitize($res->remarks) : null
                ]);
            }
        }
        $db->commit();
        ApiResponse::success("Exam results submitted successfully.");
    } catch (Exception $e) {
        $db->rollBack();
        ApiResponse::error("Failed to submit exam results: " . $e->getMessage(), [], 500);
    }
} else {
    ApiResponse::error("Method not allowed", [], 405);
}
?>
