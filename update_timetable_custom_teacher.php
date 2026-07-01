<?php
require 'Super admin/config/database.php';
$db = new Database();
$conn = $db->getConnection();

try {
    $conn->exec("ALTER TABLE timetable ADD COLUMN custom_teacher_name VARCHAR(100) NULL AFTER teacher_id");
    echo "Added custom_teacher_name column.";
} catch (PDOException $e) {
    echo "Error: " . $e->getMessage();
}
