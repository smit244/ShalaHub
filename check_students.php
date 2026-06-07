<?php
require_once __DIR__ . '/Super admin/config/database.php';
$database = new Database();
$conn = $database->getConnection();
print_r($conn->query("DESCRIBE students")->fetchAll(PDO::FETCH_COLUMN));
