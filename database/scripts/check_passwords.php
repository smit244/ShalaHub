<?php
require 'Super admin/config/database.php';
$db = new Database();
$conn = $db->getConnection();
$stmt = $conn->query("SELECT TABLE_NAME, COLUMN_NAME, DATA_TYPE, CHARACTER_MAXIMUM_LENGTH FROM INFORMATION_SCHEMA.COLUMNS WHERE COLUMN_NAME LIKE '%password%' AND TABLE_SCHEMA = 'shalahub'");
print_r($stmt->fetchAll(PDO::FETCH_ASSOC));
