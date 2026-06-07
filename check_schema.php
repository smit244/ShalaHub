<?php
require_once __DIR__ . '/Super admin/config/database.php';
$database = new Database();
$conn = $database->getConnection();

if ($conn) {
    try {
        $stmt = $conn->query("SHOW TABLES");
        $tables = $stmt->fetchAll(PDO::FETCH_COLUMN);
        echo "Tables:\n";
        print_r($tables);
        
        if (in_array('classes', $tables)) {
            echo "\nClasses:\n";
            print_r($conn->query("DESCRIBE classes")->fetchAll(PDO::FETCH_COLUMN));
        }
        if (in_array('subjects', $tables)) {
            echo "\nSubjects:\n";
            print_r($conn->query("DESCRIBE subjects")->fetchAll(PDO::FETCH_COLUMN));
        }
    } catch (PDOException $e) {
        echo "Error: " . $e->getMessage();
    }
}
