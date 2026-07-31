<?php
if (session_status() === PHP_SESSION_NONE) {
    require_once $_SERVER['DOCUMENT_ROOT'] . '/schoolos/includes/security.php';
}
if (!isset($_SESSION['student_id'])) {
    header("Location: /schoolos/student/login.php");
    exit;
}
$base_url = (isset($base_url)) ? $base_url : '';

$student_status = 'active';
if (isset($_SESSION['student_profile_id'])) {
    try {
        require_once $_SERVER['DOCUMENT_ROOT'] . '/schoolos/Super admin/config/database.php';
        $database_check = new Database();
        $conn_check = $database_check->getConnection();
        if ($conn_check) {
            // Check if the user record still exists in users table first!
            $stmt_user_check = $conn_check->prepare("SELECT id FROM users WHERE id = :uid LIMIT 1");
            $stmt_user_check->execute([':uid' => $_SESSION['student_id']]);
            if ($stmt_user_check->rowCount() == 0) {
                // The user has been deleted from the database!
                require_once $_SERVER['DOCUMENT_ROOT'] . '/schoolos/includes/auth_helper.php';
                clear_remember_token($_SESSION['student_id']);
                
                $_SESSION = array();
                if (ini_get("session.use_cookies")) {
                    $params = session_get_cookie_params();
                    setcookie(session_name(), '', time() - 42000,
                        $params["path"], $params["domain"],
                        $params["secure"], $params["httponly"]
                    );
                }
                session_destroy();
                header("Location: /schoolos/student/login.php");
                exit;
            }

            $stmt_status = $conn_check->prepare("SELECT status FROM students WHERE id = :id LIMIT 1");
            $stmt_status->execute([':id' => $_SESSION['student_profile_id']]);
            $db_status = $stmt_status->fetchColumn();
            if ($db_status) {
                $student_status = $db_status;
            } else {
                $student_status = 'inactive';
            }
        }
    } catch (Exception $e) {
        // Fallback
    }
}
$_SESSION['student_status'] = $student_status;

if ($student_status === 'inactive') {
    $allowed_pages = ['digital-locker/index.php', 'logout', 'AuthController.php', 'download', 'print-marksheet.php', 'verify.php', 'certificates/view.php'];
    $is_allowed = false;
    foreach ($allowed_pages as $page_item) {
        if (strpos($_SERVER['PHP_SELF'], $page_item) !== false) {
            $is_allowed = true;
            break;
        }
    }
    if (!$is_allowed) {
        header("Location: /schoolos/student/digital-locker/index.php");
        exit;
    }
}

if (!isset($_SESSION['student_photo'])) {
    $_SESSION['student_photo'] = '';
    if (isset($_SESSION['student_profile_id'])) {
        try {
            require_once $_SERVER['DOCUMENT_ROOT'] . '/schoolos/Super admin/config/database.php';
            $database = new Database();
            $conn = $database->getConnection();
            if ($conn) {
                $stmt = $conn->prepare("SELECT photo, doc_passport FROM students WHERE id = :id LIMIT 1");
                $stmt->execute([':id' => $_SESSION['student_profile_id']]);
                $studentProfile = $stmt->fetch(PDO::FETCH_ASSOC);
                if ($studentProfile) {
                    $_SESSION['student_photo'] = !empty($studentProfile['photo']) ? $studentProfile['photo'] : (!empty($studentProfile['doc_passport']) ? $studentProfile['doc_passport'] : '');
                }
            }
        } catch (Exception $e) {
            // Ignore error
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php 
        $prefix = !empty($_SESSION['school_name']) ? htmlspecialchars($_SESSION['school_name']) . ' - ' : '';
        echo $prefix . (isset($pageTitle) ? htmlspecialchars($pageTitle) : 'Student Portal - SchoolOS'); 
    ?></title>
    <?php
    $faviconPath = '/schoolos/assets/images/default-logo.png';
    if (!empty($_SESSION['school_logo']) && !empty($_SESSION['school_id'])) {
        $faviconPath = '/schoolos/uploads/school_' . $_SESSION['school_id'] . '/logos/' . htmlspecialchars($_SESSION['school_logo']);
    }
    ?>
    <link rel="icon" type="image/png" href="<?php echo $faviconPath; ?>">
    <link rel="shortcut icon" href="<?php echo $faviconPath; ?>">
    
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="/schoolos/assets/css/tailwind-compiled.css">
    
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js" defer></script>
    <?php require_once $_SERVER['DOCUMENT_ROOT'] . '/schoolos/includes/branding.php'; ?>
    <script>
        window.tenantId = "<?php echo $_SESSION['school_id'] ?? 'global'; ?>";
        window.brandingVersion = "<?php echo BRANDING_VERSION; ?>";
        window.appName = "<?php echo addslashes(getSchoolName()); ?>";
    </script>
    <!-- PWA Setup -->
    <link rel="manifest" href="<?php echo getManifestUrl('student'); ?>">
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
</head>
<body class="flex h-screen overflow-hidden text-gray-800">
