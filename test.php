<?php 
require 'd:/xammp/htdocs/SchoolOS/Super admin/config/database.php'; 
$db = new Database(); 
$conn = $db->getConnection(); 
$stmt = $conn->query("SELECT id, school_name, status, logo FROM schools WHERE status = 'active' ORDER BY id ASC LIMIT 1"); 
print_r($stmt->fetch(PDO::FETCH_ASSOC));
