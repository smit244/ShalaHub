<?php
require_once $_SERVER['DOCUMENT_ROOT'] . '/schoolos/includes/security.php';
require_once __DIR__ . '/../../Super admin/config/database.php';

if (!isset($_SESSION['partner_id'])) {
    echo json_encode(["error" => "Unauthorized"]);
    exit;
}

$partner_id = $_SESSION['partner_id']; // This should map to partners.id

$database = new Database();
$conn = $database->getConnection();

// DataTables Parameters
$draw = isset($_POST['draw']) ? intval($_POST['draw']) : 1;
$start = isset($_POST['start']) ? intval($_POST['start']) : 0;
$length = isset($_POST['length']) ? intval($_POST['length']) : 10;
$searchValue = isset($_POST['search']['value']) ? $_POST['search']['value'] : '';

// Custom Filters
$filterStatus = $_POST['status'] ?? '';
$filterPriority = $_POST['priority'] ?? '';

// Build Query
$baseQuery = "FROM partner_leads WHERE partner_id = :partner_id AND deleted_at IS NULL";
$params = [':partner_id' => $partner_id];

if (!empty($searchValue)) {
    $baseQuery .= " AND (school_name LIKE :search OR principal_name LIKE :search OR mobile LIKE :search OR city LIKE :search)";
    $params[':search'] = "%{$searchValue}%";
}

if (!empty($filterStatus)) {
    $baseQuery .= " AND status = :status";
    $params[':status'] = $filterStatus;
}

if (!empty($filterPriority)) {
    $baseQuery .= " AND priority = :priority";
    $params[':priority'] = $filterPriority;
}

// Count Total
$stmtTotal = $conn->prepare("SELECT count(id) FROM partner_leads WHERE partner_id = :partner_id AND deleted_at IS NULL");
$stmtTotal->execute([':partner_id' => $partner_id]);
$recordsTotal = $stmtTotal->fetchColumn();

// Count Filtered
$stmtFiltered = $conn->prepare("SELECT count(id) " . $baseQuery);
foreach($params as $key => $val) {
    $stmtFiltered->bindValue($key, $val);
}
$stmtFiltered->execute();
$recordsFiltered = $stmtFiltered->fetchColumn();

// Ordering
$orderColumnIndex = $_POST['order'][0]['column'] ?? 5;
$orderDir = $_POST['order'][0]['dir'] ?? 'desc';
$columns = ['id', 'school_name', 'principal_name', 'status', 'priority', 'created_at'];
$orderBy = $columns[$orderColumnIndex] ?? 'created_at';

// Fetch Data
$dataQuery = "SELECT id, school_name, principal_name, contact_person, mobile, city, status, priority, 
                     DATE_FORMAT(created_at, '%d %b %Y') as created_at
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
header('Content-Type: application/json');
echo json_encode([
    "draw" => $draw,
    "recordsTotal" => intval($recordsTotal),
    "recordsFiltered" => intval($recordsFiltered),
    "data" => $data
]);
?>
