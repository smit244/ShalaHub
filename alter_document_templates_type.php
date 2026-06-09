<?php
try {
    $pdo = new PDO('mysql:host=localhost;dbname=shalahub', 'root', '');
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    // Change template_type from ENUM to VARCHAR(50)
    $sql = "ALTER TABLE document_templates MODIFY COLUMN template_type VARCHAR(50) NOT NULL";
    
    $pdo->exec($sql);
    echo "Table 'document_templates' altered successfully. template_type is now VARCHAR(50).\n";

} catch (PDOException $e) {
    die("Error altering table: " . $e->getMessage() . "\n");
}
?>
