<?php
require_once __DIR__ . '/Super admin/config/database.php';
$database = new Database();
$conn = $database->getConnection();
$conn->query("UPDATE timetable SET school_id = 1 WHERE school_id IS NULL");
echo "Updated timetable records.";
