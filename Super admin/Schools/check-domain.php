<?php
require_once $_SERVER['DOCUMENT_ROOT'] . '/schoolos/includes/security.php';
require_once __DIR__ . '/../../Super admin/config/database.php';

header('Content-Type: application/json');

if (!isset($_SESSION['super_admin_id']) && !isset($_SESSION['admin_id'])) {
    echo json_encode(['status' => 'error', 'message' => 'Unauthorized']);
    exit;
}

$domain = $_GET['domain'] ?? '';
$exclude_id = $_GET['exclude_id'] ?? 0;

if (empty(trim($domain))) {
    echo json_encode(['status' => 'empty']);
    exit;
}

try {
    $db = new Database();
    $conn = $db->getConnection();

    $query = "SELECT id FROM schools WHERE custom_domain = :domain";
    if ($exclude_id) {
        $query .= " AND id != :exclude_id";
    }
    
    $stmt = $conn->prepare($query);
    $stmt->bindParam(':domain', $domain);
    if ($exclude_id) {
        $stmt->bindParam(':exclude_id', $exclude_id);
    }
    $stmt->execute();

    if ($stmt->fetch()) {
        echo json_encode(['status' => 'taken']);
    } else {
        echo json_encode(['status' => 'available']);
    }
} catch (PDOException $e) {
    echo json_encode(['status' => 'error', 'message' => 'Database error']);
}
