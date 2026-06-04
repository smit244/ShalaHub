<?php
require 'D:\xaampp\htdocs\Shalahub\Super admin\config\database.php';
$db = new Database();
$conn = $db->getConnection();
$stmt = $conn->query("DESCRIBE teachers");
$schema = $stmt->fetchAll(PDO::FETCH_ASSOC);
file_put_contents('check_schema.json', json_encode($schema, JSON_PRETTY_PRINT));
echo "Done";
