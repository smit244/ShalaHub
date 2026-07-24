<?php
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Methods: POST, OPTIONS");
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

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    ApiResponse::error("Method not allowed", [], 405);
}

$user = authenticate();
if ($user['role'] !== 'student' && $user['role'] !== 'super_admin') {
    ApiResponse::error("Only students can submit homework.", [], 403);
}

$data = json_decode(file_get_contents("php://input"));
$validator = new Validator();

$rules = [
    'homework_id' => 'required|numeric'
];

if (!$validator->validate($data, $rules)) {
    ApiResponse::error("Validation failed", $validator->getErrors(), 400);
}

$db = (new Database())->getConnection();

$studentStmt = $db->prepare("SELECT id FROM students WHERE email = :email LIMIT 1");
$studentStmt->execute(['email' => $user['email']]);
$studentId = $studentStmt->fetchColumn();

if (!$studentId) {
    ApiResponse::error("Student record not found", [], 404);
}

$homeworkId = (int) $data->homework_id;
$fileUrl = isset($data->file_url) ? Validator::sanitize($data->file_url) : null;
$remarks = isset($data->remarks) ? Validator::sanitize($data->remarks) : null;
$submissionDate = date('Y-m-d H:i:s');

try {
    // Check if already submitted
    $checkStmt = $db->prepare("SELECT id FROM homework_submissions WHERE homework_id = :hid AND student_id = :sid LIMIT 1");
    $checkStmt->execute(['hid' => $homeworkId, 'sid' => $studentId]);
    
    if ($checkStmt->rowCount() > 0) {
        // Update submission
        $updateStmt = $db->prepare("UPDATE homework_submissions SET file_url = :url, remarks = :remarks, submission_date = :sdate WHERE homework_id = :hid AND student_id = :sid");
        $updateStmt->execute([
            ':url' => $fileUrl,
            ':remarks' => $remarks,
            ':sdate' => $submissionDate,
            ':hid' => $homeworkId,
            ':sid' => $studentId
        ]);
        ApiResponse::success("Homework submission updated.");
    } else {
        // Insert submission
        $insertStmt = $db->prepare("INSERT INTO homework_submissions (homework_id, student_id, file_url, remarks, submission_date) VALUES (:hid, :sid, :url, :remarks, :sdate)");
        $insertStmt->execute([
            ':hid' => $homeworkId,
            ':sid' => $studentId,
            ':url' => $fileUrl,
            ':remarks' => $remarks,
            ':sdate' => $submissionDate
        ]);
        ApiResponse::success("Homework submitted successfully.");
    }
} catch (Exception $e) {
    ApiResponse::error("Failed to submit homework: " . $e->getMessage(), [], 500);
}
?>
