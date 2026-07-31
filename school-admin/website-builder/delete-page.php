<?php
require_once $_SERVER['DOCUMENT_ROOT'] . '/schoolos/includes/security.php';
if (!isset($_SESSION['school_id'])) {
    header("Location: ../login.php");
    exit;
}

$school_id = $_SESSION['school_id'];
// $conn is already initialized via security.php / saas_middleware.php

if (isset($_GET['id'])) {
    $page_id = $_GET['id'];
    
    // Ensure the page belongs to the current school
    $stmt = $conn->prepare("SELECT p.id, p.is_default FROM website_pages p JOIN school_websites w ON p.website_id = w.id WHERE p.id = :id AND w.school_id = :school_id");
    $stmt->execute([':id' => $page_id, ':school_id' => $school_id]);
    $page = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($page) {
        if ($page['is_default']) {
            $_SESSION['error'] = "You cannot delete the default home page.";
        } else {
            $delStmt = $conn->prepare("DELETE FROM website_pages WHERE id = :id");
            if ($delStmt->execute([':id' => $page_id])) {
                $_SESSION['success'] = "Page deleted successfully.";
            } else {
                $_SESSION['error'] = "Failed to delete the page.";
            }
        }
    } else {
        $_SESSION['error'] = "Page not found or you don't have permission to delete it.";
    }
}

header("Location: pages.php");
exit;
?>
