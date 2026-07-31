<?php
require_once $_SERVER['DOCUMENT_ROOT'] . '/schoolos/includes/security.php';
if (!isset($_SESSION['school_id'])) {
    http_response_code(403);
    echo json_encode(["error" => "Unauthorized"]);
    exit;
}

$page_id = $_GET['id'] ?? 0;
// $conn is already initialized via security.php / saas_middleware.php

$stmt = $conn->prepare("SELECT grapesjs_data FROM website_blocks WHERE page_id = :page_id");
$stmt->execute([':page_id' => $page_id]);
$row = $stmt->fetch(PDO::FETCH_ASSOC);

if ($row && !empty($row['grapesjs_data'])) {
    echo $row['grapesjs_data'];
} else {
    echo json_encode([]); // return empty state
}
?>
