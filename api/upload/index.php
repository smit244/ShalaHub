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

require_once '../config/auth_middleware.php';
require_once '../helpers/ApiResponse.php';
require_once '../helpers/UploadHelper.php';
require_once '../helpers/Validator.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    ApiResponse::error("Method not allowed", [], 405);
}

$user = authenticate();

if (!isset($_FILES['file']) || !isset($_POST['type'])) {
    ApiResponse::error("file and type parameters are required", [], 400);
}

$type = Validator::sanitize($_POST['type']); // 'student_photo', 'teacher_photo', 'homework', 'document'
$file = $_FILES['file'];

$result = [];

switch ($type) {
    case 'student_photo':
        if ($user['role'] !== 'admin' && $user['role'] !== 'school_admin' && $user['role'] !== 'office_executive' && $user['role'] !== 'student' && $user['role'] !== 'super_admin') {
            ApiResponse::error("Unauthorized", [], 403);
        }
        $result = UploadHelper::uploadFile($file, 'students', 'image');
        break;
        
    case 'teacher_photo':
        if ($user['role'] !== 'admin' && $user['role'] !== 'school_admin' && $user['role'] !== 'teacher' && $user['role'] !== 'super_admin') {
            ApiResponse::error("Unauthorized", [], 403);
        }
        $result = UploadHelper::uploadFile($file, 'teachers', 'image');
        break;
        
    case 'homework':
        if ($user['role'] !== 'teacher' && $user['role'] !== 'student' && $user['role'] !== 'admin' && $user['role'] !== 'super_admin') {
            ApiResponse::error("Unauthorized", [], 403);
        }
        $result = UploadHelper::uploadFile($file, 'homework', 'document');
        break;
        
    case 'document':
        $result = UploadHelper::uploadFile($file, 'documents', 'document');
        break;
        
    default:
        ApiResponse::error("Invalid upload type", [], 400);
}

if ($result['success']) {
    ApiResponse::success("File uploaded successfully", [
        "file_url" => $result['file_path'],
        "file_name" => $result['file_name']
    ], 201);
} else {
    ApiResponse::error($result['message'], [], 400);
}
?>
