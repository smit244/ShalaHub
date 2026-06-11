<?php
require 'c:\xampp\htdocs\ShalaHub\Super admin\config\database.php';
$db = new Database();
$conn = $db->getConnection();

try {
    $conn->exec("ALTER TABLE timetable ADD COLUMN school_id INT AFTER id");
    echo "Added school_id to timetable table.\n";
} catch(Exception $e) {
    echo "Error or already exists: " . $e->getMessage() . "\n";
}
