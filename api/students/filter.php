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
require_once '../helpers/ErrorHandler.php';

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    ApiResponse::error("Method not allowed", [], 405);
}

$user = authenticate();
$database = new Database();
$db = $database->getConnection();

$class_id = isset($_GET['class_id']) ? (int) $_GET['class_id'] : null;
$section_id = isset($_GET['section_id']) ? (int) $_GET['section_id'] : null;
$page = isset($_GET['page']) ? (int) $_GET['page'] : 1;
$limit = isset($_GET['limit']) ? (int) $_GET['limit'] : 10;

$pagination = Pagination::getParams($page, $limit);

try {
    $where = "1=1";
    $params = [];
    
    if ($class_id) {
        $where .= " AND s.class_id = :class_id";
        $params[':class_id'] = $class_id;
    }
    if ($section_id) {
        $where .= " AND s.section_id = :section_id";
        $params[':section_id'] = $section_id;
    }
    
    // Get total
    $countStmt = $db->prepare("SELECT COUNT(s.id) as total FROM students s WHERE $where");
    $countStmt->execute($params);
    $total = $countStmt->fetchColumn();
    
    // Get records
    $query = "SELECT s.id, s.first_name, s.last_name, s.gr_number, s.roll_no, s.photo, c.class_name, sec.section_name 
              FROM students s 
              LEFT JOIN classes c ON s.class_id = c.id 
              LEFT JOIN sections sec ON s.section_id = sec.id 
              WHERE $where 
              ORDER BY CAST(s.roll_no AS UNSIGNED) ASC 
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
    
    ApiResponse::success("Filtered results retrieved", ["items" => $data, "meta" => $meta]);
} catch (Exception $e) {
    ApiResponse::error("Failed to filter students: " . $e->getMessage(), [], 500);
}
?>
