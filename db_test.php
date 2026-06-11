<?php
$pdo = new PDO('mysql:host=localhost;dbname=shalahub', 'root', '');
$tables = ['plans', 'subscriptions', 'fee_payments', 'fee_structure', 'schools'];
foreach ($tables as $table) {
    echo "--- Table: $table ---" . PHP_EOL;
    $stmt = $pdo->query("DESCRIBE $table");
    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        echo $row['Field'] . " - " . $row['Type'] . PHP_EOL;
    }
}
