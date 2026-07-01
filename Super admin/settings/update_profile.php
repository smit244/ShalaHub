<?php
require_once $_SERVER['DOCUMENT_ROOT'] . '/schoolos/includes/security.php';
require_once __DIR__ . '/../config/database.php';

if (!isset($_SESSION['admin_id'])) {
    header("Location: ../login.php");
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $admin_id = $_SESSION['admin_id'];
    $name = $_POST['name'] ?? '';
    $email = $_POST['email'] ?? '';
    $new_password = $_POST['new_password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';

    if (empty($name) || empty($email)) {
        $_SESSION['error'] = "Name and Email are required.";
        header("Location: index.php");
        exit;
    }

    $database = new Database();
    $conn = $database->getConnection();

    try {
        if (!empty($new_password)) {
            if ($new_password !== $confirm_password) {
                $_SESSION['error'] = "New passwords do not match.";
                header("Location: index.php");
                exit;
            }
            
            // Update with password
            $hashed_password = password_hash($new_password, PASSWORD_BCRYPT);
            $query = "UPDATE users SET name = :name, email = :email, password = :pass WHERE id = :id AND role = 'super_admin'";
            $stmt = $conn->prepare($query);
            $stmt->bindParam(':name', $name);
            $stmt->bindParam(':email', $email);
            $stmt->bindParam(':pass', $hashed_password);
            $stmt->bindParam(':id', $admin_id);
        } else {
            // Update without password
            $query = "UPDATE users SET name = :name, email = :email WHERE id = :id AND role = 'super_admin'";
            $stmt = $conn->prepare($query);
            $stmt->bindParam(':name', $name);
            $stmt->bindParam(':email', $email);
            $stmt->bindParam(':id', $admin_id);
        }
        
        $stmt->execute();
        
        // Update session name
        $_SESSION['admin_name'] = $name;
        
        $_SESSION['success'] = "Profile updated successfully!";
    } catch (PDOException $e) {
        if ($e->getCode() == 23000) {
            $_SESSION['error'] = "This email is already in use by another admin.";
        } else {
            $_SESSION['error'] = "Error updating profile: " . $e->getMessage();
        }
    }
}

header("Location: index.php");
exit;
?>
