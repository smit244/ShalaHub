<?php
require_once __DIR__ . '/Super admin/config/database.php';
$database = new Database();
$conn = $database->getConnection();

if ($conn) {
    try {
        $sql = "CREATE TABLE IF NOT EXISTS syllabus (
            id INT AUTO_INCREMENT PRIMARY KEY,
            school_id INT NOT NULL,
            teacher_id INT NOT NULL,
            class_id INT NOT NULL,
            subject_id INT NOT NULL,
            title VARCHAR(255) NOT NULL,
            description TEXT,
            file_path VARCHAR(255),
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        )";
        $conn->exec($sql);
        echo "Syllabus table created successfully!";
    } catch (PDOException $e) {
        echo "Error: " . $e->getMessage();
    }
}
