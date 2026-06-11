<?php
require_once __DIR__ . '/../../Super admin/config/database.php';
$db = new Database();
$conn = $db->getConnection();
try {
    // Delete duplicate attendance records, keeping the latest one
    $conn->exec("
        DELETE t1 FROM attendance_students t1
        INNER JOIN attendance_students t2 
        WHERE t1.id < t2.id 
        AND t1.student_id = t2.student_id 
        AND t1.attendance_date = t2.attendance_date
    ");
    
    // Add unique constraint
    $conn->exec("ALTER TABLE attendance_students ADD UNIQUE INDEX unique_student_date (student_id, attendance_date)");
    echo "Removed duplicates and added unique constraint.\n";
} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
}
