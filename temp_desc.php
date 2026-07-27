<?php
require_once 'api/config/database.php';
$db = (new Database())->getConnection();
$stmt = $db->query('DESCRIBE plans');
print_r($stmt->fetchAll(PDO::FETCH_ASSOC));
