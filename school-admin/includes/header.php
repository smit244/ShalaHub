<?php
if (session_status() === PHP_SESSION_NONE) {
    require_once $_SERVER['DOCUMENT_ROOT'] . '/schoolos/includes/security.php';
}
if (!isset($_SESSION['school_admin_id'])) {
    header("Location: " . (isset($base_url) ? $base_url : '') . "login.php");
    exit;
}
$base_url = (isset($base_url)) ? $base_url : '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php 
        $prefix = !empty($_SESSION['school_name']) ? htmlspecialchars($_SESSION['school_name']) . ' - ' : '';
        echo $prefix . (isset($pageTitle) ? htmlspecialchars($pageTitle) : 'School Admin - SchoolOS'); 
    ?></title>
    <?php
    $faviconPath = '/schoolos/assets/images/default-logo.png';
    if (!empty($_SESSION['school_logo']) && !empty($_SESSION['school_id'])) {
        $faviconPath = '/schoolos/uploads/school_' . $_SESSION['school_id'] . '/logos/' . htmlspecialchars($_SESSION['school_logo']);
    }
    ?>
    <link rel="icon" type="image/png" href="<?php echo $faviconPath; ?>">
    
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            darkMode: 'class',
            theme: {
                extend: {
                    fontFamily: { sans: ['Inter', 'sans-serif'] },
                    colors: {
                        primary: {
                            50: '#eff6ff', 100: '#dbeafe', 200: '#bfdbfe', 300: '#93c5fd', 400: '#60a5fa', 500: '#3b82f6', 600: '#2563eb', 700: '#1d4ed8', 800: '#1e40af', 900: '#1e3a8a', 950: '#172554',
                        },
                        secondary: {
                            50: '#ecfeff', 100: '#cffafe', 200: '#a5f3fc', 300: '#67e8f9', 400: '#22d3ee', 500: '#06b6d4', 600: '#0891b2', 700: '#0e7490', 800: '#155e75', 900: '#164e63', 950: '#083344',
                        },
                        accent: {
                            50: '#f5f3ff', 100: '#ede9fe', 200: '#ddd6fe', 300: '#c4b5fd', 400: '#a78bfa', 500: '#8b5cf6', 600: '#7c3aed', 700: '#6d28d9', 800: '#5b21b6', 900: '#4c1d95', 950: '#2e1065',
                        }
                    }
                }
            }
        }
    </script>
    
    <script src="https://unpkg.com/lucide@latest"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <?php require_once $_SERVER['DOCUMENT_ROOT'] . '/schoolos/includes/branding.php'; ?>
    <script>
        window.tenantId = "<?php echo $_SESSION['school_id'] ?? 'global'; ?>";
        window.brandingVersion = "<?php echo BRANDING_VERSION; ?>";
        window.appName = "<?php echo addslashes(getSchoolName()); ?>";
    </script>
    <!-- PWA Setup -->
    <link rel="manifest" href="<?php echo getManifestUrl('school-admin'); ?>">
    <meta name="theme-color" content="<?php echo getThemeColor(); ?>">
    <link rel="stylesheet" href="/schoolos/assets/css/pwa-mobile.css?v=<?php echo BRANDING_VERSION; ?>">
    <script src="/schoolos/assets/js/pwa-app.js" defer></script>

    <!-- Global Premium SaaS Design System -->
    <link rel="stylesheet" href="/schoolos/assets/css/saas-theme-v3.css?v=<?php echo time(); ?>">
    <script src="/schoolos/assets/js/saas-ui.js" defer></script>
</head>
<body class="flex h-screen overflow-hidden text-gray-800">
