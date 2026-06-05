<?php
require_once __DIR__ . '/Super admin/config/database.php';

$database = new Database();
$conn = $database->getConnection();

if ($conn) {
    try {
        $queries = [
            "ALTER TABLE students ADD COLUMN doc_passport VARCHAR(255) DEFAULT NULL",
            "ALTER TABLE students ADD COLUMN doc_passport_delayed TINYINT(1) DEFAULT 0",
            "ALTER TABLE students ADD COLUMN doc_passport_date DATE DEFAULT NULL",
            "ALTER TABLE students ADD COLUMN doc_aadhar VARCHAR(255) DEFAULT NULL",
            "ALTER TABLE students ADD COLUMN doc_aadhar_delayed TINYINT(1) DEFAULT 0",
            "ALTER TABLE students ADD COLUMN doc_aadhar_date DATE DEFAULT NULL",
            "ALTER TABLE students ADD COLUMN doc_lc VARCHAR(255) DEFAULT NULL",
            "ALTER TABLE students ADD COLUMN doc_lc_delayed TINYINT(1) DEFAULT 0",
            "ALTER TABLE students ADD COLUMN doc_lc_date DATE DEFAULT NULL",
            "ALTER TABLE students ADD COLUMN doc_birth VARCHAR(255) DEFAULT NULL",
            "ALTER TABLE students ADD COLUMN doc_birth_delayed TINYINT(1) DEFAULT 0",
            "ALTER TABLE students ADD COLUMN doc_birth_date DATE DEFAULT NULL"
        ];

        foreach ($queries as $query) {
            try {
                $conn->exec($query);
                echo "Executed: $query\n";
            } catch (PDOException $e) {
                echo "Error on: $query - " . $e->getMessage() . "\n";
            }
        }
        
        echo "Database migration complete!\n";
    } catch (Exception $e) {
        echo "Error: " . $e->getMessage() . "\n";
    }
} else {
    echo "Connection failed.\n";
}
