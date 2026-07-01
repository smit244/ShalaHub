<?php
require_once $_SERVER['DOCUMENT_ROOT'] . '/schoolos/includes/security.php';
require_once __DIR__ . '/../../Super admin/config/database.php';

if (!isset($_SESSION['school_admin_id'])) {
    header("Location: ../login.php");
    exit;
}

$school_id = $_SESSION['school_id'] ?? 0;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $school_id) {
    $database = new Database();
    $conn = $database->getConnection();
    
    $school_name = trim($_POST['school_name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $address = trim($_POST['address'] ?? '');
    
    if (!$conn || empty($school_name)) {
        $_SESSION['error'] = "School Name is required.";
        header('Location: edit.php');
        exit;
    }
    
    try {
        // Handle logo upload
        $logoUpdateSql = "";
        $logoParams = [];
        
        if (isset($_FILES['logo']) && $_FILES['logo']['error'] === UPLOAD_ERR_OK) {
            $uploadDir = __DIR__ . '/../../uploads/school_' . $school_id . '/logos/';
            
            // Create dir if not exists
            if (!file_exists($uploadDir)) {
                mkdir($uploadDir, 0777, true);
            }
            
            $fileExt = strtolower(pathinfo($_FILES['logo']['name'], PATHINFO_EXTENSION));
            $allowedExts = ['jpg', 'jpeg', 'png'];
            
            if (in_array($fileExt, $allowedExts)) {
                $newFileName = 'logo_' . $school_id . '_' . time() . '.' . $fileExt;
                $destPath = $uploadDir . $newFileName;
                
                if (move_uploaded_file($_FILES['logo']['tmp_name'], $destPath)) {
                    $logoUpdateSql = ", logo = :logo";
                    $logoParams[':logo'] = $newFileName;
                    
                    // Update session logo as well
                    $_SESSION['school_logo'] = $newFileName;
                }
            } else {
                $_SESSION['error'] = "Invalid file type for logo. Only JPG and PNG allowed.";
                header('Location: edit.php');
                exit;
            }
        }
        
        // Update DB
        $query = "UPDATE schools SET school_name = :name, email = :email, phone = :phone, address = :address {$logoUpdateSql} WHERE id = :id";
        $stmt = $conn->prepare($query);
        $stmt->bindParam(':name', $school_name);
        $stmt->bindParam(':email', $email);
        $stmt->bindParam(':phone', $phone);
        $stmt->bindParam(':address', $address);
        $stmt->bindParam(':id', $school_id);
        
        // Bind logo param if present
        if (!empty($logoParams)) {
            $stmt->bindParam(':logo', $logoParams[':logo']);
        }
        
        $stmt->execute();
        
        // Update session name just in case
        $_SESSION['school_name'] = $school_name;
        
        $_SESSION['success'] = "School profile updated successfully!";
        header('Location: index.php');
        exit;
        
    } catch (PDOException $e) {
        $_SESSION['error'] = "Error updating profile: " . $e->getMessage();
        header('Location: edit.php');
        exit;
    }
} else {
    header('Location: index.php');
    exit;
}
