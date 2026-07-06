<?php
require_once __DIR__ . '/../../Super admin/config/database.php';

$database = new Database();
$conn = $database->getConnection();

if (!$conn) {
    die("Database connection failed.\n");
}

echo "Starting Phase 6 Partner Calendar database migration...\n";

try {
    // 1. Partner Follow-ups Table
    $conn->exec("
        CREATE TABLE IF NOT EXISTS partner_follow_ups (
            id INT AUTO_INCREMENT PRIMARY KEY,
            partner_id INT NOT NULL,
            lead_id INT NOT NULL,
            
            follow_up_type ENUM('Phone Call', 'WhatsApp', 'Email', 'Google Meet', 'Zoom', 'Offline Visit', 'Presentation', 'Proposal Discussion', 'Renewal', 'Other') NOT NULL,
            scheduled_date DATE NOT NULL,
            scheduled_time TIME NOT NULL,
            duration_minutes INT DEFAULT 30,
            
            notes TEXT DEFAULT NULL,
            priority ENUM('Low', 'Medium', 'High', 'Urgent') DEFAULT 'Medium',
            
            status ENUM('Pending', 'Completed', 'Missed', 'Cancelled', 'Rescheduled') DEFAULT 'Pending',
            outcome TEXT DEFAULT NULL,
            
            reminder_sent TINYINT(1) DEFAULT 0,
            
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            
            FOREIGN KEY (partner_id) REFERENCES partners(id) ON DELETE CASCADE,
            FOREIGN KEY (lead_id) REFERENCES partner_leads(id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
    ");

    // 2. Partner Demos Table
    $conn->exec("
        CREATE TABLE IF NOT EXISTS partner_demos (
            id INT AUTO_INCREMENT PRIMARY KEY,
            partner_id INT NOT NULL,
            lead_id INT NOT NULL,
            
            scheduled_date DATE NOT NULL,
            scheduled_time TIME NOT NULL,
            
            presenter_name VARCHAR(150) DEFAULT NULL,
            meeting_link VARCHAR(255) DEFAULT NULL,
            is_offline TINYINT(1) DEFAULT 0,
            
            agenda TEXT DEFAULT NULL,
            expected_modules TEXT DEFAULT NULL,
            demo_notes TEXT DEFAULT NULL,
            recording_url VARCHAR(255) DEFAULT NULL,
            
            status ENUM('Pending', 'Completed', 'Cancelled') DEFAULT 'Pending',
            result ENUM('Interested', 'Need More Time', 'Follow-up Required', 'Proposal Required', 'Rejected', 'Converted') DEFAULT NULL,
            feedback TEXT DEFAULT NULL,
            
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            
            FOREIGN KEY (partner_id) REFERENCES partners(id) ON DELETE CASCADE,
            FOREIGN KEY (lead_id) REFERENCES partner_leads(id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
    ");

    echo "Migration completed successfully! Created Calendar/Follow-up tables.\n";

} catch (PDOException $e) {
    die("Migration failed: " . $e->getMessage() . "\n");
}
