<?php
try {
    $c = new PDO('mysql:host=localhost;dbname=shalahub', 'root', '');
    $s = $c->query("SHOW TABLES LIKE '%attendance%'");
    print_r($s->fetchAll(PDO::FETCH_ASSOC));
} catch (Exception $e) {
    echo $e->getMessage();
}
?>
