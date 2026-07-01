<?php
require 'c:\xampp\htdocs\SchoolOS\Super admin\config\database.php';
$db = new Database();
$conn = $db->getConnection();

try {
    $conn->exec("ALTER TABLE subjects ADD COLUMN class_id INT AFTER school_id");
    echo "Added class_id to subjects table.\n";
} catch(Exception $e) {
    echo "Error or already exists: " . $e->getMessage() . "\n";
}
