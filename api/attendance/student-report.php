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

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    ApiResponse::error("Method not allowed", [], 405);
}

$user = authenticate();
$db = (new Database())->getConnection();

$student_id = isset($_GET['student_id']) ? (int) $_GET['student_id'] : null;

if ($user['role'] === 'student') {
    // Determine student ID from email
    $stmt = $db->prepare("SELECT id FROM students WHERE email = :email LIMIT 1");
    $stmt->execute(['email' => $user['email']]);
    $student_id = $stmt->fetchColumn();
} elseif (!$student_id) {
    ApiResponse::error("student_id parameter is required", [], 400);
}

$month = isset($_GET['month']) ? (int) $_GET['month'] : null;
$year = isset($_GET['year']) ? (int) $_GET['year'] : (int) date('Y');

try {
    $where = "student_id = :student_id";
    $params = [':student_id' => $student_id];
    
    if ($month) {
        $startDate = sprintf("%04d-%02d-01", $year, $month);
        $endDate = date("Y-m-t", strtotime($startDate));
        $where .= " AND attendance_date >= :start_date AND attendance_date <= :end_date";
        $params[':start_date'] = $startDate;
        $params[':end_date'] = $endDate;
    } else {
        // Just for the year
        $startDate = sprintf("%04d-01-01", $year);
        $endDate = sprintf("%04d-12-31", $year);
        $where .= " AND attendance_date >= :start_date AND attendance_date <= :end_date";
        $params[':start_date'] = $startDate;
        $params[':end_date'] = $endDate;
    }

    $stmt = $db->prepare("SELECT attendance_date, status FROM attendance_students WHERE $where ORDER BY attendance_date ASC");
    $stmt->execute($params);
    $records = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $present = 0;
    $absent = 0;
    $late = 0;
    
    foreach ($records as $row) {
        if (strtolower($row['status']) === 'present') $present++;
        if (strtolower($row['status']) === 'absent') $absent++;
        if (strtolower($row['status']) === 'late') $late++;
    }
    
    $totalDays = count($records);
    $percentage = $totalDays > 0 ? round(($present / $totalDays) * 100, 2) : 0;

    $summary = [
        "total_days" => $totalDays,
        "present" => $present,
        "absent" => $absent,
        "late" => $late,
        "percentage" => $percentage
    ];

    ApiResponse::success("Student attendance report retrieved", [
        "summary" => $summary,
        "records" => $records
    ]);
} catch (Exception $e) {
    ApiResponse::error("Database error: " . $e->getMessage(), [], 500);
}
?>
