<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $pageTitle ?? 'Super Admin - SchoolOS'; ?></title>
    <link rel="icon" type="image/png" href="/schoolos/assets/images/schoolos_logo_new.png">
    <link rel="shortcut icon" href="/schoolos/favicon.ico">
    
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="/schoolos/assets/css/tailwind-compiled.css">
    
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <?php if(isset($extraScripts)) echo $extraScripts; ?>
    <!-- PWA Setup -->
    <link rel="manifest" href="/schoolos/manifest.php?start=super-admin&v=1.1">
    <meta name="theme-color" content="<?php echo $_SESSION['theme_color'] ?? '#2563eb'; ?>">
    <link rel="stylesheet" href="/schoolos/assets/css/pwa-mobile.css">
    <script src="/schoolos/assets/js/pwa-app.js?v=1.2" defer></script>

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
