<?php
require_once $_SERVER['DOCUMENT_ROOT'] . '/schoolos/includes/security.php';
require_once __DIR__ . '/../config/database.php';

if (!isset($_SESSION['admin_id'])) {
    header("Location: ../login.php");
    exit;
}

$database = new Database();
$conn = $database->getConnection();
$admin_id = $_SESSION['admin_id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
        $_SESSION['error'] = "Security validation failed. Please try again.";
        header("Location: marketing_assets.php");
        exit;
    }

    $action = $_POST['action'] ?? '';

    if ($action === 'create' || $action === 'update') {
        $asset_id = intval($_POST['asset_id'] ?? 0);
        $title = trim($_POST['title'] ?? '');
        $description = trim($_POST['description'] ?? '');
        $asset_type = $_POST['asset_type'] ?? 'Other';
        $status = $_POST['status'] ?? 'Active';
        
        $upload_dir = $_SERVER['DOCUMENT_ROOT'] . '/schoolos/uploads/marketing_assets/';
        if (!is_dir($upload_dir)) {
            mkdir($upload_dir, 0755, true);
        }

        // Handle File Upload
        $file_path = $_POST['current_file_path'] ?? '';
        if (isset($_FILES['asset_file']) && $_FILES['asset_file']['error'] === UPLOAD_ERR_OK) {
            $file_ext = strtolower(pathinfo($_FILES['asset_file']['name'], PATHINFO_EXTENSION));
            $allowed_exts = ['pdf', 'png', 'jpg', 'jpeg', 'zip', 'mp4', 'docx', 'pptx'];
            if (!in_array($file_ext, $allowed_exts)) {
                $_SESSION['error'] = "Invalid file format.";
                header("Location: marketing_assets.php");
                exit;
            }
            $new_file_name = uniqid('asset_') . '.' . $file_ext;
            if (move_uploaded_file($_FILES['asset_file']['tmp_name'], $upload_dir . $new_file_name)) {
                // Delete old file if updating
                if ($file_path && file_exists($upload_dir . $file_path)) {
                    unlink($upload_dir . $file_path);
                }
                $file_path = $new_file_name;
            }
        }

        // Handle Thumbnail Upload
        $thumbnail = $_POST['current_thumbnail'] ?? '';
        if (isset($_FILES['thumbnail']) && $_FILES['thumbnail']['error'] === UPLOAD_ERR_OK) {
            $thumb_ext = strtolower(pathinfo($_FILES['thumbnail']['name'], PATHINFO_EXTENSION));
            if (in_array($thumb_ext, ['png', 'jpg', 'jpeg'])) {
                $new_thumb_name = uniqid('thumb_') . '.' . $thumb_ext;
                if (move_uploaded_file($_FILES['thumbnail']['tmp_name'], $upload_dir . $new_thumb_name)) {
                    if ($thumbnail && file_exists($upload_dir . $thumbnail)) {
                        unlink($upload_dir . $thumbnail);
                    }
                    $thumbnail = $new_thumb_name;
                }
            }
        }

        try {
            if ($action === 'create') {
                if (empty($file_path)) {
                    throw new Exception("Asset file is required.");
                }
                
                $stmt = $conn->prepare("
                    INSERT INTO partner_marketing_assets (title, description, asset_type, file_path, thumbnail, status, created_by)
                    VALUES (?, ?, ?, ?, ?, ?, ?)
                ");
                $stmt->execute([$title, $description, $asset_type, $file_path, $thumbnail, $status, $admin_id]);
                $_SESSION['success'] = "Marketing asset added successfully.";
            } else {
                $stmt = $conn->prepare("
                    UPDATE partner_marketing_assets 
                    SET title = ?, description = ?, asset_type = ?, file_path = ?, thumbnail = ?, status = ?
                    WHERE id = ?
                ");
                $stmt->execute([$title, $description, $asset_type, $file_path, $thumbnail, $status, $asset_id]);
                $_SESSION['success'] = "Marketing asset updated successfully.";
            }
        } catch (Exception $e) {
            $_SESSION['error'] = "Error saving asset: " . $e->getMessage();
        }
        
        header("Location: marketing_assets.php");
        exit;
    }

    if ($action === 'delete') {
        $asset_id = intval($_POST['asset_id'] ?? 0);
        
        try {
            // Get file paths to delete from disk
            $stmt = $conn->prepare("SELECT file_path, thumbnail FROM partner_marketing_assets WHERE id = ?");
            $stmt->execute([$asset_id]);
            $asset = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if ($asset) {
                $upload_dir = $_SERVER['DOCUMENT_ROOT'] . '/schoolos/uploads/marketing_assets/';
                if ($asset['file_path'] && file_exists($upload_dir . $asset['file_path'])) {
                    unlink($upload_dir . $asset['file_path']);
                }
                if ($asset['thumbnail'] && file_exists($upload_dir . $asset['thumbnail'])) {
                    unlink($upload_dir . $asset['thumbnail']);
                }
                
                $stmtDelete = $conn->prepare("DELETE FROM partner_marketing_assets WHERE id = ?");
                $stmtDelete->execute([$asset_id]);
                $_SESSION['success'] = "Asset deleted successfully.";
            }
        } catch (Exception $e) {
            $_SESSION['error'] = "Failed to delete asset: " . $e->getMessage();
        }
        
        header("Location: marketing_assets.php");
        exit;
    }
}
