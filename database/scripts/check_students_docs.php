<?php
try {
    $c = new PDO('mysql:host=localhost;dbname=schoolos', 'root', '');
    $s = $c->query("DESCRIBE students");
    $cols = $s->fetchAll(PDO::FETCH_ASSOC);
    foreach($cols as $col) {
        if(strpos($col['Field'], 'doc') !== false) {
            print_r($col);
        }
    }
} catch (Exception $e) {
    echo $e->getMessage();
}
?>
