<?php
try {
    $c = new PDO('mysql:host=localhost;dbname=shalahub', 'root', '');
    $c->exec("ALTER TABLE users 
              ADD COLUMN employee_id VARCHAR(50) NULL AFTER mobile,
              ADD COLUMN designation VARCHAR(100) NULL AFTER employee_id,
              ADD COLUMN photo VARCHAR(255) NULL AFTER designation,
              ADD COLUMN address TEXT NULL AFTER photo");
    echo "Columns added successfully.";
} catch (Exception $e) {
    echo $e->getMessage();
}
?>
