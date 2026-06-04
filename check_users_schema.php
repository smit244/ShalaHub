<?php
require 'D:\xaampp\htdocs\Shalahub\Super admin\config\database.php';
$db = new Database();
$conn = $db->getConnection();
try {
    $stmt = $conn->query("DESCRIBE users");
    $schema = $stmt->fetchAll(PDO::FETCH_ASSOC);
    file_put_contents('check_schema_users.json', json_encode($schema, JSON_PRETTY_PRINT));
} catch (Exception $e) {
    file_put_contents('check_schema_users.json', json_encode(['error' => $e->getMessage()]));
}
echo "Done";
