<?php
require_once __DIR__ . '/Super admin/config/database.php';

$db = new Database();
$conn = $db->getConnection();

echo "Users Table:\n";
$stmt = $conn->query("SELECT id, email, role, created_at FROM users ORDER BY id DESC LIMIT 5");
foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
    print_r($row);
}

echo "\nTeachers Table:\n";
$stmt = $conn->query("SELECT id, employee_id, email, first_name FROM teachers ORDER BY id DESC LIMIT 5");
foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
    print_r($row);
}
?>
