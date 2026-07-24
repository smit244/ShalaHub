<?php
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Methods: GET, OPTIONS");
header("Access-Control-Max-Age: 3600");
header("Access-Control-Allow-Headers: Content-Type, Access-Control-Allow-Headers, Authorization, X-Requested-With");

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

require_once '../config/database.php';
require_once '../config/auth_middleware.php';
require_once '../helpers/ApiResponse.php';
require_once '../helpers/Validator.php';

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    ApiResponse::error("Method not allowed", [], 405);
}

$user = authenticate();
$db = clone (new Database())->getConnection();

$month = isset($_GET['month']) ? (int) $_GET['month'] : (int) date('m');
$year = isset($_GET['year']) ? (int) $_GET['year'] : (int) date('Y');
$class_id = isset($_GET['class_id']) ? (int) $_GET['class_id'] : null;

if (!$class_id) {
    ApiResponse::error("class_id parameter is required", [], 400);
}

try {
    $startDate = sprintf("%04d-%02d-01", $year, $month);
    $endDate = date("Y-m-t", strtotime($startDate));
    
    // Get all students for the class
    $stmt = $db->prepare("SELECT id, roll_no, first_name, last_name FROM students WHERE class_id = :class_id ORDER BY CAST(roll_no AS UNSIGNED) ASC");
    $stmt->execute(['class_id' => $class_id]);
    $students = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    $studentIds = array_column($students, 'id');
    
    $attendanceData = [];
    if (!empty($studentIds)) {
        $inQuery = implode(',', array_fill(0, count($studentIds), '?'));
        
        $attStmt = $db->prepare("SELECT student_id, attendance_date, status FROM attendance_students WHERE student_id IN ($inQuery) AND attendance_date >= ? AND attendance_date <= ?");
        
        $params = array_merge($studentIds, [$startDate, $endDate]);
        $attStmt->execute($params);
        
        $records = $attStmt->fetchAll(PDO::FETCH_ASSOC);
        
        foreach ($records as $row) {
            $attendanceData[$row['student_id']][$row['attendance_date']] = $row['status'];
        }
    }
    
    $result = [];
    foreach ($students as $student) {
        $student['attendance'] = isset($attendanceData[$student['id']]) ? $attendanceData[$student['id']] : [];
        
        // Calculate totals
        $present = 0;
        $absent = 0;
        $late = 0;
        
        foreach ($student['attendance'] as $status) {
            if (strtolower($status) === 'present') $present++;
            if (strtolower($status) === 'absent') $absent++;
            if (strtolower($status) === 'late') $late++;
        }
        
        $student['summary'] = [
            'present' => $present,
            'absent' => $absent,
            'late' => $late,
            'total_working_days' => count($student['attendance'])
        ];
        
        $result[] = $student;
    }

    ApiResponse::success("Monthly attendance retrieved", $result);
} catch (Exception $e) {
    ApiResponse::error("Database error: " . $e->getMessage(), [], 500);
}
?>
