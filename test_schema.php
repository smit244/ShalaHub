<?php
require 'Super admin/config/database.php';
$db = new Database();
$conn = $db->getConnection();
$stmt = $conn->query("SHOW CREATE TABLE attendance_students");
print_r($stmt->fetch(PDO::FETCH_ASSOC));
