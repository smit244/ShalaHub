<?php
require 'Super admin/config/database.php';
$db = new Database();
$conn = $db->getConnection();

echo "ATTENDANCE STUDENTS:\n";
$stmt = $conn->query("DESCRIBE attendance_students");
print_r($stmt->fetchAll(PDO::FETCH_ASSOC));

echo "MARKS:\n";
$stmt = $conn->query("DESCRIBE marks");
print_r($stmt->fetchAll(PDO::FETCH_ASSOC));

echo "EXAMS:\n";
$stmt = $conn->query("DESCRIBE exams");
print_r($stmt->fetchAll(PDO::FETCH_ASSOC));
