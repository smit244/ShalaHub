<?php
require "d:/xammp/htdocs/SchoolOS/config/database.php";
$tables = ["classes", "subjects", "chapters", "topics", "schools", "users"];
foreach ($tables as $t) {
    echo "TABLE: $t\n";
    $res = $conn->query("SHOW CREATE TABLE $t");
    if ($res) {
        $row = $res->fetch_row();
        echo $row[1] . "\n\n";
    } else {
        echo "Table not found\n\n";
    }
}
?>
