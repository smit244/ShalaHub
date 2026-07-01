<?php
require_once $_SERVER['DOCUMENT_ROOT'] . '/schoolos/includes/security.php';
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
    
    $year_name = trim($_POST['year_name'] ?? '');
    $start_date = $_POST['start_date'] ?? '';
    $end_date = $_POST['end_date'] ?? '';
    $status = $_POST['status'] ?? 'active';

    if ($conn) {
        try {
            $query = "INSERT INTO academic_years (school_id, year_name, start_date, end_date, status) 
                      VALUES (:sid, :yname, :sdate, :edate, :status)";
            
            $stmt = $conn->prepare($query);
            $stmt->bindParam(':sid', $school_id);
            $stmt->bindParam(':yname', $year_name);
            $stmt->bindParam(':sdate', $start_date);
            $stmt->bindParam(':edate', $end_date);
            $stmt->bindParam(':status', $status);
            
            $stmt->execute();
            
            $_SESSION['success'] = "Academic Year '{$year_name}' added successfully!";
        } catch (PDOException $e) {
            $_SESSION['error'] = "Error adding academic year: " . $e->getMessage();
        }
    } else {
        $_SESSION['error'] = "Database connection failed.";
    }
    
    header('Location: index.php');
    exit;
} else {
    header('Location: index.php');
    exit;
}
