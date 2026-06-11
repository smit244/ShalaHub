<?php
require 'Super admin/config/database.php';
$db = new Database();
$conn = $db->getConnection();

echo "DESCRIBE users:\n";
$stmt = $conn->query("SHOW COLUMNS FROM users");
print_r($stmt->fetchAll(PDO::FETCH_ASSOC));
