<?php
try {
    // Assuming root / empty password for XAMPP default
    $pdo = new PDO('mysql:host=localhost;dbname=shalahub', 'root', '');
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    $sql = "CREATE TABLE IF NOT EXISTS document_templates (
        id INT AUTO_INCREMENT PRIMARY KEY,
        school_id INT NOT NULL,
        template_type ENUM('result', 'hall_ticket', 'fee_receipt', 'certificate', 'other') NOT NULL,
        template_name VARCHAR(255) NOT NULL,
        content LONGTEXT NOT NULL,
        is_active BOOLEAN DEFAULT 1,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        FOREIGN KEY (school_id) REFERENCES schools(id) ON DELETE CASCADE
    )";

    $pdo->exec($sql);
    echo "Table 'document_templates' created successfully.";

} catch (PDOException $e) {
    die("Error creating table: " . $e->getMessage());
}
?>
