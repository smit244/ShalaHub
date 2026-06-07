<?php
require_once __DIR__ . '/Super admin/config/database.php';
$database = new Database();
$conn = $database->getConnection();

if ($conn) {
    try {
        echo "Timetable:\n";
        print_r($conn->query("DESCRIBE timetable")->fetchAll(PDO::FETCH_COLUMN));
        
        echo "\nClass Teachers:\n";
        print_r($conn->query("DESCRIBE class_teachers")->fetchAll(PDO::FETCH_COLUMN));
    } catch (PDOException $e) {
        echo "Error: " . $e->getMessage();
    }
}
