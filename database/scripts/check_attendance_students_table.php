<?php
try {
    $c = new PDO('mysql:host=localhost;dbname=shalahub', 'root', '');
    $s = $c->query('DESCRIBE attendance_students');
    print_r($s->fetchAll(PDO::FETCH_ASSOC));
} catch (Exception $e) {
    echo $e->getMessage();
}
?>
