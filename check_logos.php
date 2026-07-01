<?php
require 'd:\xammp\htdocs\SchoolOS\Super admin\config\database.php';
$db = new Database();
$conn = $db->getConnection();
$stmt = $conn->query("SELECT id, logo FROM schools");
while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
    echo "School ID: {$row['id']}, Logo: {$row['logo']}\n";
}
?>
