<?php
require_once __DIR__ . '/Super admin/config/database.php';

$database = new Database();
$conn = $database->getConnection();

try {
    $stmt = $conn->query("SELECT id, first_name, status FROM students LIMIT 5");
    print_r($stmt->fetchAll(PDO::FETCH_ASSOC));
} catch (PDOException $e) {
    echo "Error: " . $e->getMessage();
}
