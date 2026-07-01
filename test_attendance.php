<?php
require 'Super admin/config/database.php';
$db = new Database();
$conn = $db->getConnection();
$stmt = $conn->query('SELECT student_id, status FROM attendance_students WHERE attendance_date = \'' . date('Y-m-d') . '\'');
print_r($stmt->fetchAll(PDO::FETCH_ASSOC));
