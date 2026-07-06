<?php
require_once __DIR__ . '/../../Super admin/config/database.php';

$database = new Database();
$conn = $database->getConnection();

if (!$conn) {
    die("Database connection failed.\n");
}

echo "Starting Phase 10 Gamification System migration...\n";

try {
    $conn->beginTransaction();

    // 1. Create partner_level_history
    $conn->exec("
        CREATE TABLE IF NOT EXISTS partner_level_history (
            id INT AUTO_INCREMENT PRIMARY KEY,
            partner_id INT NOT NULL,
            old_level_id INT DEFAULT NULL,
            new_level_id INT NOT NULL,
            reason VARCHAR(255) NOT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (partner_id) REFERENCES partners(id) ON DELETE CASCADE,
            FOREIGN KEY (old_level_id) REFERENCES partner_levels(id) ON DELETE SET NULL,
            FOREIGN KEY (new_level_id) REFERENCES partner_levels(id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
    ");
    echo "Created partner_level_history table.\n";

    // 2. Create partner_achievements
    $conn->exec("
        CREATE TABLE IF NOT EXISTS partner_achievements (
            id INT AUTO_INCREMENT PRIMARY KEY,
            name VARCHAR(100) NOT NULL,
            target_schools INT NOT NULL,
            icon VARCHAR(100) DEFAULT 'fa-medal',
            reward_text VARCHAR(255) DEFAULT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
    ");
    echo "Created partner_achievements table.\n";

    // Insert Default Achievements
    $check_achievements = $conn->query("SELECT COUNT(*) FROM partner_achievements")->fetchColumn();
    if ($check_achievements == 0) {
        $insert_ach = "INSERT INTO partner_achievements (name, target_schools, icon, reward_text) VALUES 
            ('First Sale', 1, 'fa-star', 'Your first active school!'),
            ('Rising Star', 5, 'fa-rocket', '5 schools onboarded.'),
            ('Top Seller', 10, 'fa-fire', '10 schools onboarded.'),
            ('SaaS Champion', 25, 'fa-trophy', '25 schools onboarded.'),
            ('Enterprise Master', 50, 'fa-crown', '50 schools onboarded.'),
            ('SchoolOS Legend', 100, 'fa-gem', '100 schools onboarded.')";
        $conn->exec($insert_ach);
        echo "Inserted default achievements.\n";
    }

    // 3. Create partner_earned_achievements
    $conn->exec("
        CREATE TABLE IF NOT EXISTS partner_earned_achievements (
            id INT AUTO_INCREMENT PRIMARY KEY,
            partner_id INT NOT NULL,
            achievement_id INT NOT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (partner_id) REFERENCES partners(id) ON DELETE CASCADE,
            FOREIGN KEY (achievement_id) REFERENCES partner_achievements(id) ON DELETE CASCADE,
            UNIQUE KEY unique_earned (partner_id, achievement_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
    ");
    echo "Created partner_earned_achievements table.\n";

    $conn->commit();
    echo "Migration completed successfully!\n";

} catch (PDOException $e) {
    $conn->rollBack();
    die("Migration failed: " . $e->getMessage() . "\n");
}
