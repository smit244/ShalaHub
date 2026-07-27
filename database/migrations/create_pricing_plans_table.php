<?php
require_once __DIR__ . '/../../api/config/database.php';

$database = new Database();
$conn = $database->getConnection();

if ($conn) {
    try {
        $sql = "CREATE TABLE IF NOT EXISTS pricing_plans (
            id VARCHAR(50) PRIMARY KEY,
            name VARCHAR(100) NOT NULL,
            tagline VARCHAR(255) NOT NULL,
            price_monthly INT NOT NULL,
            price_yearly INT NOT NULL,
            popular BOOLEAN DEFAULT FALSE,
            features TEXT NOT NULL,
            cta_text VARCHAR(100) NOT NULL,
            active BOOLEAN DEFAULT TRUE,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        )";
        $conn->exec($sql);
        echo "Pricing plans table created successfully!\n";
        
        // Insert some dummy data if empty
        $check = $conn->query("SELECT COUNT(*) FROM pricing_plans");
        if ($check->fetchColumn() == 0) {
            $insert = "INSERT INTO pricing_plans (id, name, tagline, price_monthly, price_yearly, popular, features, cta_text) VALUES 
            ('p1', 'Basic', 'For small schools', 49, 39, 0, '[\"Up to 500 Active Students\", \"Basic Attendance System\"]', 'Start Basic'),
            ('p2', 'Professional', 'For growing schools', 129, 99, 1, '[\"Up to 2,500 Active Students\", \"Smart Attendance System\", \"Library Management\"]', 'Get Started Now'),
            ('p3', 'Enterprise', 'For large groups', 299, 249, 0, '[\"Unlimited Students\", \"All Features\", \"Dedicated Support\"]', 'Contact Sales')";
            $conn->exec($insert);
            echo "Dummy pricing plans inserted!\n";
        }
    } catch (PDOException $e) {
        echo "Error: " . $e->getMessage();
    }
}
