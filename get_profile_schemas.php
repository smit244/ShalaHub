<?php
require_once __DIR__ . '/Super admin/config/database.php';
$db = new Database();
$conn = $db->getConnection();
$tables = ['users', 'students', 'office_executives'];
foreach($tables as $table) {
    try {
        $stmt = $conn->query("SHOW CREATE TABLE $table");
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        echo $row['Create Table'] . "\n\n";
    } catch(Exception $e) {
        echo "Table $table not found.\n\n";
    }
}
?>
