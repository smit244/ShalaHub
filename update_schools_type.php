<?php
require 'Super admin/config/database.php';
$db = new Database();
$conn = $db->getConnection();

try {
    $conn->exec("ALTER TABLE schools ADD COLUMN institution_type ENUM('school', 'college') DEFAULT 'school' AFTER school_name");
    echo "Added institution_type successfully.";
} catch (PDOException $e) {
    echo "Error: " . $e->getMessage();
}
