<?php
if (session_status() === PHP_SESSION_NONE) {
    require_once $_SERVER['DOCUMENT_ROOT'] . '/schoolos/includes/security.php';
}
require_once __DIR__ . '/../../Super admin/config/database.php';

// Enforce student authorization
if (!isset($_SESSION['student_profile_id']) || !isset($_SESSION['student_id'])) {
    header("Location: /schoolos/student/login.php");
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: profile.php");
    exit;
}

// Validate CSRF
if (!isset($_POST['csrf_token']) || !verify_csrf_token($_POST['csrf_token'])) {
    $_SESSION['error'] = "Invalid session token. Please try again.";
    header("Location: profile.php");
    exit;
}

$action = $_POST['action'] ?? '';
$database = new Database();
$conn = $database->getConnection();

if (!$conn) {
    $_SESSION['error'] = "Database connection error. Try again later.";
    header("Location: profile.php");
    exit;
}

$student_profile_id = $_SESSION['student_profile_id'];
$user_id = $_SESSION['student_id'];
$school_id = $_SESSION['school_id'] ?? 0;

if ($action === 'update_profile') {
    $mobile = trim($_POST['mobile'] ?? '');
    $address = trim($_POST['address'] ?? '');
    $parent_name = trim($_POST['parent_name'] ?? '');
    $parent_mobile = trim($_POST['parent_mobile'] ?? '');

    try {
        // Fetch current photo & email
        $fetchStmt = $conn->prepare("
            SELECT s.email, s.photo, u.photo as user_photo 
            FROM students s 
            JOIN users u ON s.email = u.email 
            WHERE s.id = :sid AND s.school_id = :school_id 
            LIMIT 1
        ");
        $fetchStmt->execute([':sid' => $student_profile_id, ':school_id' => $school_id]);
        $current = $fetchStmt->fetch(PDO::FETCH_ASSOC);

        if (!$current) {
            throw new Exception("Student profile not found.");
        }

        $email = $current['email'];
        $old_photo = !empty($current['photo']) ? $current['photo'] : $current['user_photo'];
        $photo_name = $old_photo;

        // Handle profile photo upload
        if (isset($_FILES['photo']) && $_FILES['photo']['error'] === UPLOAD_ERR_OK) {
            $upload_dir = $_SERVER['DOCUMENT_ROOT'] . '/schoolos/uploads/school_' . $school_id . '/profiles/';
            if (!is_dir($upload_dir)) {
                mkdir($upload_dir, 0777, true);
            }

            $file_info = pathinfo($_FILES['photo']['name']);
            $file_ext = strtolower($file_info['extension'] ?? '');
            $allowed_exts = ['jpg', 'jpeg', 'png', 'gif', 'webp'];

            if (!in_array($file_ext, $allowed_exts)) {
                throw new Exception("Invalid file extension. Only JPG, PNG, GIF, and WebP are allowed.");
            }

            $finfo = finfo_open(FILEINFO_MIME_TYPE);
            $mime_type = finfo_file($finfo, $_FILES['photo']['tmp_name']);
            finfo_close($finfo);
            $allowed_mimes = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
            if (!in_array($mime_type, $allowed_mimes)) {
                throw new Exception("Invalid file content. The uploaded file is not a valid image.");
            }

            if ($_FILES['photo']['size'] > 2 * 1024 * 1024) {
                throw new Exception("File size too large. Maximum size allowed is 2MB.");
            }

            $photo_name = 'student_' . uniqid() . '.' . $file_ext;

            if (move_uploaded_file($_FILES['photo']['tmp_name'], $upload_dir . $photo_name)) {
                if (!empty($old_photo) && file_exists($upload_dir . $old_photo)) {
                    @unlink($upload_dir . $old_photo);
                }
            } else {
                throw new Exception("Failed to save uploaded image.");
            }
        }

        // Database transaction to keep both synchronized
        $conn->beginTransaction();

        // 1. Update students table
        $updateStudent = $conn->prepare("
            UPDATE students 
            SET mobile = :mobile, address = :address, parent_name = :pname, 
                parent_mobile = :pmobile, photo = :photo 
            WHERE id = :sid AND school_id = :school_id
        ");
        $updateStudent->execute([
            ':mobile' => $mobile,
            ':address' => $address,
            ':pname' => $parent_name,
            ':pmobile' => $parent_mobile,
            ':photo' => $photo_name,
            ':sid' => $student_profile_id,
            ':school_id' => $school_id
        ]);

        // 2. Update users table
        $updateUser = $conn->prepare("
            UPDATE users 
            SET mobile = :mobile, address = :address, photo = :photo 
            WHERE id = :uid AND email = :email AND school_id = :school_id
        ");
        $updateUser->execute([
            ':mobile' => $mobile,
            ':address' => $address,
            ':photo' => $photo_name,
            ':uid' => $user_id,
            ':email' => $email,
            ':school_id' => $school_id
        ]);

        $conn->commit();

        // Update active session photo reference
        $_SESSION['student_photo'] = $photo_name;

        $_SESSION['success'] = "Profile updated successfully!";
        header("Location: profile.php");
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
        $pwdStmt = $conn->prepare("SELECT password FROM users WHERE id = :id AND role = 'student' LIMIT 1");
        $pwdStmt->bindParam(':id', $user_id);
        $pwdStmt->execute();
        $user = $pwdStmt->fetch(PDO::FETCH_ASSOC);

        if (!$user || !password_verify($current_password, $user['password'])) {
            $_SESSION['error'] = "Incorrect current password.";
            header("Location: change-password.php");
            exit;
        }

        // Hash and update the password
        $new_hash = password_hash($new_password, PASSWORD_DEFAULT);
        $updatePass = $conn->prepare("UPDATE users SET password = :pass WHERE id = :id AND role = 'student'");
        $updatePass->execute([
            ':pass' => $new_hash,
            ':id' => $user_id
        ]);

        $_SESSION['success'] = "Password changed successfully!";
        header("Location: profile.php");
        exit;

    } catch (PDOException $e) {
        $_SESSION['error'] = "System error updating password: " . $e->getMessage();
        header("Location: change-password.php");
        exit;
    }
}

header("Location: profile.php");
exit;
?>
