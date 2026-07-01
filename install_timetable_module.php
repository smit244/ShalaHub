<?php
require 'Super admin/config/database.php';

$db = new Database();
$conn = $db->getConnection();

try {
    $conn->beginTransaction();

    // 1. Create timetable_settings table
    $conn->exec("
        CREATE TABLE IF NOT EXISTS `timetable_settings` (
            `id` INT AUTO_INCREMENT PRIMARY KEY,
            `school_id` INT NOT NULL,
            `academic_year_id` INT DEFAULT NULL,
            `start_time` TIME NOT NULL DEFAULT '08:00:00',
            `end_time` TIME NOT NULL DEFAULT '14:00:00',
            `lecture_duration_mins` INT NOT NULL DEFAULT 45,
            `recess_start_time` TIME DEFAULT NULL,
            `recess_end_time` TIME DEFAULT NULL,
            `lunch_start_time` TIME DEFAULT NULL,
            `lunch_end_time` TIME DEFAULT NULL,
            `assembly_time_mins` INT DEFAULT 0,
            `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            UNIQUE KEY `unique_school_setting` (`school_id`, `academic_year_id`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
    ");

    // 2. Create rooms table
    $conn->exec("
        CREATE TABLE IF NOT EXISTS `rooms` (
            `id` INT AUTO_INCREMENT PRIMARY KEY,
            `school_id` INT NOT NULL,
            `room_number` VARCHAR(50) NOT NULL,
            `capacity` INT DEFAULT 40,
            `is_lab` TINYINT(1) DEFAULT 0,
            `lab_type` VARCHAR(100) DEFAULT NULL,
            `status` ENUM('active','inactive') DEFAULT 'active'
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
    ");

    // 3. Create teacher_availability table
    $conn->exec("
        CREATE TABLE IF NOT EXISTS `teacher_availability` (
            `id` INT AUTO_INCREMENT PRIMARY KEY,
            `teacher_id` INT NOT NULL,
            `day_of_week` ENUM('Monday','Tuesday','Wednesday','Thursday','Friday','Saturday','Sunday') NOT NULL,
            `unavailable_start_time` TIME DEFAULT NULL,
            `unavailable_end_time` TIME DEFAULT NULL,
            `is_full_day_unavailable` TINYINT(1) DEFAULT 0
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
    ");

    // 4. Modify subjects table
    $subjectColumns = [
        "weekly_lectures INT DEFAULT 5",
        "is_practical TINYINT(1) DEFAULT 0",
        "required_lab_type VARCHAR(100) DEFAULT NULL",
        "prefer_consecutive TINYINT(1) DEFAULT 0",
        "is_difficult TINYINT(1) DEFAULT 0"
    ];
    foreach ($subjectColumns as $colDef) {
        $colName = explode(" ", $colDef)[0];
        try {
            $conn->exec("ALTER TABLE `subjects` ADD COLUMN $colDef");
        } catch (PDOException $e) {
            if ($e->getCode() !== '42S21') { // 42S21 is column already exists
                throw $e;
            }
        }
    }

    // 5. Modify teachers table
    $teacherColumns = [
        "max_daily_lectures INT DEFAULT 6",
        "max_weekly_lectures INT DEFAULT 30",
        "can_take_consecutive TINYINT(1) DEFAULT 1",
        "is_lab_teacher TINYINT(1) DEFAULT 0"
    ];
    foreach ($teacherColumns as $colDef) {
        $colName = explode(" ", $colDef)[0];
        try {
            $conn->exec("ALTER TABLE `teachers` ADD COLUMN $colDef");
        } catch (PDOException $e) {
            if ($e->getCode() !== '42S21') {
                throw $e;
            }
        }
    }

    // 6. Modify classes table
    $classesColumns = [
        "shift ENUM('Morning','Evening','General') DEFAULT 'General'",
        "default_room_id INT DEFAULT NULL"
    ];
    foreach ($classesColumns as $colDef) {
        $colName = explode(" ", $colDef)[0];
        try {
            $conn->exec("ALTER TABLE `classes` ADD COLUMN $colDef");
        } catch (PDOException $e) {
            if ($e->getCode() !== '42S21') {
                throw $e;
            }
        }
    }

    // 7. Modify timetable table
    $timetableColumns = [
        "room_id INT DEFAULT NULL",
        "is_practical TINYINT(1) DEFAULT 0",
        "is_substitute TINYINT(1) DEFAULT 0"
    ];
    foreach ($timetableColumns as $colDef) {
        $colName = explode(" ", $colDef)[0];
        try {
            $conn->exec("ALTER TABLE `timetable` ADD COLUMN $colDef");
        } catch (PDOException $e) {
            if ($e->getCode() !== '42S21') {
                throw $e;
            }
        }
    }

    echo "Timetable Module Installation Successful!\n";
} catch (PDOException $e) {
    if ($conn->inTransaction()) {
        $conn->rollBack();
    }
    echo "Installation Failed: " . $e->getMessage() . "\n";
}
