<?php
require_once __DIR__ . '/Super admin/config/database.php';
$database = new Database();
$conn = $database->getConnection();

if ($conn) {
    try {
        $conn->exec("ALTER TABLE fee_structure CHANGE fee_name title VARCHAR(255)");
        $conn->exec("ALTER TABLE fee_structure ADD COLUMN status ENUM('active', 'inactive') DEFAULT 'active'");
        $conn->exec("ALTER TABLE fee_structure ADD COLUMN description TEXT");
        echo "Table altered successfully!";
    } catch (PDOException $e) {
        // If it already has the column, it might fail, let's see.
        echo "Error: " . $e->getMessage();
    }
}
