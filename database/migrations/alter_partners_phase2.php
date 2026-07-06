<?php
require_once __DIR__ . '/../../Super admin/config/database.php';

$database = new Database();
$conn = $database->getConnection();

if (!$conn) {
    die("Database connection failed.\n");
}

echo "Starting Phase 2 Partner System database migration...\n";

try {
    // We don't wrap this in a transaction because some ALTER TABLE commands implicitly commit in MySQL,
    // and it's safer to just run them directly or one by one.

    $sql = "ALTER TABLE partners 
        ADD COLUMN profile_photo VARCHAR(255) DEFAULT NULL AFTER aadhaar,
        ADD COLUMN gender ENUM('Male', 'Female', 'Other') DEFAULT NULL AFTER company_name,
        ADD COLUMN dob DATE DEFAULT NULL AFTER gender,
        ADD COLUMN alt_mobile VARCHAR(20) DEFAULT NULL AFTER mobile,
        ADD COLUMN website VARCHAR(255) DEFAULT NULL AFTER alt_mobile,
        ADD COLUMN business_type VARCHAR(50) DEFAULT NULL AFTER website,
        ADD COLUMN account_holder_name VARCHAR(100) DEFAULT NULL AFTER upi,
        ADD COLUMN bank_name VARCHAR(100) DEFAULT NULL AFTER account_holder_name,
        ADD COLUMN branch VARCHAR(100) DEFAULT NULL AFTER bank_name,
        ADD COLUMN account_number VARCHAR(50) DEFAULT NULL AFTER branch,
        ADD COLUMN ifsc VARCHAR(20) DEFAULT NULL AFTER account_number,
        ADD COLUMN cancelled_cheque VARCHAR(255) DEFAULT NULL AFTER ifsc,
        ADD COLUMN referral_code VARCHAR(20) DEFAULT NULL AFTER cancelled_cheque,
        ADD COLUMN qr_code VARCHAR(255) DEFAULT NULL AFTER referral_code,
        ADD COLUMN territory VARCHAR(100) DEFAULT NULL AFTER qr_code,
        ADD COLUMN deleted_at TIMESTAMP NULL DEFAULT NULL AFTER updated_at
    ";
    
    // Check if one of the columns already exists to avoid error if script is run twice
    $check = $conn->query("SHOW COLUMNS FROM partners LIKE 'business_type'");
    if ($check->rowCount() == 0) {
        $conn->exec($sql);
        echo "Successfully added new columns to partners table.\n";
    } else {
        echo "Columns already exist. Skipping ALTER TABLE.\n";
    }

    echo "Migration completed successfully!\n";

} catch (PDOException $e) {
    die("Migration failed: " . $e->getMessage() . "\n");
}
