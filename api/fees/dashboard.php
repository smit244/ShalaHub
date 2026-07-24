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
if ($user['role'] !== 'admin' && $user['role'] !== 'school_admin' && $user['role'] !== 'accountant' && $user['role'] !== 'super_admin') {
    ApiResponse::error("Unauthorized access", [], 403);
}

$db = (new Database())->getConnection();

try {
    $stats = [
        "total_collected_today" => 0,
        "total_collected_month" => 0,
        "total_pending" => 0,
        "recent_transactions" => []
    ];
    
    $today = date('Y-m-d');
    $month = date('Y-m');
    
    // Today
    $stmt = $db->query("SELECT SUM(amount_paid) as total FROM fee_collections WHERE DATE(collection_date) = '$today'");
    if ($stmt) $stats['total_collected_today'] = (float) $stmt->fetchColumn() ?: 0;
    
    // Month
    $stmt = $db->query("SELECT SUM(amount_paid) as total FROM fee_collections WHERE DATE_FORMAT(collection_date, '%Y-%m') = '$month'");
    if ($stmt) $stats['total_collected_month'] = (float) $stmt->fetchColumn() ?: 0;
    
    // Pending
    $stmt = $db->query("SELECT SUM(amount_pending) as total FROM fees WHERE status != 'paid'");
    if ($stmt) $stats['total_pending'] = (float) $stmt->fetchColumn() ?: 0;
    
    // Recent Txns
    $stmt = $db->query("
        SELECT fc.amount_paid, fc.payment_method, fc.collection_date, s.first_name, s.last_name
        FROM fee_collections fc
        JOIN students s ON fc.student_id = s.id
        ORDER BY fc.collection_date DESC LIMIT 5
    ");
    if ($stmt) $stats['recent_transactions'] = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    ApiResponse::success("Fees dashboard retrieved", $stats);
} catch (Exception $e) {
    ApiResponse::error("Database error: " . $e->getMessage(), [], 500);
}
?>
