<?php
require_once __DIR__ . '/Super admin/config/database.php';
$database = new Database();
$conn = $database->getConnection();
try {
    $stmt = $conn->query("DESCRIBE teachers");
    print_r($stmt->fetchAll(PDO::FETCH_ASSOC));
} catch (PDOException $e) {
    echo "Error: " . $e->getMessage();
}
