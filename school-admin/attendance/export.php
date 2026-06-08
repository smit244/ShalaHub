<?php
require_once $_SERVER['DOCUMENT_ROOT'] . '/shalahub/includes/security.php';
require_once __DIR__ . '/../../Super admin/config/database.php';

$school_id = $_SESSION['school_id'] ?? 0;
if (!$school_id) exit('Unauthorized');

$type = $_GET['type'] ?? 'student';
$date = $_GET['date'] ?? date('Y-m-d');

$database = new Database();
$conn = $database->getConnection();

if (!$conn) exit('Database error');

header('Content-Type: text/csv');
header('Content-Disposition: attachment; filename="attendance_' . $type . '_' . $date . '.csv"');

$output = fopen('php://output', 'w');

if ($type === 'student') {
    fputcsv($output, ['Class Name', 'Total Enrolled', 'Present', 'Absent', 'Leave', 'Not Marked']);
    
    $query = "
        SELECT 
            c.class_name,
            COUNT(s.id) as total_students,
            SUM(CASE WHEN att.status = 'Present' THEN 1 ELSE 0 END) as present_count,
            SUM(CASE WHEN att.status = 'Absent' THEN 1 ELSE 0 END) as absent_count,
            SUM(CASE WHEN att.status = 'Leave' THEN 1 ELSE 0 END) as leave_count,
            SUM(CASE WHEN att.id IS NULL THEN 1 ELSE 0 END) as not_marked
        FROM classes c
        LEFT JOIN students s ON c.id = s.class_id AND s.school_id = :sid AND s.status = 'active'
        LEFT JOIN attendance_students att ON s.id = att.student_id AND att.attendance_date = :adate
        WHERE c.school_id = :sid2
        GROUP BY c.id, c.class_name
        ORDER BY c.class_name ASC
    ";
    
    $stmt = $conn->prepare($query);
    $stmt->execute([':sid' => $school_id, ':adate' => $date, ':sid2' => $school_id]);
    
    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        fputcsv($output, [
            $row['class_name'],
            $row['total_students'],
            $row['present_count'],
            $row['absent_count'],
            $row['leave_count'],
            $row['not_marked']
        ]);
    }
} else {
    fputcsv($output, ['Group', 'Total Teachers', 'Present', 'Absent', 'Leave', 'Not Marked']);
    
    $query = "
        SELECT 
            'Teachers' as group_name,
            COUNT(t.id) as total_teachers,
            SUM(CASE WHEN att.status = 'Present' THEN 1 ELSE 0 END) as present_count,
            SUM(CASE WHEN att.status = 'Absent' THEN 1 ELSE 0 END) as absent_count,
            SUM(CASE WHEN att.status = 'Leave' THEN 1 ELSE 0 END) as leave_count,
            SUM(CASE WHEN att.id IS NULL THEN 1 ELSE 0 END) as not_marked
        FROM teachers t
        LEFT JOIN attendance_teachers att ON t.id = att.teacher_id AND att.attendance_date = :adate
        WHERE t.school_id = :sid AND t.status = 'active'
    ";
    
    $stmt = $conn->prepare($query);
    $stmt->execute([':sid' => $school_id, ':adate' => $date]);
    
    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        fputcsv($output, [
            $row['group_name'],
            $row['total_teachers'],
            $row['present_count'],
            $row['absent_count'],
            $row['leave_count'],
            $row['not_marked']
        ]);
    }
}

fclose($output);
exit;
