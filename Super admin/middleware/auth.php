<?php
if (session_status() === PHP_SESSION_NONE) {
    require_once $_SERVER['DOCUMENT_ROOT'] . '/shalahub/includes/security.php';
}

// જો સેશનમાં 'admin_id' સેટ ન હોય, તો યુઝરને login.php પર મોકલો
if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit;
}
?>
