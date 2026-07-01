<?php
require_once $_SERVER['DOCUMENT_ROOT'] . '/schoolos/includes/security.php';
require_once __DIR__ . '/../../Super admin/config/database.php';

if (!isset($_SESSION['school_id'])) {
    exit('Unauthorized');
}

$school_id = $_SESSION['school_id'];
$class_id = $_SESSION['class_id'];
$section_id = $_SESSION['section_id'];
$id = isset($_GET['id']) ? intval($_GET['id']) : 0;

$database = new Database();
$conn = $database->getConnection();

if ($conn && $id > 0) {
    // Only allow download if it belongs to student's class and section
    $stmt = $conn->prepare("SELECT title, file_path, file_type FROM study_materials WHERE id = :id AND school_id = :sid AND class_id = :cid AND (section_id = :secid OR section_id IS NULL OR section_id = 0)");
    $stmt->execute([':id' => $id, ':sid' => $school_id, ':cid' => $class_id, ':secid' => $section_id]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($row) {
        $file_path = __DIR__ . '/../../uploads/school_' . $school_id . '/study_materials/' . $row['file_path'];
        
        if (file_exists($file_path)) {
            $file_extension = strtolower($row['file_type']);
            $mime_types = [
                'pdf' => 'application/pdf',
                'doc' => 'application/msword',
                'docx'=> 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
                'xls' => 'application/vnd.ms-excel',
                'xlsx'=> 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                'ppt' => 'application/vnd.ms-powerpoint',
                'pptx'=> 'application/vnd.openxmlformats-officedocument.presentationml.presentation',
                'zip' => 'application/zip',
                'jpg' => 'image/jpeg',
                'jpeg'=> 'image/jpeg',
                'png' => 'image/png',
            ];
            
            $content_type = isset($mime_types[$file_extension]) ? $mime_types[$file_extension] : 'application/octet-stream';
            $download_filename = preg_replace('/[^a-zA-Z0-9_-]/', '_', $row['title']) . '.' . $file_extension;

            header('Content-Type: ' . $content_type);
            header('Content-Disposition: attachment; filename="' . $download_filename . '"');
            header('Content-Length: ' . filesize($file_path));
            header('Cache-Control: private, max-age=0, must-revalidate');
            header('Pragma: public');
            
            if (ob_get_length()) {
                ob_clean();
            }
            flush();
            readfile($file_path);
            exit;
        }
    }
}

echo "File not found or unauthorized.";
exit;
?>
