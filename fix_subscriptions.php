<?php
require_once __DIR__ . '/Super admin/config/database.php';
$db=new Database();
$conn=$db->getConnection();
try {
    $conn->exec("ALTER TABLE subscriptions ADD COLUMN extra_students INT DEFAULT 0 AFTER plan_name");
    echo "Column added successfully";
} catch (PDOException $e) {
    echo "Error: " . $e->getMessage();
}
?>
