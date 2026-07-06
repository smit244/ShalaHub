<?php
if (session_status() === PHP_SESSION_NONE) {
    require_once $_SERVER['DOCUMENT_ROOT'] . '/schoolos/includes/security.php';
}
require_once __DIR__ . '/../config/database.php';

if (!isset($_SESSION['admin_id'])) {
    header("Location: ../login.php");
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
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

$admin_id = $_SESSION['admin_id'];

if ($action === 'update_profile') {
    $name = trim($_POST['name'] ?? '');

    if (empty($name)) {
        $_SESSION['error'] = "Full Name is required.";
        header("Location: index.php");
        exit;
    }

    try {
        $stmt = $conn->prepare("UPDATE users SET name = :name WHERE id = :id AND role = 'super_admin'");
        $stmt->bindParam(':name', $name);
        $stmt->bindParam(':id', $admin_id);
        
        if ($stmt->execute()) {
            $_SESSION['success'] = "Profile updated successfully.";
            $_SESSION['admin_name'] = $name; // Update session name
        } else {
            $_SESSION['error'] = "Failed to update profile.";
        }
    } catch (PDOException $e) {
        $_SESSION['error'] = "An error occurred while updating profile.";
    }
    header("Location: index.php");
    exit;
} elseif ($action === 'change_password') {
    $current_password = $_POST['current_password'] ?? '';
    $new_password = $_POST['new_password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';

    if (empty($current_password) || empty($new_password) || empty($confirm_password)) {
        $_SESSION['error'] = "All password fields are required.";
        header("Location: change-password.php");
        exit;
    }

    if ($new_password !== $confirm_password) {
        $_SESSION['error'] = "New passwords do not match.";
        header("Location: change-password.php");
        exit;
    }

    if (strlen($new_password) < 6) {
        $_SESSION['error'] = "New password must be at least 6 characters long.";
        header("Location: change-password.php");
        exit;
    }

    try {
        $stmt = $conn->prepare("SELECT password FROM users WHERE id = :id AND role = 'super_admin'");
        $stmt->execute([':id' => $admin_id]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($user && password_verify($current_password, $user['password'])) {
            $new_hash = password_hash($new_password, PASSWORD_DEFAULT);
            $update_stmt = $conn->prepare("UPDATE users SET password = :password WHERE id = :id AND role = 'super_admin'");
            
            if ($update_stmt->execute([':password' => $new_hash, ':id' => $admin_id])) {
                $_SESSION['success'] = "Password changed successfully.";
                header("Location: index.php");
                exit;
            } else {
                $_SESSION['error'] = "Failed to update password.";
            }
        } else {
            $_SESSION['error'] = "Current password is incorrect.";
        }
    } catch (PDOException $e) {
        $_SESSION['error'] = "An error occurred while changing password.";
    }
    header("Location: change-password.php");
    exit;
}

header("Location: index.php");
exit;
