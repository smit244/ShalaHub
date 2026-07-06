<?php
require_once __DIR__ . '/../../Super admin/config/database.php';

$database = new Database();
$conn = $database->getConnection();

if (!$conn) {
    die("Database connection failed.\n");
}

echo "Starting Partner System database migration...\n";

try {
    $conn->beginTransaction();

    // 1. Create partner_levels table
    $sql_levels = "CREATE TABLE IF NOT EXISTS partner_levels (
        id INT AUTO_INCREMENT PRIMARY KEY,
        name VARCHAR(50) NOT NULL,
        target_schools INT NOT NULL DEFAULT 0,
        commission_percent DECIMAL(5,2) NOT NULL DEFAULT 0.00,
        badge_icon VARCHAR(100) DEFAULT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    )";
    $conn->exec($sql_levels);
    echo "Created partner_levels table.\n";

    // Insert Default Levels
    $check_levels = $conn->query("SELECT COUNT(*) FROM partner_levels")->fetchColumn();
    if ($check_levels == 0) {
        $insert_levels = "INSERT INTO partner_levels (name, target_schools, commission_percent) VALUES 
            ('Silver', 0, 10.00),
            ('Premium', 5, 11.00),
            ('Gold', 15, 12.00),
            ('Platinum', 35, 13.00),
            ('Diamond', 75, 14.00),
            ('Elite', 150, 15.00)";
        $conn->exec($insert_levels);
        echo "Inserted default partner levels.\n";
    }

    // 2. Create partners table
    $sql_partners = "CREATE TABLE IF NOT EXISTS partners (
        id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT NOT NULL,
        partner_id VARCHAR(20) NOT NULL UNIQUE,
        company_name VARCHAR(150) DEFAULT NULL,
        mobile VARCHAR(20) NOT NULL,
        address TEXT DEFAULT NULL,
        city VARCHAR(100) DEFAULT NULL,
        state VARCHAR(100) DEFAULT NULL,
        country VARCHAR(100) DEFAULT 'India',
        pin_code VARCHAR(10) DEFAULT NULL,
        pan VARCHAR(20) DEFAULT NULL,
        gst VARCHAR(20) DEFAULT NULL,
        aadhaar VARCHAR(20) DEFAULT NULL,
        bank_details TEXT DEFAULT NULL,
        upi VARCHAR(100) DEFAULT NULL,
        level_id INT DEFAULT 1,
        status ENUM('active', 'inactive', 'suspended', 'pending') DEFAULT 'active',
        notes TEXT DEFAULT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
        FOREIGN KEY (level_id) REFERENCES partner_levels(id)
    )";
    $conn->exec($sql_partners);
    echo "Created partners table.\n";

    $conn->commit();
    echo "Migration completed successfully!\n";

} catch (PDOException $e) {
    $conn->rollBack();
    die("Migration failed: " . $e->getMessage() . "\n");
}
