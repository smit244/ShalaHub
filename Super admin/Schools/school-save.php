<?php
session_start();
require_once __DIR__ . '/../config/database.php';

if (!isset($_SESSION['admin_id'])) {
    header("Location: ../login.php");
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $school_name = $_POST['school_name'] ?? '';
    $school_code = $_POST['school_code'] ?? '';
    $email = $_POST['email'] ?? '';
    $phone = $_POST['phone'] ?? '';
    $address = $_POST['address'] ?? '';
    $status = $_POST['status'] ?? 'active';

    if (empty($school_name) || empty($school_code) || empty($email)) {
        $_SESSION['error'] = "School Name, Code, and Email are required fields.";
        header("Location: create.php");
        exit;
    }

    $database = new Database();
    $conn = $database->getConnection();

    try {
        // Start transaction
        $conn->beginTransaction();

        // 1. Insert into schools table
        $schoolQuery = "INSERT INTO schools (school_name, school_code, email, phone, address, status) VALUES (:name, :code, :email, :phone, :address, :status)";
        $schoolStmt = $conn->prepare($schoolQuery);
        $schoolStmt->bindParam(':name', $school_name);
        $schoolStmt->bindParam(':code', $school_code);
        $schoolStmt->bindParam(':email', $email);
        $schoolStmt->bindParam(':phone', $phone);
        $schoolStmt->bindParam(':address', $address);
        $schoolStmt->bindParam(':status', $status);
        $schoolStmt->execute();

        $school_id = $conn->lastInsertId();

        // 2. Automatically create School Admin user in `users` table
        // Generate random password
        $chars = 'abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789!@#$%^&*';
        $random_password = substr(str_shuffle($chars), 0, 8);
        $hashed_password = password_hash($random_password, PASSWORD_BCRYPT);

        $userQuery = "INSERT INTO users (school_id, role, name, email, password, status) VALUES (:sid, 'school_admin', :uname, :uemail, :upass, :ustatus)";
        $userStmt = $conn->prepare($userQuery);
        $admin_name = $school_name . " Admin";
        $userStmt->bindParam(':sid', $school_id);
        $userStmt->bindParam(':uname', $admin_name);
        $userStmt->bindParam(':uemail', $email);
        $userStmt->bindParam(':upass', $hashed_password);
        $userStmt->bindParam(':ustatus', $status);
        $userStmt->execute();

        // Commit transaction
        $conn->commit();

        $_SESSION['success'] = "School '$school_name' created successfully! The School Admin password is: <b>$random_password</b> (Please note this down)";
        header("Location: index.php");
        exit;

    } catch (PDOException $e) {
        $conn->rollBack();
        // Check for duplicate entry error
        if ($e->getCode() == 23000) {
            $_SESSION['error'] = "A school with this Code or Email already exists.";
        } else {
            $_SESSION['error'] = "Error saving school: " . $e->getMessage();
        }
        header("Location: create.php");
        exit;
    }
} else {
    header("Location: index.php");
    exit;
}
?>
