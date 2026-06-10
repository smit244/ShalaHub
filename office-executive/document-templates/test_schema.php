<?php
require 'C:\xampp\htdocs\shalahub\Super admin\config\database.php';
$db = new Database();
$conn = $db->getConnection();
try {
    $conn->exec('ALTER TABLE users ADD COLUMN remember_token VARCHAR(255) NULL AFTER reset_token_expires_at');
    echo "Column remember_token added successfully.";
} catch (PDOException $e) {
    if (strpos($e->getMessage(), 'Duplicate column name') !== false) {
        echo "Column remember_token already exists.";
    } else {
        echo "Error: " . $e->getMessage();
    }
}
?>
