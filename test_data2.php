<?php
require 'Super admin/config/database.php';
$db = new Database();
$conn = $db->getConnection();

echo "Students:\n";
$stmt = $conn->query("SELECT id, first_name, email FROM students");
print_r($stmt->fetchAll(PDO::FETCH_ASSOC));
