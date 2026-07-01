<?php
try {
    $c = new PDO('mysql:host=localhost;dbname=schoolos', 'root', '');
    $tables = $c->query("SHOW TABLES")->fetchAll(PDO::FETCH_COLUMN);
    $check_tables = ['timetable', 'homework', 'events', 'holidays', 'subjects', 'class_subjects', 'teacher_subjects'];
    
    foreach ($tables as $t) {
        if (in_array(strtolower($t), $check_tables) || strpos(strtolower($t), 'subject') !== false || strpos(strtolower($t), 'event') !== false || strpos(strtolower($t), 'holiday') !== false || strpos(strtolower($t), 'homework') !== false || strpos(strtolower($t), 'time') !== false) {
            echo "Table: $t\n";
            $cols = $c->query("DESCRIBE $t")->fetchAll(PDO::FETCH_ASSOC);
            foreach($cols as $col) {
                echo "  " . $col['Field'] . " (" . $col['Type'] . ")\n";
            }
        }
    }
} catch (Exception $e) {
    echo $e->getMessage();
}
?>
