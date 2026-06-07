<?php
require_once __DIR__ . '/Super admin/config/database.php';
$database = new Database();
$conn = $database->getConnection();

if ($conn) {
    try {
        $stmt = $conn->query("SHOW TABLES LIKE '%syllabus%'");
        $tables = $stmt->fetchAll(PDO::FETCH_ASSOC);
        print_r($tables);
    } catch (PDOException $e) {
        echo "Error: " . $e->getMessage();
    }
}
