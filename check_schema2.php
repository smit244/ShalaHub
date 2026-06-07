<?php
require_once __DIR__ . '/Super admin/config/database.php';
$database = new Database();
$conn = $database->getConnection();

if ($conn) {
    try {
        echo "Chapters:\n";
        print_r($conn->query("DESCRIBE chapters")->fetchAll(PDO::FETCH_COLUMN));
        echo "\nTopics:\n";
        print_r($conn->query("DESCRIBE topics")->fetchAll(PDO::FETCH_COLUMN));
    } catch (PDOException $e) {
        echo "Error: " . $e->getMessage();
    }
}
