<?php
require_once __DIR__ . '/../../Super admin/config/database.php';

$database = new Database();
$conn = $database->getConnection();

if (!$conn) {
    die("Database connection failed.\n");
}

echo "Starting Phase 12 Certificate System migration...\n";

try {
    // 1. Create partner_certificates
    $conn->exec("
        CREATE TABLE IF NOT EXISTS partner_certificates (
            id INT AUTO_INCREMENT PRIMARY KEY,
            partner_id INT NOT NULL,
            certificate_number VARCHAR(50) NOT NULL UNIQUE,
            type ENUM('Welcome', 'Promotion', 'Achievement') NOT NULL,
            title VARCHAR(255) NOT NULL,
            reference_id INT DEFAULT NULL,
            status ENUM('Valid', 'Revoked') DEFAULT 'Valid',
            issued_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            revoked_at TIMESTAMP NULL DEFAULT NULL,
            FOREIGN KEY (partner_id) REFERENCES partners(id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
    ");
    echo "Created partner_certificates table.\n";

    echo "Migration completed successfully!\n";

} catch (PDOException $e) {
    die("Migration failed: " . $e->getMessage() . "\n");
}
