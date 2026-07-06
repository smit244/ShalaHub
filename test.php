<?php
require 'Super admin/config/database.php';
$db = new Database();
$conn = $db->getConnection();
$stmt = $conn->query("SELECT * FROM users WHERE role = 'super_admin'");
print_r($stmt->fetchAll(PDO::FETCH_ASSOC));
