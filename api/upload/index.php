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

$user = authenticate();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    Response::json(["success" => false, "message" => "Only POST method is allowed"], 405);
}

if (!isset($_FILES['file'])) {
    Response::json(["success" => false, "message" => "No file part in the request"], 400);
}

$file = $_FILES['file'];
$uploadDir = '../../uploads/api/';

if (!is_dir($uploadDir)) {
    mkdir($uploadDir, 0755, true);
}

if ($file['size'] > 5000000) { // 5MB limit
    Response::json(["success" => false, "message" => "File is too large (max 5MB)"], 400);
}

$fileName = time() . '_' . preg_replace("/[^a-zA-Z0-9.-]/", "_", basename($file['name']));
$targetPath = $uploadDir . $fileName;

if (move_uploaded_file($file['tmp_name'], $targetPath)) {
    $protocol = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on') ? "https" : "http";
    $host = $_SERVER['HTTP_HOST'];
    $publicUrl = $protocol . "://" . $host . "/SchoolOS/uploads/api/" . $fileName;
    
    Response::json([
        "success" => true,
        "message" => "File uploaded successfully",
        "url" => $publicUrl
    ], 200);
} else {
    Response::json(["success" => false, "message" => "Failed to upload file"], 500);
}
?>
