<?php
require 'Super admin/config/database.php';
$db = new Database();
$conn = $db->getConnection();

echo "<pre>Students:\n";
$stmt = $conn->query("SELECT id, first_name, email FROM students");
print_r($stmt->fetchAll(PDO::FETCH_ASSOC));

echo "Users with email:\n";
$stmt = $conn->query("SELECT id, email, role FROM users");
print_r($stmt->fetchAll(PDO::FETCH_ASSOC));
echo "</pre>";
