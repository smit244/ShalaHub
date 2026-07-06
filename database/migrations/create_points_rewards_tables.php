<?php
require_once __DIR__ . '/../../Super admin/config/database.php';

$database = new Database();
$conn = $database->getConnection();

if (!$conn) {
    die("Database connection failed.\n");
}

echo "Starting Phase 11 Gamification System migration...\n";

try {
    $conn->beginTransaction();

    // 1. Create partner_points_ledger
    $conn->exec("
        CREATE TABLE IF NOT EXISTS partner_points_ledger (
            id INT AUTO_INCREMENT PRIMARY KEY,
            partner_id INT NOT NULL,
            action VARCHAR(100) NOT NULL,
            points INT NOT NULL,
            description VARCHAR(255) DEFAULT NULL,
            reference_id INT DEFAULT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (partner_id) REFERENCES partners(id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
    ");
    echo "Created partner_points_ledger table.\n";

    // 2. Create partner_scores
    $conn->exec("
        CREATE TABLE IF NOT EXISTS partner_scores (
            partner_id INT PRIMARY KEY,
            total_points INT DEFAULT 0,
            monthly_points INT DEFAULT 0,
            yearly_points INT DEFAULT 0,
            lead_quality_score DECIMAL(5,2) DEFAULT 0,
            conversion_rate DECIMAL(5,2) DEFAULT 0,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            FOREIGN KEY (partner_id) REFERENCES partners(id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
    ");
    echo "Created partner_scores table.\n";

    // 3. Create reward_configurations
    $conn->exec("
        CREATE TABLE IF NOT EXISTS reward_configurations (
            id INT AUTO_INCREMENT PRIMARY KEY,
            name VARCHAR(150) NOT NULL,
            reward_type ENUM('Cash', 'Commission', 'Voucher', 'Gift', 'Travel') NOT NULL,
            milestone_target INT DEFAULT 0, 
            points_required INT DEFAULT 0,
            reward_value DECIMAL(10,2) DEFAULT 0,
            is_active BOOLEAN DEFAULT TRUE,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
    ");
    echo "Created reward_configurations table.\n";

    // Insert Default Rewards
    $check_rewards = $conn->query("SELECT COUNT(*) FROM reward_configurations")->fetchColumn();
    if ($check_rewards == 0) {
        $insert_rewards = "INSERT INTO reward_configurations (name, reward_type, milestone_target, reward_value) VALUES 
            ('5 Schools Bonus', 'Cash', 5, 2000),
            ('25 Schools Voucher', 'Voucher', 25, 5000),
            ('50 Schools Cash Reward', 'Cash', 50, 10000),
            ('100 Schools International Trip', 'Travel', 100, 0)";
        $conn->exec($insert_rewards);
        echo "Inserted default rewards.\n";
    }

    // 4. Create partner_rewards_history
    $conn->exec("
        CREATE TABLE IF NOT EXISTS partner_rewards_history (
            id INT AUTO_INCREMENT PRIMARY KEY,
            partner_id INT NOT NULL,
            reward_id INT NOT NULL,
            status ENUM('Pending', 'Issued', 'Delivered') DEFAULT 'Pending',
            issued_by INT DEFAULT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (partner_id) REFERENCES partners(id) ON DELETE CASCADE,
            FOREIGN KEY (reward_id) REFERENCES reward_configurations(id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
    ");
    echo "Created partner_rewards_history table.\n";

    $conn->commit();
    echo "Migration completed successfully!\n";

} catch (PDOException $e) {
    // Explicit rollback check for implicit commits issue in some MySQL versions
    if ($conn->inTransaction()) {
        $conn->rollBack();
    }
    die("Migration failed: " . $e->getMessage() . "\n");
}
