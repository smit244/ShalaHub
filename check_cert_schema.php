<?php
require_once 'Super admin/config/database.php';
$db = new Database();
$conn = $db->getConnection();
$stmt = $conn->query("SHOW COLUMNS FROM certificates");
print_r($stmt->fetchAll(PDO::FETCH_ASSOC));
