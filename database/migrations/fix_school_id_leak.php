<?php
require_once __DIR__ . '/../../Super admin/config/database.php';
$db = new Database();
$conn = $db->getConnection();

try {
    $conn->beginTransaction();

    // Add school_id to homework if it doesn't exist
    $check = $conn->query("SHOW COLUMNS FROM homework LIKE 'school_id'");
    if ($check->rowCount() === 0) {
        $conn->exec("ALTER TABLE homework ADD COLUMN school_id INT NOT NULL AFTER id;");
        echo "Added school_id to homework\n";
    }

    // Add school_id to sections if it doesn't exist
    $check = $conn->query("SHOW COLUMNS FROM sections LIKE 'school_id'");
    if ($check->rowCount() === 0) {
        $conn->exec("ALTER TABLE sections ADD COLUMN school_id INT NOT NULL AFTER id;");
        echo "Added school_id to sections\n";
    }

    // Add school_id to chapters if it doesn't exist
    $check = $conn->query("SHOW COLUMNS FROM chapters LIKE 'school_id'");
    if ($check->rowCount() === 0) {
        $conn->exec("ALTER TABLE chapters ADD COLUMN school_id INT NOT NULL AFTER id;");
        echo "Added school_id to chapters\n";
    }

    // Add school_id to topics if it doesn't exist
    $check = $conn->query("SHOW COLUMNS FROM topics LIKE 'school_id'");
    if ($check->rowCount() === 0) {
        $conn->exec("ALTER TABLE topics ADD COLUMN school_id INT NOT NULL AFTER id;");
        echo "Added school_id to topics\n";
    }
    
    // As a default to avoid breaking foreign keys or views immediately, we could set school_id = 1 for existing data,
    // assuming there's at least one school with ID 1. Or we can just leave it as 0 if there are defaults.
    // The query defaults to 0 for NOT NULL INT.
    
    $conn->commit();
    echo "Database schema updated successfully.\n";

} catch (Exception $e) {
    $conn->rollBack();
    echo "Failed to update schema: " . $e->getMessage() . "\n";
}
