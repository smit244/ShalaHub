<?php
require 'd:\xammp\htdocs\SchoolOS\Super admin\config\database.php';
$db = new Database();
$conn = $db->getConnection();
$stmt = $conn->query("SELECT id, school_id, template_type, template_name, content FROM document_templates");
while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
    echo "ID: {$row['id']}, Type: {$row['template_type']}, Name: {$row['template_name']}\n";
    echo "Content snippet: " . substr($row['content'], 0, 100) . "\n\n";
}
?>
