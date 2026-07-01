<?php
require 'Super admin/config/database.php';
$db = new Database();
$conn = $db->getConnection();

$stmt = $conn->query('SHOW CREATE TABLE classes');
print_r($stmt->fetch(PDO::FETCH_ASSOC));

$stmt = $conn->query('SHOW CREATE TABLE sections');
print_r($stmt->fetch(PDO::FETCH_ASSOC));
