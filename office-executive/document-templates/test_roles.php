<?php
require_once __DIR__ . '/../../Super admin/config/database.php';
$db = new Database();
$conn = $db->getConnection();

$stmt = $conn->query("SELECT id, name, role, school_id FROM users");
$users = $stmt->fetchAll(PDO::FETCH_ASSOC);

print_r($users);
