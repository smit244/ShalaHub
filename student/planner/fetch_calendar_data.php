<?php
require_once $_SERVER['DOCUMENT_ROOT'] . '/shalahub/includes/security.php';
require_once __DIR__ . '/../../Super admin/config/database.php';

header('Content-Type: application/json');

if (!isset($_SESSION['student_id'])) {
    echo json_encode([]);
    exit;
}

$database = new Database();
$conn = $database->getConnection();
$student_id = $_SESSION['student_id'];
$school_id = $_SESSION['school_id'] ?? 0;
$class_id = $_SESSION['class_id'] ?? 0;

$events = [];

try {
    // 1. Fetch Academic Calendar (Events & Holidays)
    $stmt = $conn->prepare("SELECT title, start_date as start, end_date as end, type FROM academic_calendar WHERE school_id = :school_id");
    $stmt->bindParam(':school_id', $school_id);
    $stmt->execute();
    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        $color = $row['type'] == 'Holiday' ? '#ef4444' : '#3b82f6'; // Red for holiday, Blue for event
        $end = date('Y-m-d', strtotime($row['end'] . ' +1 day'));
        $events[] = [
            'title' => $row['title'],
            'start' => $row['start'],
            'end' => $end,
            'color' => $color,
            'allDay' => true
        ];
    }

    // 2. Fetch Assignments
    $stmt2 = $conn->prepare("SELECT title, due_date as start FROM assignments WHERE class_id = :class_id");
    $stmt2->bindParam(':class_id', $class_id);
    $stmt2->execute();
    while ($row = $stmt2->fetch(PDO::FETCH_ASSOC)) {
        $events[] = [
            'title' => 'Due: ' . $row['title'],
            'start' => $row['start'],
            'color' => '#f59e0b', // Amber for assignments
            'allDay' => true
        ];
    }

    // 3. Fetch Exams
    $stmt3 = $conn->prepare("SELECT exam_name as title, start_date as start, end_date as end FROM exams WHERE school_id = :school_id");
    $stmt3->bindParam(':school_id', $school_id);
    $stmt3->execute();
    while ($row = $stmt3->fetch(PDO::FETCH_ASSOC)) {
        $end = date('Y-m-d', strtotime($row['end'] . ' +1 day'));
        $events[] = [
            'title' => 'Exam: ' . $row['title'],
            'start' => $row['start'],
            'end' => $end,
            'color' => '#8b5cf6', // Purple for exams
            'allDay' => true
        ];
    }

    // 4. Fetch Study Planner
    $stmt4 = $conn->prepare("SELECT title, planned_date as start, start_time, status FROM study_planner WHERE student_id = :student_id");
    $stmt4->bindParam(':student_id', $student_id);
    $stmt4->execute();
    while ($row = $stmt4->fetch(PDO::FETCH_ASSOC)) {
        $startStr = $row['start'];
        $allDay = true;
        if (!empty($row['start_time'])) {
             $startStr .= 'T' . $row['start_time'];
             $allDay = false;
        }
        $color = $row['status'] == 'completed' ? '#10b981' : '#6366f1'; // Green for completed, Indigo for pending
        $events[] = [
            'title' => 'Study: ' . $row['title'],
            'start' => $startStr,
            'color' => $color,
            'allDay' => $allDay
        ];
    }

} catch (PDOException $e) {
    // Ignore and return what we have
}

echo json_encode($events);
