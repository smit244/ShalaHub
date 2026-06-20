<?php
require_once __DIR__ . '/Super admin/config/database.php';
$db=new Database();
$conn=$db->getConnection();
$tables = ['users', 'teachers'];
foreach ($tables as $t) {
    try {
        $stmt=$conn->query("SHOW CREATE TABLE $t");
        $row=$stmt->fetch(PDO::FETCH_ASSOC);
        echo $row['Create Table'] . "\n\n";
    } catch(PDOException $e) { echo "Table $t not found.\n"; }
}
?>
