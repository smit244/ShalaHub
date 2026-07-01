<?php
require_once $_SERVER['DOCUMENT_ROOT'] . '/schoolos/includes/security.php';
require_once __DIR__ . '/../../Super admin/config/database.php';
require_once __DIR__ . '/../../Super admin/config/smtp.php';
require_once $_SERVER['DOCUMENT_ROOT'] . '/schoolos/includes/auth_helper.php';

if (!isset($_SESSION['school_admin_id'])) {
    header("Location: ../login.php");
    exit;
}

$school_id = $_SESSION['school_id'] ?? 0;
$id = $_GET['id'] ?? null;
$role = $_GET['role'] ?? null;

if (!$id || !$role || !in_array($role, ['teacher', 'student'])) {
    $_SESSION['error'] = "Invalid request.";
    header("Location: ../dashboard.php");
    exit;
}

$redirect_path = "../{$role}s/index.php";

$database = new Database();
$conn = $database->getConnection();

try {
    // 1. Fetch user details from specific table
    $table = ($role === 'teacher') ? 'teachers' : 'students';
    
    // Build query based on table structure
    if ($role === 'teacher') {
        $query = "SELECT email, first_name, last_name, CONCAT(first_name, ' ', last_name) as name FROM $table WHERE id = :id AND school_id = :sid LIMIT 1";
    } else {
        $query = "SELECT email, first_name, last_name, CONCAT(first_name, ' ', last_name) as name FROM $table WHERE id = :id AND school_id = :sid LIMIT 1";
    }

    $stmt = $conn->prepare($query);
    $stmt->execute([':id' => $id, ':sid' => $school_id]);
    $userRecord = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$userRecord || empty($userRecord['email'])) {
        throw new Exception("User not found or no email address provided for this user.");
    }

    $email = $userRecord['email'];
    $name = $userRecord['name'];

    // 2. Check if user exists in the `users` table
    $checkUser = $conn->prepare("SELECT id FROM users WHERE email = :email AND role = :role LIMIT 1");
    $checkUser->execute([':email' => $email, ':role' => $role]);
    
    // 3. Generate new password
    $raw_password = substr(str_shuffle('abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789!@#$%^&*'), 0, 10);
    $hashed_password = password_hash($raw_password, PASSWORD_DEFAULT);

    if ($checkUser->rowCount() === 0) {
        // Create the user if they don't exist
        $insertStmt = $conn->prepare("INSERT INTO users (school_id, role, name, email, password, status) VALUES (:sid, :role, :name, :email, :hash, 'active')");
        $insertStmt->execute([
            ':sid' => $school_id,
            ':role' => $role,
            ':name' => $name,
            ':email' => $email,
            ':hash' => $hashed_password
        ]);
    } else {
        // 4. Update the `users` table
        $updateStmt = $conn->prepare("UPDATE users SET password = :hash WHERE email = :email AND role = :role");
        $updateStmt->execute([':hash' => $hashed_password, ':email' => $email, ':role' => $role]);
    }

    // 5. Send email
    $subject = "Your Password Has Been Reset - SchoolOS";
    $message = "
    <div style='font-family: Arial, sans-serif; max-width: 600px; margin: 0 auto;'>
        <h2 style='color: #4f46e5;'>Hello {$name},</h2>
        <p>Your password for the SchoolOS {$role} portal has been successfully reset by your school administrator.</p>
        <p>Your new login credentials are:</p>
        <div style='background: #f3f4f6; padding: 15px; border-radius: 8px; margin: 20px 0;'>
            <p style='margin: 5px 0;'><strong>Email/ID:</strong> {$email}</p>
            <p style='margin: 5px 0;'><strong>New Password:</strong> {$raw_password}</p>
        </div>
        <p>For your security, we strongly recommend logging in and changing this password as soon as possible.</p>
        <p>Best regards,<br>SchoolOS Admin Team</p>
    </div>";

    if (sendEmail($email, $subject, $message)) {
        $_SESSION['success'] = "New password generated and emailed to {$email} successfully.";
    } else {
        throw new Exception("Password was updated in the database, but we failed to send the email. Please try again.");
    }

} catch (Exception $e) {
    $_SESSION['error'] = $e->getMessage();
}

header("Location: $redirect_path");
exit;
?>
