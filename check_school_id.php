<?php
require_once 'Super admin/config/database.php';
$db = new Database();
$conn = $db->getConnection();
$t = 'attendance_students';
try {
    $stmt = $conn->query("SHOW COLUMNS FROM `$t`");
    echo "Columns for $t:\n";
    foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $c) echo "  - " . $c['Field'] . "\n";
    $stmt = $conn->query("SHOW INDEX FROM `$t`");
    echo "Indexes for $t:\n";
    foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $c) echo "  - " . $c['Key_name'] . " (" . $c['Column_name'] . ")\n";
} catch (Exception $e) {}
