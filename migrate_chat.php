<?php
require_once __DIR__ . '/Super admin/config/database.php';

$database = new Database();
$conn = $database->getConnection();

if ($conn) {
    try {
        $sql = "CREATE TABLE IF NOT EXISTS chat_messages (
            id INT AUTO_INCREMENT PRIMARY KEY,
            school_id INT,
            sender_role VARCHAR(50),
            sender_id INT,
            receiver_role VARCHAR(50),
            receiver_id INT,
            message TEXT,
            attachment VARCHAR(255),
            is_read BOOLEAN DEFAULT FALSE,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        )";
        $conn->exec($sql);
        echo "chat_messages table created successfully.";
    } catch (PDOException $e) {
        echo "Error creating table: " . $e->getMessage();
    }
} else {
    echo "Database connection failed.";
}
