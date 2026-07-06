<?php
require_once __DIR__ . '/../../Super admin/config/database.php';

$database = new Database();
$conn = $database->getConnection();

if (!$conn) {
    die("Database connection failed.\n");
}

echo "Starting Phase 5 Partner CRM database migration...\n";

try {
    // 1. Partner Leads Table
    $conn->exec("
        CREATE TABLE IF NOT EXISTS partner_leads (
            id INT AUTO_INCREMENT PRIMARY KEY,
            partner_id INT NOT NULL,
            
            -- Basic Info
            school_name VARCHAR(255) NOT NULL,
            school_code VARCHAR(50) DEFAULT NULL,
            principal_name VARCHAR(100) DEFAULT NULL,
            contact_person VARCHAR(100) DEFAULT NULL,
            designation VARCHAR(100) DEFAULT NULL,
            
            -- Contact Info
            mobile VARCHAR(20) NOT NULL,
            alt_mobile VARCHAR(20) DEFAULT NULL,
            whatsapp VARCHAR(20) DEFAULT NULL,
            email VARCHAR(150) DEFAULT NULL,
            website VARCHAR(255) DEFAULT NULL,
            
            -- Address
            country VARCHAR(100) DEFAULT NULL,
            state VARCHAR(100) DEFAULT NULL,
            city VARCHAR(100) DEFAULT NULL,
            address TEXT DEFAULT NULL,
            pincode VARCHAR(20) DEFAULT NULL,
            latitude DECIMAL(10, 8) DEFAULT NULL,
            longitude DECIMAL(11, 8) DEFAULT NULL,
            
            -- School Details
            school_type VARCHAR(50) DEFAULT NULL,
            student_strength INT DEFAULT NULL,
            teacher_count INT DEFAULT NULL,
            office_staff_count INT DEFAULT NULL,
            branches INT DEFAULT 1,
            current_erp VARCHAR(150) DEFAULT NULL,
            pain_points TEXT DEFAULT NULL,
            interested_modules TEXT DEFAULT NULL,
            expected_budget DECIMAL(10, 2) DEFAULT NULL,
            expected_closing_date DATE DEFAULT NULL,
            
            -- CRM Data
            source ENUM('Facebook', 'Instagram', 'Google', 'Website', 'Referral', 'Walk-In', 'Campaign', 'Cold Call', 'Exhibition', 'WhatsApp', 'Email', 'Other') DEFAULT 'Other',
            priority ENUM('Low', 'Medium', 'High', 'Urgent') DEFAULT 'Medium',
            status ENUM('New', 'Contacted', 'Interested', 'Demo Scheduled', 'Demo Completed', 'Proposal Sent', 'Negotiation', 'Waiting', 'Won', 'Lost', 'Inactive') DEFAULT 'New',
            
            -- Tracking
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            deleted_at TIMESTAMP NULL DEFAULT NULL,
            
            FOREIGN KEY (partner_id) REFERENCES partners(id) ON DELETE RESTRICT
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
    ");

    // 2. Partner Lead Timeline (Activity Logs)
    $conn->exec("
        CREATE TABLE IF NOT EXISTS partner_lead_timeline (
            id INT AUTO_INCREMENT PRIMARY KEY,
            lead_id INT NOT NULL,
            activity_type ENUM('Created', 'Call', 'Meeting', 'WhatsApp', 'Email', 'Visit', 'Proposal', 'Demo', 'Status Changed', 'Note') NOT NULL,
            description TEXT NOT NULL,
            created_by INT NOT NULL, -- The user_id of the person making the change (could be super admin or partner)
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (lead_id) REFERENCES partner_leads(id) ON DELETE CASCADE,
            FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
    ");

    echo "Migration completed successfully! Created CRM tables.\n";

} catch (PDOException $e) {
    die("Migration failed: " . $e->getMessage() . "\n");
}
