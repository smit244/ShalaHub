<?php
require 'C:\xampp\htdocs\shalahub\Super admin\config\database.php';
$db = new Database();
$conn = $db->getConnection();

try {
    // 1. leave_types
    $conn->exec("CREATE TABLE IF NOT EXISTS leave_types (
        id INT AUTO_INCREMENT PRIMARY KEY,
        school_id INT NOT NULL,
        name VARCHAR(100) NOT NULL,
        default_days INT DEFAULT 0,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )");
    
    // 2. leave_requests
    $conn->exec("CREATE TABLE IF NOT EXISTS leave_requests (
        id INT AUTO_INCREMENT PRIMARY KEY,
        school_id INT NOT NULL,
        user_id INT NOT NULL,
        leave_type_id INT NOT NULL,
        start_date DATE NOT NULL,
        end_date DATE NOT NULL,
        reason TEXT,
        status ENUM('pending', 'approved', 'rejected') DEFAULT 'pending',
        action_by INT NULL,
        action_reason TEXT,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        FOREIGN KEY (leave_type_id) REFERENCES leave_types(id) ON DELETE CASCADE
    )");

    // 3. employee_payroll_details
    $conn->exec("CREATE TABLE IF NOT EXISTS employee_payroll_details (
        id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT NOT NULL,
        school_id INT NOT NULL,
        basic_salary DECIMAL(10,2) DEFAULT 0.00,
        pf_number VARCHAR(50) NULL,
        esic_number VARCHAR(50) NULL,
        uan_number VARCHAR(50) NULL,
        bank_name VARCHAR(100) NULL,
        account_number VARCHAR(100) NULL,
        ifsc_code VARCHAR(20) NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        UNIQUE KEY unique_user (user_id)
    )");

    // 4. employee_attendance
    $conn->exec("CREATE TABLE IF NOT EXISTS employee_attendance (
        id INT AUTO_INCREMENT PRIMARY KEY,
        school_id INT NOT NULL,
        user_id INT NOT NULL,
        attendance_date DATE NOT NULL,
        status ENUM('present', 'absent', 'half_day', 'leave') NOT NULL,
        remarks VARCHAR(255) NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        UNIQUE KEY unique_attendance (user_id, attendance_date)
    )");

    // 5. Alter salary_payments
    try {
        $conn->exec("ALTER TABLE salary_payments ADD COLUMN pf_deduction DECIMAL(10,2) DEFAULT 0.00 AFTER deductions");
        $conn->exec("ALTER TABLE salary_payments ADD COLUMN esic_deduction DECIMAL(10,2) DEFAULT 0.00 AFTER pf_deduction");
        $conn->exec("ALTER TABLE salary_payments ADD COLUMN tax_deduction DECIMAL(10,2) DEFAULT 0.00 AFTER esic_deduction");
        $conn->exec("ALTER TABLE salary_payments ADD COLUMN unpaid_leave_deduction DECIMAL(10,2) DEFAULT 0.00 AFTER tax_deduction");
    } catch(PDOException $e) {
        // Columns might already exist, ignore errors on ALTER ADD COLUMN
    }

    echo "Database setup for HR & Payroll complete.\n";

} catch (PDOException $e) {
    echo "Error setting up database: " . $e->getMessage() . "\n";
}
?>
