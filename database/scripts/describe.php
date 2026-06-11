<?php
require_once __DIR__ . '/Super admin/config/database.php';
$database = new Database();
$conn = $database->getConnection();

if ($conn) {
    try {
        $stmt = $conn->query("DESCRIBE fee_structure");
        $columns = $stmt->fetchAll(PDO::FETCH_ASSOC);
        print_r($columns);
    } catch (PDOException $e) {
        echo "Error: " . $e->getMessage();
    }
}
