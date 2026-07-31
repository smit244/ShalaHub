<?php
if (session_status() === PHP_SESSION_NONE) {
    require_once $_SERVER['DOCUMENT_ROOT'] . '/schoolos/includes/security.php';
}
if (!isset($_SESSION['partner_id'])) {
    header("Location: /schoolos/partner/login.php");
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
        echo (isset($pageTitle) ? htmlspecialchars($pageTitle) : 'Partner Portal - SchoolOS'); 
    ?></title>
    <?php
    $faviconPath = '/schoolos/assets/images/schoolos_logo_new.png'; // Default partner favicon
    // Can be customized per partner if partners have custom logos
    ?>
    <link rel="icon" type="image/png" href="<?php echo $faviconPath; ?>">
    <link rel="shortcut icon" href="<?php echo $faviconPath; ?>">
    
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="/schoolos/assets/css/tailwind-compiled.css">
    
    <script src="https://unpkg.com/lucide@latest" defer></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js" defer></script>
    <?php require_once $_SERVER['DOCUMENT_ROOT'] . '/schoolos/includes/branding.php'; ?>
    <script>
        window.tenantId = "partner";
        window.brandingVersion = "<?php echo BRANDING_VERSION; ?>";
        window.appName = "Partner Portal";
    </script>
    <!-- PWA Setup -->
    <link rel="manifest" href="<?php echo getManifestUrl('partner'); ?>">
    <meta name="theme-color" content="<?php echo getThemeColor(); ?>">
    <link rel="stylesheet" href="/schoolos/assets/css/pwa-mobile.css?v=<?php echo BRANDING_VERSION; ?>">
    <script src="/schoolos/assets/js/pwa-app.js" defer></script>

    <!-- Global Premium SaaS Design System -->
    <link rel="stylesheet" href="/schoolos/assets/css/saas-theme-v3.css?v=<?php echo time(); ?>">
    <script>
        (function() {
            try {
                var tId = window.tenantId || 'global';
                var themeKey = 'theme_' + tId;
                if (localStorage.getItem(themeKey) === 'dark' || (!localStorage.getItem(themeKey) && window.matchMedia('(prefers-color-scheme: dark)').matches)) {
                    document.documentElement.classList.add('dark');
                    document.documentElement.style.backgroundColor = '#020617';
                }
            } catch(e) {}
        })();
    </script>
    <script src="/schoolos/assets/js/saas-ui.js" defer></script>

    <!-- Apple Glassmorphism Premium UI Override -->
    <link rel="stylesheet" href="/schoolos/assets/css/apple-glass-theme.css">
    <script src="/schoolos/assets/js/apple-glass-ui.js" defer></script>
    <?php require_once $_SERVER['DOCUMENT_ROOT'] . '/schoolos/includes/firebase_script.php'; ?>
</head>
<body class="flex h-screen overflow-hidden text-gray-800">

