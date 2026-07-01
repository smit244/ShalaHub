<?php
try {
    $c = new PDO('mysql:host=localhost;dbname=schoolos', 'root', '');
    $s = $c->query('DESCRIBE users');
    print_r($s->fetchAll(PDO::FETCH_ASSOC));
} catch (Exception $e) {
    echo $e->getMessage();
}
?>
