<?php
require_once __DIR__ . '/Super admin/config/database.php';
$database = new Database();
$conn = $database->getConnection();

if ($conn) {
    try {
        // Alter assignments table
        $conn->exec("ALTER TABLE assignments 
            ADD COLUMN school_id INT AFTER id,
            ADD COLUMN chapter_id INT NULL AFTER subject_id,
            ADD COLUMN type VARCHAR(50) DEFAULT 'Homework',
            ADD COLUMN status VARCHAR(20) DEFAULT 'Draft',
            ADD COLUMN total_marks INT DEFAULT 0,
            ADD COLUMN passing_marks INT DEFAULT 0,
            ADD COLUMN file_path VARCHAR(255) NULL,
            ADD COLUMN created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        ");
        echo "Successfully altered assignments table.\n";
    } catch (PDOException $e) {
        if (strpos($e->getMessage(), 'Duplicate column name') !== false) {
            echo "Columns already exist in assignments table.\n";
        } else {
            echo "Error altering assignments: " . $e->getMessage() . "\n";
        }
    }

    try {
        // Create assignment_submissions table
        $conn->exec("CREATE TABLE IF NOT EXISTS assignment_submissions (
            id INT AUTO_INCREMENT PRIMARY KEY,
            assignment_id INT NOT NULL,
            student_id INT NOT NULL,
            file_path VARCHAR(255) NULL,
            student_notes TEXT NULL,
            marks_obtained INT NULL,
            teacher_feedback TEXT NULL,
            status VARCHAR(50) DEFAULT 'Submitted',
            submitted_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (assignment_id) REFERENCES assignments(id) ON DELETE CASCADE,
            FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE
        )");
        echo "Successfully created assignment_submissions table.\n";
    } catch (PDOException $e) {
        echo "Error creating assignment_submissions: " . $e->getMessage() . "\n";
    }
}
