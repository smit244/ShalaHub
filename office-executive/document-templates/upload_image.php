<?php
require_once __DIR__ . '/../../Super admin/config/database.php';
session_start();

$school_id = $_SESSION['school_id'] ?? 0;

if (!$school_id) {
    echo json_encode(['error' => 'Unauthorized']);
    exit;
}

$upload_dir = __DIR__ . '/../../uploads/templates/';
if (!is_dir($upload_dir)) {
    mkdir($upload_dir, 0755, true);
}

$response = ['data' => []];

if (isset($_FILES['files'])) {
    $files = $_FILES['files'];
    
    // If multiple files are uploaded, GrapesJS sends them as an array
    $is_array = is_array($files['name']);
    $count = $is_array ? count($files['name']) : 1;
    
    for ($i = 0; $i < $count; $i++) {
        $name = $is_array ? $files['name'][$i] : $files['name'];
        $tmp_name = $is_array ? $files['tmp_name'][$i] : $files['tmp_name'];
        $error = $is_array ? $files['error'][$i] : $files['error'];
        
        if ($error === UPLOAD_ERR_OK) {
            $ext = strtolower(pathinfo($name, PATHINFO_EXTENSION));
            if (in_array($ext, ['jpg', 'jpeg', 'png', 'gif', 'svg', 'webp'])) {
                $new_name = 'template_' . $school_id . '_' . time() . '_' . rand(1000, 9999) . '.' . $ext;
                $dest = $upload_dir . $new_name;
                
                if (move_uploaded_file($tmp_name, $dest)) {
                    $protocol = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? "https" : "http";
                    $host = $_SERVER['HTTP_HOST'];
                    $url = $protocol . '://' . $host . '/shalahub/uploads/templates/' . $new_name;
                    $response['data'][] = ['src' => $url];
                }
            }
        }
    }
}

header('Content-Type: application/json');
echo json_encode($response);
