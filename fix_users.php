<?php
require_once __DIR__ . '/Super admin/config/database.php';
$database = new Database();
$conn = $database->getConnection();
$conn->query("UPDATE users SET status = 'active'");
echo "All users updated to active.";
?>
