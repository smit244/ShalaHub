<?php
require_once __DIR__ . '/Super admin/config/database.php';
$db=new Database();
$conn=$db->getConnection();
$stmt=$conn->query("SHOW CREATE TABLE subscriptions");
$row=$stmt->fetch(PDO::FETCH_ASSOC);
echo $row['Create Table'];
?>
