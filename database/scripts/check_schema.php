<?php
try {
    $pdo = new PDO('mysql:host=localhost;dbname=schoolos', 'root', '');
    $q = $pdo->query('DESCRIBE schools');
    $rows = $q->fetchAll(PDO::FETCH_ASSOC);
    foreach($rows as $row) {
        echo $row['Field'] . " - " . $row['Type'] . "\n";
    }
} catch (Exception $e) {
    echo $e->getMessage();
}
?>
