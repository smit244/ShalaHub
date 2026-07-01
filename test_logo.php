<?php
require_once __DIR__ . '/includes/security.php';
require_once __DIR__ . '/includes/saas_middleware.php';

// Simulate school admin login for school 1
$_SESSION['school_id'] = 1;
$_SESSION['school_logo'] = 'logo_1_1782568902.jpg';

$school_id = $_SESSION['school_id'];
$logo_path = "/schoolos/uploads/school_{$school_id}/logos/" . $_SESSION['school_logo'];

echo "Expected URL: " . $logo_path . "\n";
echo "Absolute Path: " . $_SERVER['DOCUMENT_ROOT'] . $logo_path . "\n";
echo "File Exists? " . (file_exists($_SERVER['DOCUMENT_ROOT'] . $logo_path) ? "Yes" : "No") . "\n";
