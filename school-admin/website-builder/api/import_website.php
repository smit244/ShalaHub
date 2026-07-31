<?php
require_once $_SERVER['DOCUMENT_ROOT'] . '/schoolos/includes/security.php';
if (!isset($_SESSION['school_id']) || $_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: ../login.php");
    exit;
}

$school_id = $_SESSION['school_id'];

if (!isset($_FILES['backup_file']) || $_FILES['backup_file']['error'] !== UPLOAD_ERR_OK) {
    $_SESSION['error'] = "File upload error.";
    header("Location: ../backup.php");
    exit;
}

$json_content = file_get_contents($_FILES['backup_file']['tmp_name']);
$backup = json_decode($json_content, true);

if (!$backup || !isset($backup['version']) || !isset($backup['website']) || !isset($backup['pages'])) {
    $_SESSION['error'] = "Invalid backup file format.";
    header("Location: ../backup.php");
    exit;
}

$database = new Database();
$conn = $database->getConnection();

try {
    $conn->beginTransaction();

    // 1. Get current website ID
    $wStmt = $conn->prepare("SELECT id FROM school_websites WHERE school_id = :sid");
    $wStmt->execute([':sid' => $school_id]);
    $wid = $wStmt->fetchColumn();

    if (!$wid) {
        throw new Exception("Website configuration not found for this school.");
    }

    // 2. Update website settings
    $wb = $backup['website'];
    $updWebsite = $conn->prepare("UPDATE school_websites SET 
        subdomain = :sub, 
        custom_domain = :cd, 
        theme_colors = :tc, 
        fonts = :f, 
        header_settings = :hs, 
        footer_settings = :fs, 
        seo_settings = :ss, 
        analytics_keys = :ak, 
        status = :st 
        WHERE id = :wid");
    
    $updWebsite->execute([
        ':sub' => $wb['subdomain'],
        ':cd' => $wb['custom_domain'],
        ':tc' => $wb['theme_colors'],
        ':f' => $wb['fonts'],
        ':hs' => $wb['header_settings'],
        ':fs' => $wb['footer_settings'],
        ':ss' => $wb['seo_settings'],
        ':ak' => $wb['analytics_keys'],
        ':st' => $wb['status'],
        ':wid' => $wid
    ]);

    // 3. Delete existing pages (cascades to blocks)
    $conn->prepare("DELETE FROM website_pages WHERE website_id = ?")->execute([$wid]);

    // 4. Insert pages and blocks
    $insPage = $conn->prepare("INSERT INTO website_pages (website_id, title, slug, seo_title, seo_description, status, is_default) VALUES (:wid, :t, :sl, :st, :sd, :stat, :idft)");
    $insBlock = $conn->prepare("INSERT INTO website_blocks (page_id, html_content, css_content, grapesjs_data) VALUES (:pid, :h, :c, :g)");

    // Map old page_id to new page_id
    $page_map = [];

    foreach ($backup['pages'] as $p) {
        $insPage->execute([
            ':wid' => $wid,
            ':t' => $p['title'],
            ':sl' => $p['slug'],
            ':st' => $p['seo_title'],
            ':sd' => $p['seo_description'],
            ':stat' => $p['status'],
            ':idft' => $p['is_default']
        ]);
        $new_page_id = $conn->lastInsertId();
        $page_map[$p['id']] = $new_page_id;
    }

    foreach ($backup['blocks'] as $b) {
        $old_pid = $b['page_id'];
        if (isset($page_map[$old_pid])) {
            $new_pid = $page_map[$old_pid];
            $insBlock->execute([
                ':pid' => $new_pid,
                ':h' => $b['html_content'],
                ':c' => $b['css_content'],
                ':g' => $b['grapesjs_data']
            ]);
        }
    }

    $conn->commit();
    $_SESSION['success'] = "Website restored successfully from backup!";

} catch (Exception $e) {
    $conn->rollBack();
    $_SESSION['error'] = "Restore failed: " . $e->getMessage();
}

header("Location: ../backup.php");
exit;
?>
