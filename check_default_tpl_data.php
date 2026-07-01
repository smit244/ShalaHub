<?php
require 'd:\xammp\htdocs\SchoolOS\Super admin\config\database.php';
$db = new Database();
$conn = $db->getConnection();
$stmt = $conn->query("SELECT * FROM school_template_settings");
while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
    echo "ID: {$row['id']}, School: {$row['school_id']}, TemplateID: {$row['template_id']}, Name: {$row['template_name']}\n";
}
?>
