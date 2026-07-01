<?php
if (session_status() === PHP_SESSION_NONE) {
    require_once $_SERVER['DOCUMENT_ROOT'] . '/schoolos/includes/security.php';
}
require_once __DIR__ . '/../../Super admin/config/database.php';

// Enforce teacher authorization
if (!isset($_SESSION['teacher_id']) || !isset($_SESSION['user_id'])) {
    header("Location: /schoolos/teacher/login.php");
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: index.php");
    exit;
}

// Validate CSRF
if (!isset($_POST['csrf_token']) || !verify_csrf_token($_POST['csrf_token'])) {
    $_SESSION['error'] = "Invalid session token. Please try again.";
    header("Location: index.php");
    exit;
}

$action = $_POST['action'] ?? '';
$database = new Database();
$conn = $database->getConnection();

if (!$conn) {
    $_SESSION['error'] = "Database connection error. Try again later.";
    header("Location: index.php");
    exit;
}

$teacher_id = $_SESSION['teacher_id'];
$user_id = $_SESSION['user_id'];
$school_id = $_SESSION['school_id'] ?? 0;

if ($action === 'update_profile') {
    $first_name = trim($_POST['first_name'] ?? '');
    $last_name = trim($_POST['last_name'] ?? '');
    $mobile = trim($_POST['mobile'] ?? '');
    $address = trim($_POST['address'] ?? '');
    $qualifications = trim($_POST['qualifications'] ?? '');
    $gender = trim($_POST['gender'] ?? '');
    $dob = trim($_POST['dob'] ?? '');

    // Validate inputs
    if (empty($first_name) || empty($last_name)) {
        $_SESSION['error'] = "First Name and Last Name are required.";
        header("Location: edit-profile.php");
        exit;
    }

    try {
        // Fetch current teacher email and photo
        $fetchStmt = $conn->prepare("
            SELECT t.email, u.photo 
            FROM teachers t 
            JOIN users u ON t.email = u.email 
            WHERE t.id = :tid AND t.school_id = :sid 
            LIMIT 1
        ");
        $fetchStmt->execute([':tid' => $teacher_id, ':sid' => $school_id]);
        $current = $fetchStmt->fetch(PDO::FETCH_ASSOC);

        if (!$current) {
            throw new Exception("Profile record not found.");
        }

        $email = $current['email'];
        $old_photo = $current['photo'];
        $photo_name = $old_photo; // default to existing photo

        // Handle profile photo upload
        if (isset($_FILES['photo']) && $_FILES['photo']['error'] === UPLOAD_ERR_OK) {
            $upload_dir = $_SERVER['DOCUMENT_ROOT'] . '/schoolos/uploads/school_' . $school_id . '/profiles/';
            if (!is_dir($upload_dir)) {
                mkdir($upload_dir, 0777, true);
            }

            $file_info = pathinfo($_FILES['photo']['name']);
            $file_ext = strtolower($file_info['extension'] ?? '');
            $allowed_exts = ['jpg', 'jpeg', 'png', 'gif', 'webp'];

            // Verify file extension
            if (!in_array($file_ext, $allowed_exts)) {
                throw new Exception("Invalid file extension. Only JPG, PNG, GIF, and WebP are allowed.");
            }

            // Verify MIME type
            $finfo = finfo_open(FILEINFO_MIME_TYPE);
            $mime_type = finfo_file($finfo, $_FILES['photo']['tmp_name']);
            finfo_close($finfo);
            $allowed_mimes = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
            if (!in_array($mime_type, $allowed_mimes)) {
                throw new Exception("Invalid file content. The uploaded file is not a valid image.");
            }

            // Limit file size (2MB)
            if ($_FILES['photo']['size'] > 2 * 1024 * 1024) {
                throw new Exception("File size too large. Maximum size allowed is 2MB.");
            }

            // Unique name to avoid clashes
            $photo_name = 'teacher_' . uniqid() . '.' . $file_ext;

            if (move_uploaded_file($_FILES['photo']['tmp_name'], $upload_dir . $photo_name)) {
                // Delete the old photo if it exists and is different
                if (!empty($old_photo) && file_exists($upload_dir . $old_photo)) {
                    @unlink($upload_dir . $old_photo);
                }
            } else {
                throw new Exception("Failed to save uploaded image.");
            }
        }

        // Synchronize changes to both tables inside a transaction
        $conn->beginTransaction();

        // 1. Update teachers table
        $updateTeacher = $conn->prepare("
            UPDATE teachers 
            SET first_name = :fname, last_name = :lname, mobile = :mobile, 
                address = :address, qualifications = :qual, gender = :gender, dob = :dob 
            WHERE id = :tid AND school_id = :sid
        ");
        $updateTeacher->execute([
            ':fname' => $first_name,
            ':lname' => $last_name,
            ':mobile' => $mobile,
            ':address' => $address,
            ':qual' => $qualifications,
            ':gender' => $gender,
            ':dob' => empty($dob) ? null : $dob,
            ':tid' => $teacher_id,
            ':sid' => $school_id
        ]);

        // 2. Update users table (map using email and user ID)
        $full_name = $first_name . ' ' . $last_name;
        $updateUser = $conn->prepare("
            UPDATE users 
            SET name = :name, mobile = :mobile, address = :address, photo = :photo 
            WHERE id = :uid AND email = :email AND school_id = :sid
        ");
        $updateUser->execute([
            ':name' => $full_name,
            ':mobile' => $mobile,
            ':address' => $address,
            ':photo' => $photo_name,
            ':uid' => $user_id,
            ':email' => $email,
            ':sid' => $school_id
        ]);

        $conn->commit();

        // Update active session details
        $_SESSION['teacher_name'] = $full_name;

        $_SESSION['success'] = "Profile updated successfully!";
        header("Location: index.php");
        exit;

    } catch (Exception $e) {
        if ($conn->inTransaction()) {
            $conn->rollBack();
        }
        $_SESSION['error'] = "Error updating profile: " . $e->getMessage();
        header("Location: edit-profile.php");
        exit;
    }

} elseif ($action === 'change_password') {
    $current_password = $_POST['current_password'] ?? '';
    $new_password = $_POST['new_password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';

    if (empty($current_password) || empty($new_password) || empty($confirm_password)) {
        $_SESSION['error'] = "All password fields are required.";
        header("Location: change-password.php");
        exit;
    }

    if (strlen($new_password) < 8) {
        $_SESSION['error'] = "New password must be at least 8 characters.";
        header("Location: change-password.php");
        exit;
    }

    if ($new_password !== $confirm_password) {
        $_SESSION['error'] = "Confirm password does not match new password.";
        header("Location: change-password.php");
        exit;
    }

    try {
        // Retrieve current password hash
        $pwdStmt = $conn->prepare("SELECT password FROM users WHERE id = :uid AND role = 'teacher' LIMIT 1");
        $pwdStmt->bindParam(':uid', $user_id);
        $pwdStmt->execute();
        $user = $pwdStmt->fetch(PDO::FETCH_ASSOC);

        if (!$user || !password_verify($current_password, $user['password'])) {
            $_SESSION['error'] = "Incorrect current password.";
            header("Location: change-password.php");
            exit;
        }

        // Hash and update the password
        $new_hash = password_hash($new_password, PASSWORD_DEFAULT);
        $updatePass = $conn->prepare("UPDATE users SET password = :pass WHERE id = :uid");
        $updatePass->execute([
            ':pass' => $new_hash,
            ':uid' => $user_id
        ]);

        $_SESSION['success'] = "Password changed successfully!";
        header("Location: index.php");
        exit;

    } catch (PDOException $e) {
        $_SESSION['error'] = "System error updating password: " . $e->getMessage();
        header("Location: change-password.php");
        exit;
    }
}

// Fallback redirect
header("Location: index.php");
exit;
?>
