<?php
$filterClasses = [];
$filterSections = [];

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
$helper_school_id = $_SESSION['school_id'] ?? 0;

require_once __DIR__ . '/../../Super admin/config/database.php';
$helper_db = new Database();
$helper_conn = $helper_db->getConnection();

if ($helper_conn && $helper_school_id) {
    try {
        $stmt_fc = $helper_conn->prepare("SELECT id, class_name, stream, medium FROM classes WHERE school_id = :sid ORDER BY id ASC");
        $stmt_fc->bindParam(':sid', $helper_school_id);
        $stmt_fc->execute();
        $filterClasses = $stmt_fc->fetchAll(PDO::FETCH_ASSOC);

        $stmt_fs = $helper_conn->prepare("SELECT DISTINCT section_name FROM sections WHERE class_id IN (SELECT id FROM classes WHERE school_id = :sid) ORDER BY section_name ASC");
        $stmt_fs->bindParam(':sid', $helper_school_id);
        $stmt_fs->execute();
        $filterSections = $stmt_fs->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        // Silently fail if something goes wrong, filters will just be empty
    }
}
?>
