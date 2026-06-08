<?php
require_once $_SERVER['DOCUMENT_ROOT'] . '/shalahub/includes/security.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/smtp.php';

// Check if admin is logged in
if (!isset($_SESSION['admin_id'])) {
    header("Location: ../login.php");
    exit;
}

if (!isset($_GET['id']) || empty($_GET['id'])) {
    header("Location: index.php");
    exit;
}

$school_id = $_GET['id'];

$database = new Database();
$conn = $database->getConnection();

try {
    // Check if school exists
    $stmt = $conn->prepare("SELECT * FROM schools WHERE id = :id");
    $stmt->bindParam(':id', $school_id);
    $stmt->execute();
    $school = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$school) {
        $_SESSION['error'] = "School not found.";
        header("Location: index.php");
        exit;
    }

    $school_name = $school['school_name'];

    // Find the school admin user
    $userStmt = $conn->prepare("SELECT * FROM users WHERE school_id = :sid AND role = 'school_admin' LIMIT 1");
    $userStmt->bindParam(':sid', $school_id);
    $userStmt->execute();
    $user = $userStmt->fetch(PDO::FETCH_ASSOC);

    if (!$user) {
        $_SESSION['error'] = "School admin user not found for this school.";
        header("Location: index.php");
        exit;
    }

    $user_id = $user['id'];
    $login_email = $user['email'];

    // Generate a new random password
    $chars = 'abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789!@#$%^&*';
    $random_password = substr(str_shuffle($chars), 0, 8);
    $hashed_password = password_hash($random_password, PASSWORD_BCRYPT);

    // Update password in the database
    $updateStmt = $conn->prepare("UPDATE users SET password = :upass WHERE id = :uid");
    $updateStmt->bindParam(':upass', $hashed_password);
    $updateStmt->bindParam(':uid', $user_id);
    $updateStmt->execute();

    // Send Email to School Admin
    $subject = "ShalaHub - Your New Login Credentials";
    $emailBody = "
        <html>
        <body style='font-family: Arial, sans-serif; line-height: 1.6;'>
            <h2>Hello, {$school_name}!</h2>
            <p>Your login credentials have been reset by the ShalaHub Super Admin.</p>
            <p>You can login to your school admin panel using the new credentials below:</p>
            <div style='background: #f4f4f4; padding: 15px; border-radius: 5px; margin: 15px 0;'>
                <p style='margin:0;'><b>Login ID / Email:</b> {$login_email}</p>
                <p style='margin:0; margin-top:5px;'><b>Password:</b> {$random_password}</p>
            </div>
            <p>Please login and change your password immediately.</p>
            <p>Regards,<br>ShalaHub Super Admin</p>
        </body>
        </html>
    ";
    
    sendEmail($login_email, $subject, $emailBody);

    $_SESSION['success'] = "New login credentials have been successfully reset and sent to <b>$login_email</b>.";
    header("Location: index.php");
    exit;

} catch (PDOException $e) {
    $_SESSION['error'] = "Error resending credentials: " . $e->getMessage();
    header("Location: index.php");
    exit;
}
?>
