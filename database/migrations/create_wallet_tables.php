<?php
require_once __DIR__ . '/../../Super admin/config/database.php';

$database = new Database();
$conn = $database->getConnection();

if (!$conn) {
    die("Database connection failed.\n");
}

echo "Starting Phase 9 Wallet & Withdrawal System migration...\n";

try {
    // 1. Alter partners table to add bank details
    $columnsToAdd = [
        "bank_details TEXT DEFAULT NULL AFTER wallet_balance",
        "upi_id VARCHAR(100) DEFAULT NULL AFTER bank_details"
    ];

    foreach ($columnsToAdd as $colDef) {
        $parts = explode(" ", trim($colDef));
        $colName = $parts[0];
        $stmtCol = $conn->query("SHOW COLUMNS FROM partners LIKE '$colName'");
        if ($stmtCol->rowCount() == 0) {
            $conn->exec("ALTER TABLE partners ADD COLUMN $colDef");
            echo "Added $colName to partners table.\n";
        }
    }

    // 2. Create partner_wallet_transactions
    $conn->exec("
        CREATE TABLE IF NOT EXISTS partner_wallet_transactions (
            id INT AUTO_INCREMENT PRIMARY KEY,
            partner_id INT NOT NULL,
            type ENUM('Credit', 'Debit') NOT NULL,
            transaction_type ENUM('Commission', 'Withdrawal', 'Adjustment', 'Bonus', 'Penalty', 'Refund Reversal') NOT NULL,
            reference_id INT DEFAULT NULL,
            amount DECIMAL(10,2) NOT NULL,
            balance_after DECIMAL(10,2) NOT NULL,
            description VARCHAR(255) NOT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (partner_id) REFERENCES partners(id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
    ");
    echo "Created partner_wallet_transactions table.\n";

    // 3. Create partner_withdrawals
    $conn->exec("
        CREATE TABLE IF NOT EXISTS partner_withdrawals (
            id INT AUTO_INCREMENT PRIMARY KEY,
            partner_id INT NOT NULL,
            amount DECIMAL(10,2) NOT NULL,
            payment_method ENUM('UPI', 'Bank Transfer') NOT NULL,
            payment_details TEXT NOT NULL,
            status ENUM('Pending', 'Approved', 'Processing', 'Paid', 'Rejected', 'Cancelled') DEFAULT 'Pending',
            transaction_id VARCHAR(100) DEFAULT NULL,
            remarks TEXT DEFAULT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            FOREIGN KEY (partner_id) REFERENCES partners(id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
    ");
    echo "Created partner_withdrawals table.\n";

    echo "Migration completed successfully!\n";

} catch (PDOException $e) {
    die("Migration failed: " . $e->getMessage() . "\n");
}
