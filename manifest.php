<?php
header('Content-Type: application/json');
header('Cache-Control: no-cache, no-store, must-revalidate');
header('Pragma: no-cache');
header('Expires: 0');

require_once __DIR__ . '/includes/security.php';
require_once __DIR__ . '/includes/branding.php';

$role = $_GET['start'] ?? 'school-admin';

$appName = getSchoolName();
$shortName = getShortName();
$themeColor = getThemeColor();
$bgColor = "#f8f9fa"; 
$logoPath = getSchoolLogo();

$startUrl = "/schoolos/";
if ($role === 'student') $startUrl = "/schoolos/student/login.php";
elseif ($role === 'teacher') $startUrl = "/schoolos/teacher/login.php";
elseif ($role === 'school-admin') $startUrl = "/schoolos/school-admin/login.php";
elseif ($role === 'office-executive') $startUrl = "/schoolos/office-executive/login.php";
elseif ($role === 'super-admin') $startUrl = "/schoolos/Super%20admin/login.php";

$manifest = [
    "name" => $appName,
    "short_name" => $shortName,
    "start_url" => $startUrl,
    "display" => "standalone",
    "background_color" => $bgColor,
    "theme_color" => $themeColor,
    "icons" => [
        [
            "src" => $logoPath,
            "sizes" => "192x192",
            "type" => "image/png",
            "purpose" => "any maskable"
        ],
        [
            "src" => $logoPath,
            "sizes" => "512x512",
            "type" => "image/png",
            "purpose" => "any maskable"
        ]
    ]
];

echo json_encode($manifest, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
?>
