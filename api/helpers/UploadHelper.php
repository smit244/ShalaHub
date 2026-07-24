<?php
class UploadHelper {
    private static $allowedImageTypes = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
    private static $allowedDocTypes = ['application/pdf', 'application/msword', 'application/vnd.openxmlformats-officedocument.wordprocessingml.document'];
    
    public static function uploadFile($file, $destinationDir, $type = 'image', $maxSize = 5242880) { // 5MB default
        if (!isset($file['error']) || is_array($file['error'])) {
            return ["success" => false, "message" => "Invalid parameters."];
        }

        switch ($file['error']) {
            case UPLOAD_ERR_OK:
                break;
            case UPLOAD_ERR_NO_FILE:
                return ["success" => false, "message" => "No file sent."];
            case UPLOAD_ERR_INI_SIZE:
            case UPLOAD_ERR_FORM_SIZE:
                return ["success" => false, "message" => "Exceeded filesize limit."];
            default:
                return ["success" => false, "message" => "Unknown errors."];
        }

        if ($file['size'] > $maxSize) {
            return ["success" => false, "message" => "Exceeded filesize limit."];
        }

        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $ext = array_search(
            $finfo->file($file['tmp_name']),
            $type === 'image' ? self::$allowedImageTypes : array_merge(self::$allowedImageTypes, self::$allowedDocTypes),
            true
        );

        if (false === $ext) {
            return ["success" => false, "message" => "Invalid file format."];
        }

        $uploadDir = __DIR__ . '/../../uploads/' . $destinationDir . '/';
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0777, true);
        }

        $fileName = sprintf('%s.%s', sha1_file($file['tmp_name']) . '_' . time(), 
            pathinfo($file['name'], PATHINFO_EXTENSION));
            
        $destinationPath = $uploadDir . $fileName;

        if (!move_uploaded_file($file['tmp_name'], $destinationPath)) {
            return ["success" => false, "message" => "Failed to move uploaded file."];
        }

        return [
            "success" => true,
            "file_path" => 'uploads/' . $destinationDir . '/' . $fileName,
            "file_name" => $fileName
        ];
    }
}
?>
