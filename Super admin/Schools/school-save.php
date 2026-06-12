<?php
require_once $_SERVER['DOCUMENT_ROOT'] . '/shalahub/includes/security.php';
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
    
    // SaaS Fields
    $domain_type = $_POST['domain_type'] ?? 'custom';
    $custom_domain = null;
    $subdomain = null;
    if ($domain_type === 'subdomain') {
        $subdomain = !empty($_POST['subdomain_prefix']) ? trim($_POST['subdomain_prefix']) : null;
    } else {
        $custom_domain = !empty($_POST['custom_domain']) ? trim($_POST['custom_domain']) : null;
    }

    $theme_color = !empty($_POST['theme_color']) ? $_POST['theme_color'] : null;
    $trial_ends_at = !empty($_POST['trial_ends_at']) ? $_POST['trial_ends_at'] : null;
    $features = isset($_POST['features']) ? json_encode($_POST['features']) : json_encode([]);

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
        $schoolQuery = "INSERT INTO schools (school_name, school_code, email, phone, address, status, custom_domain, subdomain, theme_color, trial_ends_at, features) VALUES (:name, :code, :email, :phone, :address, :status, :cdomain, :subdomain, :tcolor, :trialends, :features)";
        $schoolStmt = $conn->prepare($schoolQuery);
        $schoolStmt->bindParam(':name', $school_name);
        $schoolStmt->bindParam(':code', $school_code);
        $schoolStmt->bindParam(':email', $email);
        $schoolStmt->bindParam(':phone', $phone);
        $schoolStmt->bindParam(':address', $address);
        $schoolStmt->bindParam(':status', $status);
        $schoolStmt->bindParam(':cdomain', $custom_domain);
        $schoolStmt->bindParam(':subdomain', $subdomain);
        $schoolStmt->bindParam(':tcolor', $theme_color);
        $schoolStmt->bindParam(':trialends', $trial_ends_at);
        $schoolStmt->bindParam(':features', $features);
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

        // Send Email to School Admin
        require_once __DIR__ . '/../config/smtp.php';
        $subject = "Welcome to ShalaHub - Your School Account";
        $emailBody = "
            <html>
            <body style='font-family: Arial, sans-serif; line-height: 1.6;'>
                <h2>Welcome to ShalaHub, {$school_name}!</h2>
                <p>Your school has been successfully registered on our portal.</p>
                <p>You can login to your school admin panel using the credentials below:</p>
                <div style='background: #f4f4f4; padding: 15px; border-radius: 5px; margin: 15px 0;'>
                    <p style='margin:0;'><b>Login ID / Email:</b> {$email}</p>
                    <p style='margin:0; margin-top:5px;'><b>Password:</b> {$random_password}</p>
                </div>
                <p>Please login and change your password immediately.</p>
                <p>Regards,<br>ShalaHub Super Admin</p>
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
