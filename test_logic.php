<?php
require 'Super admin/config/database.php';
$db = new Database();
$conn = $db->getConnection();

$std_id = 1;
$post_date = date('Y-m-d');
$status = 'Present';

// Insert/Update Present
$stmt = $conn->prepare("INSERT INTO attendance_students (student_id, attendance_date, status) VALUES (:std_id, :dt, :status) ON DUPLICATE KEY UPDATE status = :status_update");
$stmt->execute([':std_id' => $std_id, ':dt' => $post_date, ':status' => $status, ':status_update' => $status]);

// Now simulate the NEXT request where user sets it to Absent
$status = 'Absent';

// 1. Fetch existing (which is now Present)
$stmt = $conn->prepare("SELECT id, status FROM attendance_students WHERE student_id = :std_id AND attendance_date = :dt");
$stmt->execute([':std_id' => $std_id, ':dt' => $post_date]);
$existing = $stmt->fetch(PDO::FETCH_ASSOC);

echo "Existing status: " . ($existing ? $existing['status'] : 'None') . "\n";

// 2. Insert/Update to Absent
$stmt = $conn->prepare("INSERT INTO attendance_students (student_id, attendance_date, status) VALUES (:std_id, :dt, :status) ON DUPLICATE KEY UPDATE status = :status_update");
$stmt->execute([':std_id' => $std_id, ':dt' => $post_date, ':status' => $status, ':status_update' => $status]);

// 3. Logic check
$was_absent = false;
if (is_array($existing) && isset($existing['status']) && $existing['status'] === 'Absent') {
    $was_absent = true;
}

if ($status === 'Absent' && !$was_absent) {
    echo "EMAIL WOULD SEND!\n";
} else {
    echo "EMAIL WOULD NOT SEND. was_absent = " . ($was_absent ? 'true' : 'false') . "\n";
}
