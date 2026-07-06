<?php
require_once __DIR__ . '/../../Super admin/config/database.php';

$database = new Database();
$conn = $database->getConnection();

if (!$conn) {
    die("Database connection failed.\n");
}

echo "Starting Phase 7 Partner Conversions & Wallet database migration...\n";

try {
    // 1. Alter `schools` to add `partner_id`
    $stmt = $conn->query("SHOW COLUMNS FROM schools LIKE 'partner_id'");
    if ($stmt->rowCount() == 0) {
        $conn->exec("ALTER TABLE schools ADD COLUMN partner_id INT DEFAULT NULL AFTER id");
        $conn->exec("ALTER TABLE schools ADD CONSTRAINT fk_school_partner FOREIGN KEY (partner_id) REFERENCES partners(id) ON DELETE SET NULL");
        echo "Added partner_id to schools table.\n";
    }

    // 2. Alter `partners` to add `wallet_balance`
    $stmt = $conn->query("SHOW COLUMNS FROM partners LIKE 'wallet_balance'");
    if ($stmt->rowCount() == 0) {
        $conn->exec("ALTER TABLE partners ADD COLUMN wallet_balance DECIMAL(12,2) DEFAULT 0.00 AFTER level_id");
        echo "Added wallet_balance to partners table.\n";
    }

    // 3. Alter `partner_leads` to add `converted_school_id`
    $stmt = $conn->query("SHOW COLUMNS FROM partner_leads LIKE 'converted_school_id'");
    if ($stmt->rowCount() == 0) {
        $conn->exec("ALTER TABLE partner_leads ADD COLUMN converted_school_id INT DEFAULT NULL AFTER deleted_at");
        $conn->exec("ALTER TABLE partner_leads ADD CONSTRAINT fk_lead_school FOREIGN KEY (converted_school_id) REFERENCES schools(id) ON DELETE SET NULL");
        echo "Added converted_school_id to partner_leads table.\n";
    }

    // 4. Create `partner_commissions` table
    $conn->exec("
        CREATE TABLE IF NOT EXISTS partner_commissions (
            id INT AUTO_INCREMENT PRIMARY KEY,
            partner_id INT NOT NULL,
            school_id INT NOT NULL,
            lead_id INT DEFAULT NULL,
            
            amount DECIMAL(10,2) NOT NULL DEFAULT 0.00,
            status ENUM('Pending', 'Approved', 'Paid', 'Rejected') DEFAULT 'Pending',
            description TEXT DEFAULT NULL,
            
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            
            FOREIGN KEY (partner_id) REFERENCES partners(id) ON DELETE CASCADE,
            FOREIGN KEY (school_id) REFERENCES schools(id) ON DELETE CASCADE,
            FOREIGN KEY (lead_id) REFERENCES partner_leads(id) ON DELETE SET NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
    ");
    echo "Created partner_commissions table.\n";

    echo "Migration completed successfully!\n";

} catch (PDOException $e) {
    die("Migration failed: " . $e->getMessage() . "\n");
}
