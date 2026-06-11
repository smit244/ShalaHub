<?php
require_once __DIR__ . '/Super admin/config/database.php';
$database = new Database();
$conn = $database->getConnection();
print_r($conn->query("SHOW TABLES LIKE '%assign%'")->fetchAll(PDO::FETCH_COLUMN));
