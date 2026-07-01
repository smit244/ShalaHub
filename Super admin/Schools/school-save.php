<?php
require_once $_SERVER['DOCUMENT_ROOT'] . '/schoolos/includes/security.php';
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
    $institution_type = $_POST['institution_type'] ?? 'school';
    $trial_ends_at = !empty($_POST['trial_ends_at']) ? $_POST['trial_ends_at'] : null;
    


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
        $schoolQuery = "INSERT INTO schools (school_name, school_code, email, phone, address, status, institution_type, trial_ends_at) VALUES (:name, :code, :email, :phone, :address, :status, :institution_type, :trial_ends_at)";
        $schoolStmt = $conn->prepare($schoolQuery);
        $schoolStmt->bindParam(':name', $school_name);
        $schoolStmt->bindParam(':code', $school_code);
        $schoolStmt->bindParam(':email', $email);
        $schoolStmt->bindParam(':phone', $phone);
        $schoolStmt->bindParam(':address', $address);
        $schoolStmt->bindParam(':status', $status);
        $schoolStmt->bindParam(':institution_type', $institution_type);
        $schoolStmt->bindParam(':trial_ends_at', $trial_ends_at);
        $schoolStmt->execute();

        $school_id = $conn->lastInsertId();

        // 1.5 Create physical folders for the new school
        $base_upload_dir = $_SERVER['DOCUMENT_ROOT'] . '/schoolos/uploads/school_' . $school_id;
        $subfolders = ['gallery', 'banners', 'documents', 'study_materials', 'homework_submissions', 'assignments', 'submissions', 'teachers', 'students', 'profiles', 'logos', 'finance/bills', 'finance/receipts', 'signatures', 'templates', 'syllabus'];
        foreach ($subfolders as $sub) {
            $dir = $base_upload_dir . '/' . $sub;
            if (!is_dir($dir)) {
                mkdir($dir, 0777, true);
            }
        }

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

        // Send Email to School Admin
        require_once __DIR__ . '/../config/smtp.php';
        $login_url = "http://" . $_SERVER['HTTP_HOST'] . "/schoolos/school-admin/login.php";

        $subject = "Welcome to SchoolOS - Your School Account";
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
                    <p>Dear <strong>{$admin_name}</strong>,</p>
                    
                    <p>Welcome to <strong>SchoolOS</strong>!</p>
                    
                    <p>Your school has been successfully registered on our platform.</p>

                    <div class='section-title'>School Details</div>
                    <div class='details-box'>
                        <ul class='details-list'>
                            <li><strong>School Name:</strong> {$school_name}</li>
                            <li><strong>School Code:</strong> {$school_code}</li>
                        </ul>
                    </div>

                    <div class='section-title'>Login Credentials</div>
                    <div class='details-box'>
                        <ul class='details-list'>
                            <li><strong>Login URL:</strong> <a href='{$login_url}'>{$login_url}</a></li>
                            <li><strong>Username:</strong> {$email}</li>
                            <li><strong>Temporary Password:</strong> {$random_password}</li>
                        </ul>
                    </div>
                    
                    <div class='button-container'>
                        <a href='{$login_url}' class='btn' style='color: #ffffff !important;'>Login to SchoolOS</a>
                    </div>
                    
                    <p style='color: #ef4444; font-size: 14px; text-align: center; font-weight: bold;'>For security, please change your password after your first login.</p>
                    
                    <p style='margin-top: 30px;'>If you need any assistance, feel free to contact our support team.</p>
                    <p>Welcome to the SchoolOS family!</p>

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
        sendEmail($email, $subject, $emailBody);

        $_SESSION['success'] = "School '$school_name' created successfully! Login credentials have been emailed to <b>$email</b>.";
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
