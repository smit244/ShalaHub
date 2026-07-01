<?php
require 'Super admin/config/database.php';
$db = new Database();
$conn = $db->getConnection();
$conn->query("UPDATE timetable_settings SET end_time = '17:30:00', recess_start_time = '13:00:00', recess_end_time = '13:30:00' WHERE school_id = 1");
echo "Times updated to 24-hour PM format!";
