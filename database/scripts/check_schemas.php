<?php
require 'Super admin/config/database.php';
$db = new Database();
$conn = $db->getConnection();
echo "USERS\n";
print_r($conn->query("DESCRIBE users")->fetchAll(PDO::FETCH_ASSOC));
echo "STUDENTS\n";
print_r($conn->query("DESCRIBE students")->fetchAll(PDO::FETCH_ASSOC));
echo "TEACHERS\n";
print_r($conn->query("DESCRIBE teachers")->fetchAll(PDO::FETCH_ASSOC));
