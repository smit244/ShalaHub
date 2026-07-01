<?php
require_once $_SERVER['DOCUMENT_ROOT'] . '/schoolos/includes/security.php';
$_SESSION['teacher_id'] = 2; // Hardcode for testing based on data
$_SESSION['school_id'] = 1;
require_once __DIR__ . '/Super admin/config/database.php';
$database = new Database();
$conn = $database->getConnection();

$teacher_id = 2;
$school_id = 1;

$query2 = "SELECT ct.class_id, ct.section_id, c.class_name, sec.section_name 
           FROM class_teachers ct 
           JOIN classes c ON ct.class_id = c.id 
           LEFT JOIN sections sec ON ct.section_id = sec.id 
           WHERE ct.teacher_id = :tid AND ct.school_id = :sid LIMIT 1";
$stmt2 = $conn->prepare($query2);
$stmt2->execute([':tid' => $teacher_id, ':sid' => $school_id]);
$assignedClass = $stmt2->fetch(PDO::FETCH_ASSOC);

print_r($assignedClass);

if ($assignedClass) {
    $query3 = "SELECT t.*, sub.subject_name, tch.first_name, tch.last_name 
               FROM timetable t
               LEFT JOIN subjects sub ON t.subject_id = sub.id
               LEFT JOIN teachers tch ON t.teacher_id = tch.id
               WHERE t.class_id = :cid AND t.school_id = :sid";
    
    $params = [':cid' => $assignedClass['class_id'], ':sid' => $school_id];
    
    if (!empty($assignedClass['section_id'])) {
        $query3 .= " AND t.section_id = :secid";
        $params[':secid'] = $assignedClass['section_id'];
    }
    
    echo "\nQuery3: " . $query3 . "\n";
    print_r($params);
    
    $stmt3 = $conn->prepare($query3);
    $stmt3->execute($params);
    $classResults = $stmt3->fetchAll(PDO::FETCH_ASSOC);
    
    print_r($classResults);
}
