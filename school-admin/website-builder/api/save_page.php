<?php
require_once $_SERVER['DOCUMENT_ROOT'] . '/schoolos/includes/security.php';
if (!isset($_SESSION['school_id'])) {
    http_response_code(403);
    echo json_encode(["error" => "Unauthorized"]);
    exit;
}

$page_id = $_GET['id'] ?? 0;
// $conn is already initialized via security.php / saas_middleware.php

// Read JSON from GrapesJS or our custom fetch
$inputData = json_decode(file_get_contents('php://input'), true);

if ($inputData) {
    // Check if it's the custom payload with html and css
    if (isset($inputData['gjs_data'])) {
        $data_json = json_encode($inputData['gjs_data']);
        $html = $inputData['html'] ?? '';
        $css = $inputData['css'] ?? '';
    } else {
        $data_json = json_encode($inputData);
        $html = '';
        $css = '';
    }
    
    // We should upsert the block data for this page
    $checkStmt = $conn->prepare("SELECT id FROM website_blocks WHERE page_id = :page_id");
    $checkStmt->execute([':page_id' => $page_id]);
    
    if ($checkStmt->rowCount() > 0) {
        $update = $conn->prepare("UPDATE website_blocks SET grapesjs_data = :data, html_content = :html, css_content = :css WHERE page_id = :page_id");
        $update->execute([':data' => $data_json, ':html' => $html, ':css' => $css, ':page_id' => $page_id]);
    } else {
        $insert = $conn->prepare("INSERT INTO website_blocks (page_id, grapesjs_data, html_content, css_content) VALUES (:page_id, :data, :html, :css)");
        $insert->execute([':page_id' => $page_id, ':data' => $data_json, ':html' => $html, ':css' => $css]);
    }
    
    echo json_encode(["status" => "success"]);
} else {
    http_response_code(400);
    echo json_encode(["error" => "Invalid data"]);
}
?>
