<?php
require_once __DIR__ . '/Super admin/config/database.php';
$database = new Database();
$conn = $database->getConnection();
$stmt = $conn->query("SELECT * FROM timetable");
print_r($stmt->fetchAll(PDO::FETCH_ASSOC));
