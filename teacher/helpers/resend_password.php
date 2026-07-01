<?php
require_once $_SERVER['DOCUMENT_ROOT'] . '/schoolos/includes/security.php';
require_once __DIR__ . '/../../../Super admin/config/database.php';
require_once __DIR__ . '/../../../Super admin/config/smtp.php';
require_once $_SERVER['DOCUMENT_ROOT'] . '/schoolos/includes/auth_helper.php';

require_login('teacher');

$school_id = $_SESSION['school_id'] ?? 0;
$teacher_id = $_SESSION['teacher_id'] ?? 0;
$id = $_GET['id'] ?? null;
$role = 'student'; // Teachers can only reset student passwords

if (!$id) {
    $_SESSION['error'] = "Invalid request.";
    header("Location: ../students/index.php");
    exit;
}

$database = new Database();
$conn = $database->getConnection();

try {
    // 1. Verify that this student belongs to a class taught by this teacher
    $verifyQuery = "
        SELECT s.email, s.first_name, s.last_name, CONCAT(s.first_name, ' ', s.last_name) as name
        FROM students s
        WHERE s.id = :id AND s.school_id = :sid AND s.status = 'active'
          AND s.class_id IN (SELECT class_id FROM teacher_subjects WHERE teacher_id = :tid)
        LIMIT 1
    ";
    $stmt = $conn->prepare($verifyQuery);
    $stmt->execute([':id' => $id, ':sid' => $school_id, ':tid' => $teacher_id]);
    $userRecord = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$userRecord || empty($userRecord['email'])) {
        throw new Exception("Student not found, or they don't have an email address, or they are not in your assigned classes.");
    }

    $email = $userRecord['email'];
    $name = $userRecord['name'];

    // 2. Check if user exists in the `users` table
    $checkUser = $conn->prepare("SELECT id FROM users WHERE email = :email AND role = :role LIMIT 1");
    $checkUser->execute([':email' => $email, ':role' => $role]);
    
    if ($checkUser->rowCount() === 0) {
        throw new Exception("Login account not found for this student. They might not be fully registered yet.");
    }

    // 3. Generate new password
    $raw_password = substr(str_shuffle('abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789!@#$%^&*'), 0, 10);
    $hashed_password = password_hash($raw_password, PASSWORD_DEFAULT);

    // 4. Update the `users` table
    $updateStmt = $conn->prepare("UPDATE users SET password = :hash WHERE email = :email AND role = :role");
    $updateStmt->execute([':hash' => $hashed_password, ':email' => $email, ':role' => $role]);

    // 5. Send email
    $subject = "Your Password Has Been Reset - SchoolOS";
    $message = "
    <div style='font-family: Arial, sans-serif; max-width: 600px; margin: 0 auto;'>
        <h2 style='color: #4f46e5;'>Hello {$name},</h2>
        <p>Your password for the SchoolOS Student portal has been successfully reset by your teacher.</p>
        <p>Your new login credentials are:</p>
        <div style='background: #f3f4f6; padding: 15px; border-radius: 8px; margin: 20px 0;'>
            <p style='margin: 5px 0;'><strong>Email/ID:</strong> {$email}</p>
            <p style='margin: 5px 0;'><strong>New Password:</strong> {$raw_password}</p>
        </div>
        <p>For your security, we strongly recommend logging in and changing this password as soon as possible.</p>
        <p>Best regards,<br>SchoolOS Team</p>
    </div>";

    if (sendEmail($email, $subject, $message)) {
        $_SESSION['success'] = "New password generated and emailed to {$email} successfully.";
    } else {
        throw new Exception("Password was updated in the database, but we failed to send the email. Please try again.");
    }

} catch (Exception $e) {
    $_SESSION['error'] = $e->getMessage();
}

header("Location: ../students/index.php");
exit;
?>
