<?php
try {
    $c = new PDO('mysql:host=localhost;dbname=shalahub', 'root', '');
    $s = $c->query('SHOW TABLES LIKE "sections"');
    if ($s->rowCount() > 0) {
        $s2 = $c->query('DESCRIBE sections');
        print_r($s2->fetchAll(PDO::FETCH_ASSOC));
    } else {
        echo "No sections table";
    }
} catch (Exception $e) {
    echo $e->getMessage();
}
?>
