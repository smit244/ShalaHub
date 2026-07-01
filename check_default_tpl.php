<?php
require 'd:\xammp\htdocs\SchoolOS\Super admin\config\database.php';
$db = new Database();
$conn = $db->getConnection();
$stmt = $conn->query("SELECT id, template_type, is_active FROM school_template_settings");
while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
    echo "ID: {$row['id']}, Type: {$row['template_type']}, Active: {$row['is_active']}\n";
}
?>
