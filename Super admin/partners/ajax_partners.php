<?php
require_once $_SERVER['DOCUMENT_ROOT'] . '/schoolos/includes/security.php';
require_once __DIR__ . '/../config/database.php';

if (!isset($_SESSION['admin_id'])) {
    echo json_encode(["error" => "Unauthorized"]);
    exit;
}

$database = new Database();
$conn = $database->getConnection();

// DataTables Parameters
$draw = isset($_POST['draw']) ? intval($_POST['draw']) : 1;
$start = isset($_POST['start']) ? intval($_POST['start']) : 0;
$length = isset($_POST['length']) ? intval($_POST['length']) : 10;
$searchValue = isset($_POST['search']['value']) ? $_POST['search']['value'] : '';

// Custom Filters
$filterStatus = $_POST['status'] ?? '';
$filterLevel = $_POST['level'] ?? '';

// Build Query
$baseQuery = "FROM partners p 
              JOIN users u ON p.user_id = u.id 
              LEFT JOIN partner_levels pl ON p.level_id = pl.id 
              WHERE p.deleted_at IS NULL";
$params = [];

if (!empty($searchValue)) {
    $baseQuery .= " AND (u.name LIKE :search OR p.partner_id LIKE :search OR p.company_name LIKE :search OR u.email LIKE :search OR p.mobile LIKE :search)";
    $params[':search'] = "%{$searchValue}%";
}

if (!empty($filterStatus)) {
    $baseQuery .= " AND p.status = :status";
    $params[':status'] = strtolower($filterStatus);
}

if (!empty($filterLevel)) {
    $baseQuery .= " AND pl.name = :level";
    $params[':level'] = $filterLevel;
}

// Count Total
$stmtTotal = $conn->query("SELECT count(p.id) FROM partners p WHERE p.deleted_at IS NULL");
$recordsTotal = $stmtTotal->fetchColumn();

// Count Filtered
$stmtFiltered = $conn->prepare("SELECT count(p.id) " . $baseQuery);
foreach($params as $key => $val) {
    $stmtFiltered->bindValue($key, $val);
}
$stmtFiltered->execute();
$recordsFiltered = $stmtFiltered->fetchColumn();

// Ordering
$orderColumnIndex = $_POST['order'][0]['column'] ?? 5;
$orderDir = $_POST['order'][0]['dir'] ?? 'desc';
$columns = ['u.name', 'p.partner_id', 'pl.name', 'wallet_balance', 'p.status', 'p.created_at', 'p.id'];
$orderBy = $columns[$orderColumnIndex] ?? 'p.created_at';

// Fetch Data
$dataQuery = "SELECT p.id, p.partner_id, u.name as partner_name, u.email, p.company_name, p.mobile, 
                     p.profile_photo, pl.name as level_name, pl.commission_percent, p.status, 
                     DATE_FORMAT(p.created_at, '%d %b %Y') as created_at,
                     0 as wallet_balance
              " . $baseQuery . " ORDER BY " . $orderBy . " " . $orderDir . " LIMIT :start, :length";

$stmtData = $conn->prepare($dataQuery);
foreach($params as $key => $val) {
    $stmtData->bindValue($key, $val);
}
$stmtData->bindValue(':start', $start, PDO::PARAM_INT);
$stmtData->bindValue(':length', $length, PDO::PARAM_INT);
$stmtData->execute();
$data = $stmtData->fetchAll(PDO::FETCH_ASSOC);

// Return JSON
echo json_encode([
    "draw" => $draw,
    "recordsTotal" => intval($recordsTotal),
    "recordsFiltered" => intval($recordsFiltered),
    "data" => $data
]);
?>
