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

// Authenticate user and check role
$user = authenticate();
if ($user['role'] !== 'super_admin') {
    ApiResponse::error("Unauthorized access", [], 403);
}

$database = new Database();
$db = $database->getConnection();

$stats = [
    "total_schools" => 0,
    "total_students" => 0,
    "total_teachers" => 0,
    "total_plans" => 0,
    "total_subscriptions" => 0,
    "total_revenue" => 0,
    "recent_schools" => [],
    "recent_subscriptions" => []
];

try {
    // 1. Total Schools
    $stmt = $db->query("SELECT COUNT(id) as total FROM schools");
    if ($stmt) $stats['total_schools'] = (int) $stmt->fetch(PDO::FETCH_ASSOC)['total'];

    // 2. Total Students
    $stmt = $db->query("SELECT COUNT(id) as total FROM students");
    if ($stmt) $stats['total_students'] = (int) $stmt->fetch(PDO::FETCH_ASSOC)['total'];

    // 3. Total Teachers
    $stmt = $db->query("SELECT COUNT(id) as total FROM teachers");
    if ($stmt) $stats['total_teachers'] = (int) $stmt->fetch(PDO::FETCH_ASSOC)['total'];

    // 4. Total Plans
    $stmt = $db->query("SELECT COUNT(id) as total FROM plans");
    if ($stmt) $stats['total_plans'] = (int) $stmt->fetch(PDO::FETCH_ASSOC)['total'];

    // 5. Total Subscriptions
    $stmt = $db->query("SELECT COUNT(id) as total FROM subscriptions");
    if ($stmt) $stats['total_subscriptions'] = (int) $stmt->fetch(PDO::FETCH_ASSOC)['total'];

    // 6. Total Revenue (if fee_payments exists and applies to super admin, or maybe subscription revenue?)
    // Assuming subscriptions table has an 'amount' column, or we can use fee_payments for total system revenue.
    // Let's wrap in a try-catch to avoid breaking if the table/column doesn't exist.
    try {
        $stmt = $db->query("SELECT SUM(amount) as total FROM fee_payments");
        if ($stmt) {
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            $stats['total_revenue'] = $row['total'] ? (float) $row['total'] : 0;
        }
    } catch (PDOException $e) {
        // Ignored if fee_payments doesn't exist
    }

    // 7. Recent Schools (Last 5)
    $stmt = $db->query("SELECT id, school_name, email, created_at FROM schools ORDER BY id DESC LIMIT 5");
    if ($stmt) {
        $stats['recent_schools'] = $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // 8. Recent Subscriptions (Last 5)
    $stmt = $db->query("SELECT sub.id, sub.status, s.school_name FROM subscriptions sub JOIN schools s ON sub.school_id = s.id ORDER BY sub.id DESC LIMIT 5");
    if ($stmt) {
        $stats['recent_subscriptions'] = $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    ApiResponse::success("Super Admin Dashboard stats retrieved successfully", $stats);

} catch (PDOException $e) {
    ApiResponse::error("Failed to fetch dashboard stats", [$e->getMessage()], 500);
}
?>
