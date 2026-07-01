<?php
try {
    $c = new PDO('mysql:host=localhost;dbname=schoolos', 'root', '');
    $s = $c->query('DESCRIBE students');
    print_r($s->fetchAll(PDO::FETCH_ASSOC));
} catch (Exception $e) {
    echo $e->getMessage();
}
?>
