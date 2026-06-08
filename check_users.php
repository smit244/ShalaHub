<?php
require 'Super admin/config/database.php';
$db = new Database();
$conn = $db->getConnection();
print_r($conn->query("DESCRIBE users")->fetchAll(PDO::FETCH_ASSOC));
