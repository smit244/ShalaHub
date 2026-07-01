<?php
require_once $_SERVER['DOCUMENT_ROOT'] . '/schoolos/includes/security.php';
require_once __DIR__ . '/../../Super admin/config/database.php';

if (!isset($_SESSION['school_admin_id']) || !isset($_SESSION['school_id'])) {
    header('Location: ../login.php');
    exit;
}

$school_id = $_SESSION['school_id'];
$database = new Database();
$conn = $database->getConnection();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $subject_name = trim($_POST['subject_name'] ?? '');
    $subject_code = trim($_POST['subject_code'] ?? '');
    $subject_type = $_POST['subject_type'] ?? 'Theory';
    $id = isset($_POST['id']) ? intval($_POST['id']) : 0;

    if (empty($subject_name)) {
        $_SESSION['message'] = "Subject name is required.";
        header('Location: index.php');
        exit;
    }

    try {
        if ($id > 0) {
            $stmt = $conn->prepare("UPDATE subjects SET subject_name = :name, subject_code = :code, subject_type = :type WHERE id = :id AND school_id = :sid");
            $stmt->execute([
                ':name' => $subject_name,
                ':code' => $subject_code,
                ':type' => $subject_type,
                ':id' => $id,
                ':sid' => $school_id
            ]);
            $_SESSION['message'] = "Subject updated successfully.";
        } else {
            $stmt = $conn->prepare("INSERT INTO subjects (school_id, subject_name, subject_code, subject_type) VALUES (:sid, :name, :code, :type)");
            $stmt->execute([
                ':sid' => $school_id,
                ':name' => $subject_name,
                ':code' => $subject_code,
                ':type' => $subject_type
            ]);
            $_SESSION['message'] = "Subject created successfully.";
        }
    } catch (PDOException $e) {
        $_SESSION['message'] = "Database Error: " . $e->getMessage();
    }
}

header('Location: index.php');
exit;
?>
