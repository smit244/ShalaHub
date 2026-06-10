<?php
require_once __DIR__ . '/Super admin/config/database.php';

try {
    $database = new Database();
    $conn = $database->getConnection();

    if ($conn) {
        // 1. Add columns to schools table
        $columnsToAdd = [
            'custom_domain' => 'VARCHAR(255) NULL',
            'theme_color' => 'VARCHAR(50) NULL',
            'trial_ends_at' => 'DATE NULL'
        ];

        foreach ($columnsToAdd as $column => $definition) {
            try {
                // Check if column exists
                $stmt = $conn->query("SHOW COLUMNS FROM schools LIKE '$column'");
                if ($stmt->rowCount() == 0) {
                    $conn->exec("ALTER TABLE schools ADD COLUMN $column $definition");
                    echo "Added column '$column' to 'schools' table.<br>\n";
                } else {
                    echo "Column '$column' already exists in 'schools' table.<br>\n";
                }
            } catch (PDOException $e) {
                echo "Error adding column '$column': " . $e->getMessage() . "<br>\n";
            }
        }

        // 2. Create school_invoices table
        try {
            $sql = "CREATE TABLE IF NOT EXISTS school_invoices (
                id INT AUTO_INCREMENT PRIMARY KEY,
                school_id INT NOT NULL,
                subscription_id INT NULL,
                amount DECIMAL(10,2) NOT NULL,
                status ENUM('paid','unpaid','overdue','cancelled') DEFAULT 'unpaid',
                payment_date DATE NULL,
                due_date DATE NULL,
                invoice_number VARCHAR(100) NULL,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
            )";
            $conn->exec($sql);
            echo "Table 'school_invoices' checked/created successfully.<br>\n";
        } catch (PDOException $e) {
            echo "Error creating 'school_invoices' table: " . $e->getMessage() . "<br>\n";
        }

        echo "<h2>SaaS Schema Migration Completed Successfully!</h2>";
    } else {
        echo "Database connection failed.";
    }
} catch (Exception $e) {
    echo "Fatal Error: " . $e->getMessage();
}
?>
