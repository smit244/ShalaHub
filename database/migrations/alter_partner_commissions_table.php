<?php
require_once __DIR__ . '/../../Super admin/config/database.php';

$database = new Database();
$conn = $database->getConnection();

if (!$conn) {
    die("Database connection failed.\n");
}

echo "Starting Phase 8 Enterprise Commission Engine database migration...\n";

try {
    // 1. Create `partner_commission_settings`
    $conn->exec("
        CREATE TABLE IF NOT EXISTS partner_commission_settings (
            id INT AUTO_INCREMENT PRIMARY KEY,
            auto_approve TINYINT(1) DEFAULT 0,
            default_tds_percent DECIMAL(5,2) DEFAULT 0.00,
            minimum_payout DECIMAL(10,2) DEFAULT 1000.00,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
    ");
    
    // Seed settings if empty
    $stmtCheck = $conn->query("SELECT id FROM partner_commission_settings");
    if ($stmtCheck->rowCount() == 0) {
        $conn->exec("INSERT INTO partner_commission_settings (auto_approve, default_tds_percent, minimum_payout) VALUES (0, 5.00, 1000.00)");
    }
    echo "Created partner_commission_settings table.\n";

    // 2. Alter `partner_commissions` table
    $columnsToAdd = [
        "commission_type ENUM('Subscription', 'Renewal', 'Upgrade', 'Bonus', 'Manual Adjustment', 'Refund Reversal') DEFAULT 'Subscription' AFTER lead_id",
        "subscription_id INT DEFAULT NULL AFTER commission_type",
        "commission_percent DECIMAL(5,2) DEFAULT 0.00 AFTER amount",
        "tax_amount DECIMAL(10,2) DEFAULT 0.00 AFTER commission_percent",
        "net_amount DECIMAL(10,2) DEFAULT 0.00 AFTER tax_amount",
        "approved_by INT DEFAULT NULL AFTER net_amount",
        "paid_at DATETIME DEFAULT NULL AFTER approved_by"
    ];

    foreach ($columnsToAdd as $colDef) {
        // Extract column name
        $parts = explode(" ", trim($colDef));
        $colName = $parts[0];
        
        $stmtCol = $conn->query("SHOW COLUMNS FROM partner_commissions LIKE '$colName'");
        if ($stmtCol->rowCount() == 0) {
            $conn->exec("ALTER TABLE partner_commissions ADD COLUMN $colDef");
            echo "Added $colName to partner_commissions table.\n";
        }
    }
    
    // Update the ENUM for status
    $conn->exec("ALTER TABLE partner_commissions MODIFY COLUMN status ENUM('Pending', 'Approved', 'Rejected', 'Paid', 'Hold', 'Cancelled', 'Reversed') DEFAULT 'Pending'");
    echo "Updated status ENUM in partner_commissions.\n";

    echo "Migration completed successfully!\n";

} catch (PDOException $e) {
    die("Migration failed: " . $e->getMessage() . "\n");
}
