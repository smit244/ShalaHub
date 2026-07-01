<?php
header('Content-Type: application/json');
require_once __DIR__ . '/includes/security.php';

$appName = "SchoolOS";
$shortName = "SchoolOS";
$themeColor = $_SESSION['theme_color'] ?? "#4f46e5";
$bgColor = "#f8f9fa"; 
$logoPath = "/schoolos/uploads/logos/logo_2_1780591996.png"; // Use an existing valid logo as default

if (isset($_SESSION['school_id'])) {
    require_once $_SERVER['DOCUMENT_ROOT'] . '/schoolos/Super admin/config/database.php';
    $database = new Database();
    $conn = $database->getConnection();
    
    try {
        $stmt = $conn->prepare("SELECT school_name, logo FROM schools WHERE id = :id LIMIT 1");
        $stmt->bindParam(':id', $_SESSION['school_id']);
        $stmt->execute();
        $school = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($school) {
            $appName = !empty($school['school_name']) ? $school['school_name'] : "SchoolOS";
            $shortName = (strlen($appName) > 12) ? trim(substr($appName, 0, 12)) : $appName;
            
            if (!empty($school['logo'])) {
                // Ensure correct path based on how uploads are handled
                $logoPath = "/schoolos/uploads/school_" . $_SESSION['school_id'] . "/logos/" . $school['logo'];
            }
        }
    } catch (PDOException $e) {}
}

$startUrl = "/schoolos/";
if (isset($_GET['start'])) {
    $role = $_GET['start'];
    if ($role === 'student') $startUrl = "/schoolos/student/login.php";
    elseif ($role === 'teacher') $startUrl = "/schoolos/teacher/login.php";
    elseif ($role === 'school-admin') $startUrl = "/schoolos/school-admin/login.php";
    elseif ($role === 'office-executive') $startUrl = "/schoolos/office-executive/login.php";
    elseif ($role === 'super-admin') $startUrl = "/schoolos/Super%20admin/login.php";
}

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
