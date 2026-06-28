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
    $login_url = "http://" . $_SERVER['HTTP_HOST'] . "/shalahub/school-admin/login.php";
    $subject = "ShalaHub - Your New Login Credentials";
    $emailBody = "
    <!DOCTYPE html>
    <html>
    <head>
        <style>
            body { font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; line-height: 1.6; color: #333; background-color: #f9fafb; margin: 0; padding: 20px; }
            .email-container { max-width: 600px; margin: 0 auto; background: #fff; padding: 40px; border-radius: 12px; box-shadow: 0 4px 15px rgba(0,0,0,0.05); }
            .content p { font-size: 16px; margin-bottom: 15px; }
            .section-title { font-size: 18px; font-weight: bold; color: #1e40af; margin-top: 30px; margin-bottom: 15px; border-bottom: 2px solid #e5e7eb; padding-bottom: 8px; }
            .details-box { background: #f8fafc; padding: 20px; border-radius: 8px; border: 1px solid #e2e8f0; margin-bottom: 25px; }
            .details-list { list-style: none; padding: 0; margin: 0; }
            .details-list li { margin-bottom: 12px; font-size: 15px; }
            .details-list li strong { display: inline-block; width: 150px; color: #475569; }
            .button-container { text-align: center; margin: 40px 0; }
            .btn { display: inline-block; background-color: #2563eb; color: #ffffff; text-decoration: none; padding: 14px 32px; border-radius: 8px; font-weight: bold; font-size: 16px; text-transform: uppercase; letter-spacing: 0.5px; transition: background-color 0.3s; }
            .btn:hover { background-color: #1d4ed8; }
            .footer { margin-top: 40px; padding-top: 20px; border-top: 1px solid #f3f4f6; text-align: left; font-size: 14px; color: #6b7280; }
            .footer strong { color: #111827; font-size: 16px; display: block; margin-top: 15px; }
            .footer em { font-size: 13px; color: #9ca3af; font-style: normal; }
        </style>
    </head>
    <body>
        <div class='email-container'>
            <div class='content'>
                <p>Hello <strong>{$school_name}</strong>,</p>
                
                <p>Your login credentials have been reset by the ShalaHub Super Admin.</p>
                <p>You can login to your school admin panel using the new credentials below:</p>

                <div class='section-title'>New Login Credentials</div>
                <div class='details-box'>
                    <ul class='details-list'>
                        <li><strong>Login URL:</strong> <a href='{$login_url}'>{$login_url}</a></li>
                        <li><strong>Username:</strong> {$login_email}</li>
                        <li><strong>Password:</strong> {$random_password}</li>
                    </ul>
                </div>
                
                <div class='button-container'>
                    <a href='{$login_url}' class='btn' style='color: #ffffff !important;'>Login to ShalaHub</a>
                </div>
                
                <p style='color: #ef4444; font-size: 14px; text-align: center; font-weight: bold;'>For security, please change your password immediately after your first login.</p>
                
                <p style='margin-top: 30px;'>If you need any assistance, feel free to contact our support team.</p>

                <div class='footer'>
                    <p style='margin: 0;'>Best Regards,</p>
                    <strong>Mandaliya Technologies</strong>
                    <em>Building Tomorrow's Technology</em>
                </div>
            </div>
        </div>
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
