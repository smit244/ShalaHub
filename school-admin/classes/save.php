<?php
require_once $_SERVER['DOCUMENT_ROOT'] . '/shalahub/includes/security.php';
require_once __DIR__ . '/../../Super admin/config/database.php';

$school_id = $_SESSION['school_id'] ?? 0;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!$school_id) {
        $_SESSION['error'] = "Session expired or invalid access.";
        header('Location: index.php');
        exit;
    }

    $database = new Database();
    $conn = $database->getConnection();
    
    $class_name = trim($_POST['class_name'] ?? '');

    if ($conn && !empty($class_name)) {
        try {
            $query = "INSERT INTO classes (school_id, class_name) VALUES (:sid, :cname)";
            
            $stmt = $conn->prepare($query);
            $stmt->bindParam(':sid', $school_id);
            $stmt->bindParam(':cname', $class_name);
            
            $stmt->execute();
            
            $_SESSION['success'] = "Class '{$class_name}' added successfully!";
        } catch (PDOException $e) {
            $_SESSION['error'] = "Error adding class: " . $e->getMessage();
        }
    } else {
        $_SESSION['error'] = "Database connection failed or missing required fields.";
    }
    
    header('Location: index.php');
    exit;
} else {
    header('Location: index.php');
    exit;
}
