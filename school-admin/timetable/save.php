<?php
require_once $_SERVER['DOCUMENT_ROOT'] . '/shalahub/includes/security.php';
require_once __DIR__ . '/../../Super admin/config/database.php';

if (!isset($_SESSION['school_admin_id']) || !isset($_SESSION['school_id'])) {
    header("Location: ../../index.php");
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $class_id = $_POST['class_id'] ?? '';
    $section_id = $_POST['section_id'] ?? '';
    $subject_id = $_POST['subject_id'] ?? '';
    $teacher_id = $_POST['teacher_id'] ?? '';
    $day_name = $_POST['day_name'] ?? '';
    $start_time = $_POST['start_time'] ?? '';
    $end_time = $_POST['end_time'] ?? '';
    
    if (empty($class_id) || empty($section_id) || empty($subject_id) || empty($teacher_id) || empty($day_name) || empty($start_time) || empty($end_time)) {
        $_SESSION['error'] = "All fields are required.";
        header("Location: create.php");
        exit();
    }
    
    $database = new Database();
    $conn = $database->getConnection();
    
    if ($conn) {
        try {
            // Check for class/section clash
            $clashQuery1 = "SELECT id FROM timetable WHERE school_id = :school_id AND class_id = :class_id AND section_id = :section_id AND day_name = :day_name AND start_time < :end_time AND end_time > :start_time LIMIT 1";
            $stmt1 = $conn->prepare($clashQuery1);
            $stmt1->execute([
                ':school_id' => $_SESSION['school_id'],
                ':class_id' => $class_id,
                ':section_id' => $section_id,
                ':day_name' => $day_name,
                ':start_time' => $start_time,
                ':end_time' => $end_time
            ]);
            if ($stmt1->fetch()) {
                $_SESSION['error'] = "This class and section already has a clashing period scheduled at this time.";
                header("Location: create.php");
                exit();
            }

            // Check for teacher clash
            $clashQuery2 = "SELECT id FROM timetable WHERE school_id = :school_id AND teacher_id = :teacher_id AND day_name = :day_name AND start_time < :end_time AND end_time > :start_time LIMIT 1";
            $stmt2 = $conn->prepare($clashQuery2);
            $stmt2->execute([
                ':school_id' => $_SESSION['school_id'],
                ':teacher_id' => $teacher_id,
                ':day_name' => $day_name,
                ':start_time' => $start_time,
                ':end_time' => $end_time
            ]);
            if ($stmt2->fetch()) {
                $_SESSION['error'] = "The selected teacher is already scheduled for another class at this time.";
                header("Location: create.php");
                exit();
            }

            $query = "INSERT INTO timetable (school_id, class_id, section_id, subject_id, teacher_id, day_name, start_time, end_time) 
                      VALUES (:school_id, :class_id, :section_id, :subject_id, :teacher_id, :day_name, :start_time, :end_time)";
            $stmt = $conn->prepare($query);
            $stmt->bindParam(':school_id', $_SESSION['school_id']);
            $stmt->bindParam(':class_id', $class_id);
            $stmt->bindParam(':section_id', $section_id);
            $stmt->bindParam(':subject_id', $subject_id);
            $stmt->bindParam(':teacher_id', $teacher_id);
            $stmt->bindParam(':day_name', $day_name);
            $stmt->bindParam(':start_time', $start_time);
            $stmt->bindParam(':end_time', $end_time);
            
            if ($stmt->execute()) {
                $_SESSION['success'] = "Schedule period added successfully!";
                header("Location: index.php?class_id={$class_id}&section_id={$section_id}");
                exit();
            } else {
                $_SESSION['error'] = "Failed to save period.";
            }
        } catch (PDOException $e) {
            $_SESSION['error'] = "Database error: " . $e->getMessage();
        }
    } else {
        $_SESSION['error'] = "Database connection failed.";
    }
    
    header("Location: create.php");
    exit();
} else {
    header("Location: index.php");
    exit();
}
?>
