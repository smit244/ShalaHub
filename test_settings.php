<?php
require 'Super admin/config/database.php';
$db = new Database();
$conn = $db->getConnection();
$stmt = $conn->query('SELECT * FROM timetable_settings');
print_r($stmt->fetchAll(PDO::FETCH_ASSOC));
