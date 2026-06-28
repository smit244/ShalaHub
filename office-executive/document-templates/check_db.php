<?php
require_once __DIR__ . '/../../Super admin/config/database.php';
$db = new Database();
$conn = $db->getConnection();

echo "Contents of school_template_settings:\n";
$stmt = $conn->query("SELECT id, school_id, template_id, template_name FROM school_template_settings");
$rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
print_r($rows);
