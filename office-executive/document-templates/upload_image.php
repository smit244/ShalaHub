<?php
require_once __DIR__ . '/../../Super admin/config/database.php';
session_start();

$school_id = $_SESSION['school_id'] ?? 0;

if (!isset($_SESSION['office_executive_id']) || !$school_id) {
    header('Content-Type: application/json');
    echo json_encode(['error' => 'Unauthorized']);
    exit;
}

$upload_dir = __DIR__ . '/../../uploads/school_' . $school_id . '/templates/';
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
            $allowed_mimes = [
                'jpg' => 'image/jpeg',
                'jpeg' => 'image/jpeg',
                'png' => 'image/png',
                'gif' => 'image/gif',
                'webp' => 'image/webp',
                'svg' => 'image/svg+xml'
            ];
            
            if (isset($allowed_mimes[$ext])) {
                $finfo = finfo_open(FILEINFO_MIME_TYPE);
                $mime = finfo_file($finfo, $tmp_name);
                finfo_close($finfo);
                
                if ($mime === $allowed_mimes[$ext]) {
                    $valid = true;
                    // Prevent Stored XSS inside SVG uploads
                    if ($ext === 'svg') {
                        $content = file_get_contents($tmp_name);
                        if (preg_match('/<script[\s>]/i', $content) || preg_match('/on[a-z]+\s*=/i', $content)) {
                            $valid = false;
                        }
                    }
                    
                    if ($valid) {
                        $new_name = 'template_' . $school_id . '_' . time() . '_' . rand(1000, 9999) . '.' . $ext;
                        $dest = $upload_dir . $new_name;
                        
                        if (move_uploaded_file($tmp_name, $dest)) {
                            $protocol = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? "https" : "http";
                            $host = $_SERVER['HTTP_HOST'];
                            $url = $protocol . '://' . $host . '/schoolos/uploads/school_' . $school_id . '/templates/' . $new_name;
                            $response['data'][] = ['src' => $url];
                        }
                    }
                }
            }
        }
    }
}

header('Content-Type: application/json');
echo json_encode($response);
?>
