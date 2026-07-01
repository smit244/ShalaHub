<?php
if (session_status() === PHP_SESSION_NONE) {
    require_once $_SERVER['DOCUMENT_ROOT'] . '/schoolos/includes/security.php';
}
require_once __DIR__ . '/../../Super admin/config/database.php';

if (!isset($_SESSION['student_id'])) {
    header("Location: ../login.php");
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $homework_id = isset($_POST['homework_id']) ? (int)$_POST['homework_id'] : 0;
    $student_notes = trim($_POST['student_notes'] ?? '');
    $student_id = $_SESSION['student_profile_id'] ?? $_SESSION['student_id'];

    if (!$homework_id) {
        $_SESSION['error'] = "Invalid homework reference.";
        header("Location: index.php");
        exit;
    }

    $database = new Database();
    $conn = $database->getConnection();

    // Check if already submitted
    $stmt = $conn->prepare("SELECT id FROM homework_submissions WHERE homework_id = :hid AND student_id = :sid");
    $stmt->execute([':hid' => $homework_id, ':sid' => $student_id]);
    if ($stmt->rowCount() > 0) {
        $_SESSION['error'] = "You have already submitted this homework.";
        header("Location: view.php?id=" . $homework_id);
        exit;
    }

    $filePath = '';

    // Handle File Upload
    if (isset($_FILES['homework_file']) && $_FILES['homework_file']['error'] === UPLOAD_ERR_OK) {
        $fileTmpPath = $_FILES['homework_file']['tmp_name'];
        $fileName = $_FILES['homework_file']['name'];
        $fileSize = $_FILES['homework_file']['size'];
        $fileNameCmps = explode(".", $fileName);
        $fileExtension = strtolower(end($fileNameCmps));

        // Allowed extensions
        $allowedExtensions = ['pdf', 'doc', 'docx', 'jpg', 'jpeg', 'png'];

        if (in_array($fileExtension, $allowedExtensions)) {
            // Max 5MB
            if ($fileSize <= 5 * 1024 * 1024) {
                // Ensure directory exists
                $uploadDir = __DIR__ . '/../../uploads/school_' . $school_id . '/homework_submissions/';
                if (!is_dir($uploadDir)) {
                    mkdir($uploadDir, 0777, true);
                }

                $newFileName = md5(time() . $fileName) . '.' . $fileExtension;
                $destPath = $uploadDir . $newFileName;

                if (move_uploaded_file($fileTmpPath, $destPath)) {
                    $filePath = '/schoolos/uploads/school_' . $school_id . '/homework_submissions/' . $newFileName;
                } else {
                    $_SESSION['error'] = "There was an error moving the uploaded file.";
                    header("Location: view.php?id=" . $homework_id);
                    exit;
                }
            } else {
                $_SESSION['error'] = "File size exceeds 5MB limit.";
                header("Location: view.php?id=" . $homework_id);
                exit;
            }
        } else {
            $_SESSION['error'] = "Invalid file type. Allowed: PDF, DOCX, JPG, PNG.";
            header("Location: view.php?id=" . $homework_id);
            exit;
        }
    } else {
        $_SESSION['error'] = "Please attach a file.";
        header("Location: view.php?id=" . $homework_id);
        exit;
    }

    try {
        $stmt = $conn->prepare("INSERT INTO homework_submissions (homework_id, student_id, file_path, student_notes, status) VALUES (:hid, :sid, :fpath, :notes, 'submitted')");
        $stmt->execute([
            ':hid' => $homework_id,
            ':sid' => $student_id,
            ':fpath' => $filePath,
            ':notes' => $student_notes
        ]);

        $_SESSION['success'] = "Homework submitted successfully!";
        header("Location: view.php?id=" . $homework_id);
        exit;

    } catch (PDOException $e) {
        $_SESSION['error'] = "Database error during submission.";
        header("Location: view.php?id=" . $homework_id);
        exit;
    }
} else {
    header("Location: index.php");
    exit;
}
