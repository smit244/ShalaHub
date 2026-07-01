<?php
require 'd:\xammp\htdocs\SchoolOS\Super admin\config\database.php';
$db = new Database();
$conn = $db->getConnection();
$stmt = $conn->query("
    SELECT 
        es.exam_id, e.exam_name,
        es.class_id, c.class_name,
        es.subject_id, s.subject_name
    FROM exam_subjects es
    LEFT JOIN exams e ON es.exam_id = e.id
    LEFT JOIN classes c ON es.class_id = c.id
    LEFT JOIN subjects s ON es.subject_id = s.id
");
while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
    echo "Exam: {$row['exam_name']} (ID: {$row['exam_id']}), Class: {$row['class_name']} (ID: {$row['class_id']}), Subject: {$row['subject_name']} (ID: {$row['subject_id']})\n";
}
?>
