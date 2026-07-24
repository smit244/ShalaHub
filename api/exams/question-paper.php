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
    $exam_id = isset($_GET['exam_id']) ? (int) $_GET['exam_id'] : null;
    
    if (!$exam_id) {
        ApiResponse::error("exam_id parameter is required", [], 400);
    }
    
    try {
        $stmt = $db->prepare("SELECT id, exam_id, file_url, uploaded_at FROM exam_question_papers WHERE exam_id = :exam_id");
        $stmt->execute(['exam_id' => $exam_id]);
        $papers = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        ApiResponse::success("Question papers retrieved", $papers);
    } catch (Exception $e) {
        ApiResponse::error("Database error: " . $e->getMessage(), [], 500);
    }
} elseif ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if ($user['role'] !== 'admin' && $user['role'] !== 'school_admin' && $user['role'] !== 'teacher' && $user['role'] !== 'super_admin') {
        ApiResponse::error("Unauthorized access", [], 403);
    }

    $data = json_decode(file_get_contents("php://input"));
    $validator = new Validator();
    
    $rules = [
        'exam_id' => 'required|numeric',
        'file_url' => 'required'
    ];

    if (!$validator->validate($data, $rules)) {
        ApiResponse::error("Validation failed", $validator->getErrors(), 400);
    }
    
    try {
        $stmt = $db->prepare("INSERT INTO exam_question_papers (exam_id, file_url, uploaded_at) VALUES (:exam_id, :file_url, NOW())");
        $stmt->execute([
            ':exam_id' => (int) $data->exam_id,
            ':file_url' => Validator::sanitize($data->file_url)
        ]);
        
        ApiResponse::success("Question paper added successfully.", ["id" => $db->lastInsertId()], 201);
    } catch (Exception $e) {
        ApiResponse::error("Failed to add question paper: " . $e->getMessage(), [], 500);
    }
} else {
    ApiResponse::error("Method not allowed", [], 405);
}
?>
