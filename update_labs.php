<?php
require 'Super admin/config/database.php';
$db = new Database();
$conn = $db->getConnection();

try {
    $conn->exec("ALTER TABLE subjects ADD COLUMN weekly_labs INT DEFAULT 0 AFTER weekly_lectures");
    $conn->exec("ALTER TABLE subjects ADD COLUMN lab_duration_periods INT DEFAULT 2 AFTER weekly_labs");
    echo "Successfully updated subjects table.";
} catch (PDOException $e) {
    echo "Error: " . $e->getMessage();
}
