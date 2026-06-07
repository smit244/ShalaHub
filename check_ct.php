<?php
require_once __DIR__ . '/Super admin/config/database.php';
$database = new Database();
$conn = $database->getConnection();
print_r($conn->query("SELECT * FROM class_teachers")->fetchAll(PDO::FETCH_ASSOC));
print_r($conn->query("SELECT * FROM sections")->fetchAll(PDO::FETCH_ASSOC));
