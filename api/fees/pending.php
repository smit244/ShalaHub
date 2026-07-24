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
require_once '../helpers/Validator.php';

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    ApiResponse::error("Method not allowed", [], 405);
}

$user = authenticate();
$db = (new Database())->getConnection();

$class_id = isset($_GET['class_id']) ? (int) $_GET['class_id'] : null;
$page = isset($_GET['page']) ? (int) $_GET['page'] : 1;
$limit = isset($_GET['limit']) ? (int) $_GET['limit'] : 10;

$pagination = Pagination::getParams($page, $limit);

try {
    $where = "f.status != 'paid'";
    $params = [];
    
    if ($class_id) {
        $where .= " AND s.class_id = :class_id";
        $params[':class_id'] = $class_id;
    }
    
    if ($user['role'] === 'student') {
        $studentStmt = $db->prepare("SELECT id FROM students WHERE email = :email LIMIT 1");
        $studentStmt->execute(['email' => $user['email']]);
        $studentId = $studentStmt->fetchColumn();
        
        $where .= " AND f.student_id = :student_id";
        $params[':student_id'] = $studentId;
    } elseif ($user['role'] !== 'admin' && $user['role'] !== 'school_admin' && $user['role'] !== 'office_executive' && $user['role'] !== 'accountant' && $user['role'] !== 'super_admin') {
        ApiResponse::error("Unauthorized access", [], 403);
    }
    
    // Get total
    $countStmt = $db->prepare("SELECT COUNT(f.id) FROM fees f JOIN students s ON f.student_id = s.id WHERE $where");
    $countStmt->execute($params);
    $total = $countStmt->fetchColumn();
    
    // Get records
    $query = "SELECT f.id, f.student_id, f.fee_type, f.amount_total, f.amount_paid, f.amount_pending, f.due_date, f.status,
                     s.first_name, s.last_name, s.gr_number, c.class_name
              FROM fees f
              JOIN students s ON f.student_id = s.id
              LEFT JOIN classes c ON s.class_id = c.id
              WHERE $where
              ORDER BY f.due_date ASC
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
    
    ApiResponse::success("Pending fees retrieved", ["items" => $data, "meta" => $meta]);
} catch (Exception $e) {
    ApiResponse::error("Database error: " . $e->getMessage(), [], 500);
}
?>
