<?php
require 'Super admin/config/database.php';
$db = new Database();
$conn = $db->getConnection();
$stmt = $conn->query("SELECT id, email, password FROM users WHERE password NOT LIKE '$2y$%' AND password NOT LIKE '$2b$%'");
print_r($stmt->fetchAll(PDO::FETCH_ASSOC));
