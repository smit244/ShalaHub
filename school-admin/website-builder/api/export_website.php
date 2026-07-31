<?php
require_once $_SERVER['DOCUMENT_ROOT'] . '/schoolos/includes/security.php';
if (!isset($_SESSION['school_id'])) {
    header("Location: ../login.php");
    exit;
}

$school_id = $_SESSION['school_id'];
// Database already initialized via middleware

$backup = [
    'version' => '1.0',
    'exported_at' => date('Y-m-d H:i:s'),
    'website' => null,
    'pages' => [],
    'blocks' => []
];

// 1. Get website config
$wStmt = $conn->prepare("SELECT id, subdomain, custom_domain, theme_colors, fonts, header_settings, footer_settings, seo_settings, analytics_keys, status FROM school_websites WHERE school_id = :sid");
$wStmt->execute([':sid' => $school_id]);
$website = $wStmt->fetch(PDO::FETCH_ASSOC);

if (!$website) {
    die("No website found for export.");
}
$backup['website'] = $website;

$wid = $website['id'];

// 2. Get pages
$pStmt = $conn->prepare("SELECT id, title, slug, seo_title, seo_description, status, is_default FROM website_pages WHERE website_id = :wid");
$pStmt->execute([':wid' => $wid]);
$pages = $pStmt->fetchAll(PDO::FETCH_ASSOC);
$backup['pages'] = $pages;

// 3. Get blocks for those pages
$page_ids = array_column($pages, 'id');
if (!empty($page_ids)) {
    $in = str_repeat('?,', count($page_ids) - 1) . '?';
    $bStmt = $conn->prepare("SELECT page_id, html_content, css_content, grapesjs_data FROM website_blocks WHERE page_id IN ($in)");
    $bStmt->execute($page_ids);
    $backup['blocks'] = $bStmt->fetchAll(PDO::FETCH_ASSOC);
}

// Send file
$filename = "school_website_backup_" . date('Y-m-d_His') . ".json";
header('Content-Type: application/json');
header('Content-Disposition: attachment; filename="' . $filename . '"');
echo json_encode($backup, JSON_PRETTY_PRINT);
exit;
?>
