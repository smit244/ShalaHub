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
    
    $setting_type = $_POST['setting_type'] ?? '';
    
    if (!$conn) {
        $_SESSION['error'] = "Database connection error.";
        header('Location: general.php');
        exit;
    }
    
    if ($setting_type === 'general') {
        $school_name = trim($_POST['school_name'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $phone = trim($_POST['phone'] ?? '');
        $address = trim($_POST['address'] ?? '');
        
        if (empty($school_name)) {
            $_SESSION['error'] = "School Name is required.";
            header('Location: general.php');
            exit;
        }
        
        try {
            $query = "UPDATE schools SET school_name = :name, email = :email, phone = :phone, address = :address WHERE id = :id";
            $stmt = $conn->prepare($query);
            $stmt->bindParam(':name', $school_name);
            $stmt->bindParam(':email', $email);
            $stmt->bindParam(':phone', $phone);
            $stmt->bindParam(':address', $address);
            $stmt->bindParam(':id', $school_id);
            $stmt->execute();
            
            $_SESSION['school_name'] = $school_name;
            $_SESSION['success'] = "General settings updated successfully!";
            header('Location: general.php');
            exit;
        } catch (PDOException $e) {
            $_SESSION['error'] = "Error updating settings: " . $e->getMessage();
            header('Location: general.php');
            exit;
        }
        
    } elseif ($setting_type === 'logo') {
        if (isset($_FILES['logo']) && $_FILES['logo']['error'] === UPLOAD_ERR_OK) {
            $uploadDir = __DIR__ . '/../../uploads/school_' . $school_id . '/logos/';
            
            if (!file_exists($uploadDir)) {
                mkdir($uploadDir, 0777, true);
            }
            
            $fileExt = strtolower(pathinfo($_FILES['logo']['name'], PATHINFO_EXTENSION));
            $allowedExts = ['jpg', 'jpeg', 'png'];
            
            if (in_array($fileExt, $allowedExts)) {
                $newFileName = 'logo_' . $school_id . '_' . time() . '.' . $fileExt;
                $destPath = $uploadDir . $newFileName;
                
                if (move_uploaded_file($_FILES['logo']['tmp_name'], $destPath)) {
                    try {
                        $query = "UPDATE schools SET logo = :logo WHERE id = :id";
                        $stmt = $conn->prepare($query);
                        $stmt->bindParam(':logo', $newFileName);
                        $stmt->bindParam(':id', $school_id);
                        $stmt->execute();
                        
                        $_SESSION['school_logo'] = $newFileName;
                        $_SESSION['success'] = "School logo updated successfully!";
                    } catch (PDOException $e) {
                        $_SESSION['error'] = "Database error: " . $e->getMessage();
                    }
                } else {
                    $_SESSION['error'] = "Error saving uploaded file.";
                }
            } else {
                $_SESSION['error'] = "Invalid file type. Only JPG and PNG allowed.";
            }
        } else {
            $_SESSION['error'] = "Please select a valid image file.";
        }
        header('Location: logo-settings.php');
        exit;
    } else {
        header('Location: general.php');
        exit;
    }
} else {
    header('Location: general.php');
    exit;
}
