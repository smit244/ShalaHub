<?php
require 'Super admin/config/database.php';
$db = new Database();
$conn = $db->getConnection();

try {
    $conn->exec("ALTER TABLE users ADD COLUMN reset_token_hash VARCHAR(64) NULL DEFAULT NULL, ADD COLUMN reset_token_expires_at DATETIME NULL DEFAULT NULL");
    echo "Columns added successfully.";
} catch (PDOException $e) {
    if (strpos($e->getMessage(), 'Duplicate column name') !== false) {
        echo "Columns already exist.";
    } else {
        echo "Error: " . $e->getMessage();
    }
}
