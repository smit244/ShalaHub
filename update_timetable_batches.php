<?php
require 'Super admin/config/database.php';
$db = new Database();
$conn = $db->getConnection();

try {
    // Add is_locked and batch_name to timetable table
    $conn->exec("ALTER TABLE timetable ADD COLUMN is_locked TINYINT(1) DEFAULT 0 AFTER is_practical");
    $conn->exec("ALTER TABLE timetable ADD COLUMN batch_name VARCHAR(50) NULL AFTER section_id");
    
    echo "Successfully updated timetable table.";
} catch (PDOException $e) {
    echo "Error: " . $e->getMessage();
}
