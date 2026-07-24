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
require_once '../helpers/ErrorHandler.php';

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    ApiResponse::error("Method not allowed", [], 405);
}

// Authenticate user
$user = authenticate();

$database = new Database();
$db = $database->getConnection();

$today = date('Y-m-d');

$stats = [
    "total_students" => 0,
    "total_teachers" => 0,
    "todays_attendance" => 0,
    "pending_fees" => 0,
    "upcoming_exams" => 0,
    "todays_homework" => 0,
    "recent_notifications" => []
];

try {
    // 1. Total Students
    $stmt = $db->query("SELECT COUNT(id) as total FROM users WHERE role = 'student'");
    if ($stmt) $stats['total_students'] = (int) $stmt->fetch(PDO::FETCH_ASSOC)['total'];

    // 2. Total Teachers
    $stmt = $db->query("SELECT COUNT(id) as total FROM users WHERE role = 'teacher'");
    if ($stmt) $stats['total_teachers'] = (int) $stmt->fetch(PDO::FETCH_ASSOC)['total'];

    // 3. Today's Attendance (Total marked today)
    $stmt = $db->prepare("SELECT COUNT(id) as total FROM attendance WHERE date = :today AND status = 'present'");
    $stmt->bindParam(':today', $today);
    $stmt->execute();
    $stats['todays_attendance'] = (int) $stmt->fetch(PDO::FETCH_ASSOC)['total'];

    // 4. Pending Fees (Sum of pending amounts)
    $stmt = $db->query("SELECT SUM(amount_pending) as total FROM fees WHERE status != 'paid'");
    if ($stmt) {
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        $stats['pending_fees'] = $row['total'] ? (float) $row['total'] : 0;
    }

    // 5. Upcoming Exams (Count of exams where date >= today)
    $stmt = $db->prepare("SELECT COUNT(id) as total FROM exams WHERE date >= :today");
    $stmt->bindParam(':today', $today);
    $stmt->execute();
    $stats['upcoming_exams'] = (int) $stmt->fetch(PDO::FETCH_ASSOC)['total'];

    // 6. Today's Homework (Count of homework assigned today)
    $stmt = $db->prepare("SELECT COUNT(id) as total FROM homework WHERE date_assigned = :today");
    $stmt->bindParam(':today', $today);
    $stmt->execute();
    $stats['todays_homework'] = (int) $stmt->fetch(PDO::FETCH_ASSOC)['total'];

    // 7. Recent Notifications (Last 5)
    $stmt = $db->query("SELECT id, title, created_at FROM notifications ORDER BY created_at DESC LIMIT 5");
    if ($stmt) {
        $stats['recent_notifications'] = $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    ApiResponse::success("Dashboard stats retrieved successfully", $stats);

} catch (PDOException $e) {
    // Log exception in a real scenario
    ApiResponse::error("Failed to fetch dashboard stats", [$e->getMessage()], 500);
}
?>
