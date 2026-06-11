<?php
try {
    $pdo = new PDO('mysql:host=localhost;dbname=shalahub', 'root', '');
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    // Add background_image column
    $sql = "ALTER TABLE document_templates ADD COLUMN background_image VARCHAR(255) NULL AFTER template_name";
    
    $pdo->exec($sql);
    echo "Table 'document_templates' altered successfully.";

} catch (PDOException $e) {
    if (strpos($e->getMessage(), 'Duplicate column name') !== false) {
        echo "Column already exists.";
    } else {
        die("Error altering table: " . $e->getMessage());
    }
}
?>
