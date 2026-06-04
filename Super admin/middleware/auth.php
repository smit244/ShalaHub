<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// જો સેશનમાં 'admin_id' સેટ ન હોય, તો યુઝરને login.php પર મોકલો
if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit;
}
?>
