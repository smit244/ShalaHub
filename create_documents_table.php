<?php
try {
    $c = new PDO('mysql:host=localhost;dbname=shalahub', 'root', '');
    $c->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    $sql = "CREATE TABLE IF NOT EXISTS documents (
        id INT AUTO_INCREMENT PRIMARY KEY,
        school_id INT NOT NULL,
        user_type ENUM('student', 'staff') NOT NULL,
        user_id INT NOT NULL,
        document_name VARCHAR(255) NOT NULL,
        file_path VARCHAR(255) NOT NULL,
        expiry_date DATE NULL,
        verification_status ENUM('Pending', 'Verified', 'Rejected') DEFAULT 'Pending',
        digital_signature_path VARCHAR(255) NULL,
        uploaded_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )";

    $c->exec($sql);
    echo "Documents table created successfully.";
} catch (Exception $e) {
    echo "Error: " . $e->getMessage();
}
?>
