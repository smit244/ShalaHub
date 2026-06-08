<?php
require 'Super admin/config/database.php';
$db = new Database();
$conn = $db->getConnection();

try {
    // 1. Income Categories
    $conn->exec("CREATE TABLE IF NOT EXISTS `income_categories` (
        `id` int(11) NOT NULL AUTO_INCREMENT,
        `school_id` int(11) NOT NULL,
        `name` varchar(100) NOT NULL,
        `description` text,
        `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (`id`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

    // Seed default income categories
    $conn->exec("INSERT INTO `income_categories` (`school_id`, `name`) SELECT 1, 'Student Fees' FROM DUAL WHERE NOT EXISTS (SELECT * FROM `income_categories` WHERE `name`='Student Fees' AND `school_id`=1)");
    $conn->exec("INSERT INTO `income_categories` (`school_id`, `name`) SELECT 1, 'Admission Fees' FROM DUAL WHERE NOT EXISTS (SELECT * FROM `income_categories` WHERE `name`='Admission Fees' AND `school_id`=1)");
    $conn->exec("INSERT INTO `income_categories` (`school_id`, `name`) SELECT 1, 'Transport Fees' FROM DUAL WHERE NOT EXISTS (SELECT * FROM `income_categories` WHERE `name`='Transport Fees' AND `school_id`=1)");
    $conn->exec("INSERT INTO `income_categories` (`school_id`, `name`) SELECT 1, 'Library Fees' FROM DUAL WHERE NOT EXISTS (SELECT * FROM `income_categories` WHERE `name`='Library Fees' AND `school_id`=1)");
    $conn->exec("INSERT INTO `income_categories` (`school_id`, `name`) SELECT 1, 'Exam Fees' FROM DUAL WHERE NOT EXISTS (SELECT * FROM `income_categories` WHERE `name`='Exam Fees' AND `school_id`=1)");
    $conn->exec("INSERT INTO `income_categories` (`school_id`, `name`) SELECT 1, 'Donations' FROM DUAL WHERE NOT EXISTS (SELECT * FROM `income_categories` WHERE `name`='Donations' AND `school_id`=1)");
    $conn->exec("INSERT INTO `income_categories` (`school_id`, `name`) SELECT 1, 'Other Income' FROM DUAL WHERE NOT EXISTS (SELECT * FROM `income_categories` WHERE `name`='Other Income' AND `school_id`=1)");


    // 2. Expense Categories
    $conn->exec("CREATE TABLE IF NOT EXISTS `expense_categories` (
        `id` int(11) NOT NULL AUTO_INCREMENT,
        `school_id` int(11) NOT NULL,
        `name` varchar(100) NOT NULL,
        `description` text,
        `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (`id`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

    // Seed default expense categories
    $conn->exec("INSERT INTO `expense_categories` (`school_id`, `name`) SELECT 1, 'Electricity Bill' FROM DUAL WHERE NOT EXISTS (SELECT * FROM `expense_categories` WHERE `name`='Electricity Bill' AND `school_id`=1)");
    $conn->exec("INSERT INTO `expense_categories` (`school_id`, `name`) SELECT 1, 'Water Bill' FROM DUAL WHERE NOT EXISTS (SELECT * FROM `expense_categories` WHERE `name`='Water Bill' AND `school_id`=1)");
    $conn->exec("INSERT INTO `expense_categories` (`school_id`, `name`) SELECT 1, 'Internet Bill' FROM DUAL WHERE NOT EXISTS (SELECT * FROM `expense_categories` WHERE `name`='Internet Bill' AND `school_id`=1)");
    $conn->exec("INSERT INTO `expense_categories` (`school_id`, `name`) SELECT 1, 'Stationery' FROM DUAL WHERE NOT EXISTS (SELECT * FROM `expense_categories` WHERE `name`='Stationery' AND `school_id`=1)");
    $conn->exec("INSERT INTO `expense_categories` (`school_id`, `name`) SELECT 1, 'Maintenance' FROM DUAL WHERE NOT EXISTS (SELECT * FROM `expense_categories` WHERE `name`='Maintenance' AND `school_id`=1)");
    $conn->exec("INSERT INTO `expense_categories` (`school_id`, `name`) SELECT 1, 'Event Expenses' FROM DUAL WHERE NOT EXISTS (SELECT * FROM `expense_categories` WHERE `name`='Event Expenses' AND `school_id`=1)");
    $conn->exec("INSERT INTO `expense_categories` (`school_id`, `name`) SELECT 1, 'Transport Expenses' FROM DUAL WHERE NOT EXISTS (SELECT * FROM `expense_categories` WHERE `name`='Transport Expenses' AND `school_id`=1)");
    $conn->exec("INSERT INTO `expense_categories` (`school_id`, `name`) SELECT 1, 'Furniture Purchase' FROM DUAL WHERE NOT EXISTS (SELECT * FROM `expense_categories` WHERE `name`='Furniture Purchase' AND `school_id`=1)");
    $conn->exec("INSERT INTO `expense_categories` (`school_id`, `name`) SELECT 1, 'Software Expenses' FROM DUAL WHERE NOT EXISTS (SELECT * FROM `expense_categories` WHERE `name`='Software Expenses' AND `school_id`=1)");
    $conn->exec("INSERT INTO `expense_categories` (`school_id`, `name`) SELECT 1, 'Miscellaneous' FROM DUAL WHERE NOT EXISTS (SELECT * FROM `expense_categories` WHERE `name`='Miscellaneous' AND `school_id`=1)");

    // 3. Income Transactions
    $conn->exec("CREATE TABLE IF NOT EXISTS `income_transactions` (
        `id` int(11) NOT NULL AUTO_INCREMENT,
        `school_id` int(11) NOT NULL,
        `category_id` int(11) NOT NULL,
        `amount` decimal(10,2) NOT NULL,
        `date` date NOT NULL,
        `title` varchar(255) NOT NULL,
        `description` text,
        `receipt_file` varchar(255) DEFAULT NULL,
        `reference_no` varchar(100) DEFAULT NULL,
        `created_by` int(11) NOT NULL,
        `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (`id`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

    // 4. Expense Transactions
    $conn->exec("CREATE TABLE IF NOT EXISTS `expense_transactions` (
        `id` int(11) NOT NULL AUTO_INCREMENT,
        `school_id` int(11) NOT NULL,
        `category_id` int(11) NOT NULL,
        `amount` decimal(10,2) NOT NULL,
        `date` date NOT NULL,
        `title` varchar(255) NOT NULL,
        `description` text,
        `bill_file` varchar(255) DEFAULT NULL,
        `payment_method` varchar(50) DEFAULT NULL,
        `status` enum('pending','approved') DEFAULT 'approved',
        `created_by` int(11) NOT NULL,
        `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (`id`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

    // 5. Salary Payments
    $conn->exec("CREATE TABLE IF NOT EXISTS `salary_payments` (
        `id` int(11) NOT NULL AUTO_INCREMENT,
        `school_id` int(11) NOT NULL,
        `employee_user_id` int(11) NOT NULL,
        `month` int(2) NOT NULL,
        `year` int(4) NOT NULL,
        `basic_salary` decimal(10,2) NOT NULL,
        `allowances` decimal(10,2) DEFAULT 0.00,
        `deductions` decimal(10,2) DEFAULT 0.00,
        `bonus` decimal(10,2) DEFAULT 0.00,
        `net_salary` decimal(10,2) NOT NULL,
        `payment_date` date NOT NULL,
        `payment_method` varchar(50) DEFAULT 'Bank Transfer',
        `status` enum('pending','paid') DEFAULT 'paid',
        `created_by` int(11) NOT NULL,
        `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (`id`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

    // 6. Transaction Logs
    $conn->exec("CREATE TABLE IF NOT EXISTS `transaction_logs` (
        `id` int(11) NOT NULL AUTO_INCREMENT,
        `school_id` int(11) NOT NULL,
        `user_id` int(11) NOT NULL,
        `action` varchar(50) NOT NULL,
        `details` text,
        `ip_address` varchar(45) DEFAULT NULL,
        `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (`id`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

    echo "Finance tables created successfully.\n";

} catch (PDOException $e) {
    echo "Error creating tables: " . $e->getMessage() . "\n";
}
