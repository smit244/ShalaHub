<?php
header('Content-Type: application/json');
header('Cache-Control: no-cache, no-store, must-revalidate');
header('Pragma: no-cache');
header('Expires: 0');

require_once __DIR__ . '/includes/security.php';
require_once __DIR__ . '/Super admin/config/database.php';
require_once __DIR__ . '/includes/branding.php';

$role = $_GET['start'] ?? 'school-admin';
$school_id = $_GET['school_id'] ?? null;

$appName = "SchoolOS";
$shortName = "SchoolOS";
if ($role === 'partner') {
    $appName = "SchoolOS Partner";
    $shortName = "Partner";
}
$themeColor = "#4f46e5";
$bgColor = "#f8f9fa";
$logoPath = "/schoolos/assets/images/schoolos-logo.png?v=1";

if ($school_id && is_numeric($school_id)) {
    try {
        $db = new Database();
        $conn = $db->getConnection();
        $stmt = $conn->prepare("SELECT school_name, theme_color, school_logo, updated_at FROM schools WHERE id = ?");
        $stmt->execute([$school_id]);
        $school = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($school) {
            $appName = $school['school_name'] ?: "SchoolOS";
            $shortName = (strlen($appName) > 12) ? trim(substr($appName, 0, 12)) : $appName;
            $themeColor = $school['theme_color'] ?: "#4f46e5";
            $v = strtotime($school['updated_at'] ?? 'now');
            if (!empty($school['school_logo'])) {
                $logoPath = "/schoolos/uploads/school_{$school_id}/logos/" . $school['school_logo'] . "?v=" . $v;
            }
        }
    } catch (Exception $e) {
        // Fallback to default
    }
} elseif (!empty($_SESSION['school_id'])) {
    // Fallback to session if no GET param (less strict but safe fallback)
    $appName = getSchoolName();
    $shortName = getShortName();
    $themeColor = getThemeColor();
    $logoPath = getSchoolLogo();
}

$startUrl = "/schoolos/";
if ($role === 'student') $startUrl = "/schoolos/student/login.php";
elseif ($role === 'teacher') $startUrl = "/schoolos/teacher/login.php";
elseif ($role === 'school-admin') $startUrl = "/schoolos/school-admin/login.php";
elseif ($role === 'office-executive') $startUrl = "/schoolos/office-executive/login.php";
elseif ($role === 'super-admin') $startUrl = "/schoolos/Super%20admin/login.php";
elseif ($role === 'partner') $startUrl = "/schoolos/partner/login.php";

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
