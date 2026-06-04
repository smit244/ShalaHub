<?php
session_start();
require_once '../../config/database.php';

$school_id = isset($_SESSION['school_id']) ? $_SESSION['school_id'] : 1;
$id = isset($_GET['id']) ? intval($_GET['id']) : 0;

if ($id) {
    // Delete the exam
    $query = "DELETE FROM exams WHERE id = ? AND school_id = ?";
    $stmt = $conn->prepare($query);
    $stmt->bind_param("ii", $id, $school_id);
    
    if ($stmt->execute()) {
        $_SESSION['message'] = "Exam deleted successfully!";
    } else {
        $_SESSION['message'] = "Failed to delete exam.";
    }
}

header('Location: exam-list.php');
exit;
?>
