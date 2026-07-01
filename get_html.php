<?php
require_once __DIR__ . '/includes/security.php';
require_once __DIR__ . '/includes/saas_middleware.php';

$_SESSION['school_id'] = 1;
$_SESSION['school_logo'] = 'logo_1_1782568902.jpg';
$_SESSION['school_name'] = 'Matrix Global School';
$_SESSION['school_admin_name'] = 'Admin';

ob_start();
require_once __DIR__ . '/school-admin/includes/sidebar.php';
$html = ob_get_clean();

echo "HTML Output:\n";
preg_match('/<img[^>]+src="([^"]+)"[^>]*>/i', $html, $matches);
if (isset($matches[1])) {
    echo "Image src: " . $matches[1] . "\n";
} else {
    echo "No image tag found in HTML.\n";
}
