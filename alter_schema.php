<?php
require 'D:\xaampp\htdocs\Shalahub\Super admin\config\database.php';
$db = new Database();
$conn = $db->getConnection();
// add missing columns
$conn->exec("ALTER TABLE teachers 
ADD COLUMN first_name VARCHAR(100) AFTER employee_id,
ADD COLUMN last_name VARCHAR(100) AFTER first_name,
ADD COLUMN gender VARCHAR(20) AFTER last_name,
ADD COLUMN dob DATE AFTER gender,
ADD COLUMN address TEXT AFTER email,
ADD COLUMN status VARCHAR(20) DEFAULT 'active' AFTER photo");

// if it succeeds, update qualifications column name or just add it
try {
    $conn->exec("ALTER TABLE teachers CHANGE qualification qualifications VARCHAR(255)");
} catch(Exception $e) {}

echo "Altered table";
