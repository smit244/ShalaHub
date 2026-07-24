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
$db = clone (new Database())->getConnection();

if ($user['role'] !== 'admin' && $user['role'] !== 'school_admin' && $user['role'] !== 'office_executive' && $user['role'] !== 'super_admin') {
    ApiResponse::error("Unauthorized access", [], 403);
}

$teacher_id = isset($_GET['teacher_id']) ? (int) $_GET['teacher_id'] : null;

if (!$teacher_id) {
    ApiResponse::error("teacher_id parameter is required", [], 400);
}

$month = isset($_GET['month']) ? (int) $_GET['month'] : (int) date('m');
$year = isset($_GET['year']) ? (int) $_GET['year'] : (int) date('Y');

try {
    $startDate = sprintf("%04d-%02d-01", $year, $month);
    $endDate = date("Y-m-t", strtotime($startDate));

    $stmt = $db->prepare("SELECT attendance_date, status FROM attendance_teachers WHERE teacher_id = :teacher_id AND attendance_date >= :start_date AND attendance_date <= :end_date ORDER BY attendance_date ASC");
    $stmt->execute([
        ':teacher_id' => $teacher_id,
        ':start_date' => $startDate,
        ':end_date' => $endDate
    ]);
    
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

    ApiResponse::success("Teacher attendance report retrieved", [
        "summary" => $summary,
        "records" => $records
    ]);
} catch (Exception $e) {
    ApiResponse::error("Database error: " . $e->getMessage(), [], 500);
}
?>
