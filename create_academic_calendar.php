<?php
try {
    $c = new PDO('mysql:host=localhost;dbname=shalahub', 'root', '');
    $c->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    $sql = "CREATE TABLE IF NOT EXISTS academic_calendar (
        id INT AUTO_INCREMENT PRIMARY KEY,
        school_id INT NOT NULL,
        title VARCHAR(255) NOT NULL,
        type ENUM('Event', 'Holiday') NOT NULL,
        start_date DATE NOT NULL,
        end_date DATE NOT NULL,
        description TEXT,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )";

    $c->exec($sql);
    echo "academic_calendar table created successfully.";
} catch (Exception $e) {
    echo "Error: " . $e->getMessage();
}
?>
