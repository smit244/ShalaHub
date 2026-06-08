<?php
require 'Super admin/config/database.php';

try {
    $db = new Database();
    $conn = $db->getConnection();
    
    $query = "
    CREATE TABLE IF NOT EXISTS `student_complaints` (
        `id` int(11) NOT NULL AUTO_INCREMENT,
        `school_id` int(11) NOT NULL,
        `teacher_id` int(11) NOT NULL,
        `student_id` int(11) NOT NULL,
        `subject` varchar(255) NOT NULL,
        `description` text NOT NULL,
        `status` enum('Open','Resolved') NOT NULL DEFAULT 'Open',
        `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
        PRIMARY KEY (`id`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
    ";
    
    $conn->exec($query);
    echo "student_complaints table created successfully.\n";
} catch(PDOException $e) {
    echo "Error: " . $e->getMessage() . "\n";
}
