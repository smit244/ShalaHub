<?php
require_once __DIR__ . '/Super admin/config/database.php';
$db = new Database();
$conn = $db->getConnection();

function print_schema($conn, $table) {
    echo "--- $table ---\n";
    $stmt = $conn->query("SHOW COLUMNS FROM $table");
    $cols = $stmt->fetchAll(PDO::FETCH_ASSOC);
    foreach($cols as $col) {
        echo $col['Field'] . " : " . $col['Type'] . "\n";
    }
    echo "\n";
}

print_schema($conn, 'schools');
print_schema($conn, 'users');
print_schema($conn, 'subscriptions');
