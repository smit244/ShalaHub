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
require_once '../helpers/Pagination.php';

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    ApiResponse::error("Method not allowed", [], 405);
}

$user = authenticate();
$db = (new Database())->getConnection();

$student_id = isset($_GET['student_id']) ? (int) $_GET['student_id'] : null;
$page = isset($_GET['page']) ? (int) $_GET['page'] : 1;
$limit = isset($_GET['limit']) ? (int) $_GET['limit'] : 10;

$pagination = Pagination::getParams($page, $limit);

try {
    $where = "1=1";
    $params = [];
    
    if ($user['role'] === 'student') {
        $studentStmt = $db->prepare("SELECT id FROM students WHERE email = :email LIMIT 1");
        $studentStmt->execute(['email' => $user['email']]);
        $studentId = $studentStmt->fetchColumn();
        
        $where .= " AND fc.student_id = :student_id";
        $params[':student_id'] = $studentId;
    } elseif ($student_id) {
        $where .= " AND fc.student_id = :student_id";
        $params[':student_id'] = $student_id;
    }
    
    $countStmt = $db->prepare("SELECT COUNT(fc.id) FROM fee_collections fc WHERE $where");
    $countStmt->execute($params);
    $total = $countStmt->fetchColumn();
    
    $query = "SELECT fc.id, fc.student_id, fc.fee_type, fc.amount_paid, fc.payment_method, fc.collection_date, fc.receipt_number,
                     s.first_name, s.last_name
              FROM fee_collections fc
              JOIN students s ON fc.student_id = s.id
              WHERE $where
              ORDER BY fc.collection_date DESC
              LIMIT :limit OFFSET :offset";
              
    $stmt = $db->prepare($query);
    foreach ($params as $key => $val) {
        $stmt->bindValue($key, $val);
    }
    $stmt->bindValue(':limit', $pagination['limit'], PDO::PARAM_INT);
    $stmt->bindValue(':offset', $pagination['offset'], PDO::PARAM_INT);
    
    $stmt->execute();
    $data = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    $meta = Pagination::getMeta($total, $pagination['limit'], $pagination['page']);
    
    ApiResponse::success("Fee history retrieved", ["items" => $data, "meta" => $meta]);
} catch (Exception $e) {
    ApiResponse::error("Database error: " . $e->getMessage(), [], 500);
}
?>
