<?php
try {
    $c = new PDO('mysql:host=localhost;dbname=shalahub', 'root', '');
    $s = $c->query('SHOW TABLES LIKE "classes"');
    if ($s->rowCount() > 0) {
        $s2 = $c->query('DESCRIBE classes');
        print_r($s2->fetchAll(PDO::FETCH_ASSOC));
    } else {
        echo "No classes table";
    }
} catch (Exception $e) {
    echo $e->getMessage();
}
?>
