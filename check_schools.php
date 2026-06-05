<?php
require_once __DIR__ . '/Super admin/config/database.php';
$database = new Database();
$conn = $database->getConnection();
$stmt = $conn->query("SELECT id, school_name, status FROM schools");
$schools = $stmt->fetchAll(PDO::FETCH_ASSOC);
echo "Schools:\n";
print_r($schools);
?>
