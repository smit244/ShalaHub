<?php
require_once $_SERVER['DOCUMENT_ROOT'] . '/schoolos/includes/security.php';
require_once __DIR__ . '/../../Super admin/config/database.php';

if (!isset($_SESSION['teacher_id'])) {
    header('Location: ../login.php');
    exit;
}

$school_id = $_SESSION['school_id'];
$teacher_id = $_SESSION['teacher_id'];
$id = isset($_GET['id']) ? intval($_GET['id']) : 0;

$database = new Database();
$conn = $database->getConnection();

if ($conn && $id > 0) {
    try {
        $stmt_check = $conn->prepare("SELECT file_path FROM study_materials WHERE id = :id AND school_id = :sid AND teacher_id = :tid");
        $stmt_check->execute([':id' => $id, ':sid' => $school_id, ':tid' => $teacher_id]);
        $row = $stmt_check->fetch(PDO::FETCH_ASSOC);

        if ($row) {
            $stmt = $conn->prepare("DELETE FROM study_materials WHERE id = :id AND school_id = :sid");
            $stmt->execute([':id' => $id, ':sid' => $school_id]);
            
            $file_path = __DIR__ . '/../../uploads/school_' . $school_id . '/study_materials/' . $row['file_path'];
            if (file_exists($file_path)) {
                unlink($file_path);
            }
            $_SESSION['message'] = "Material deleted successfully.";
        }
    } catch (PDOException $e) {
        $_SESSION['error'] = "Error deleting material.";
    }
}

header('Location: index.php');
exit;
?>
