<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

/**
 * Helper file for Multi-Tenant PWA Branding.
 * Fetches branding dynamically based on the current tenant to prevent cross-tenant caching.
 */

// Cache busting query parameter based on session updated_at or fallback to session start
if (!defined('BRANDING_VERSION')) {
    if (isset($_SESSION['branding_version'])) {
        define('BRANDING_VERSION', $_SESSION['branding_version']);
    } else {
        // Fallback to a single static string for the duration of the session to avoid constantly breaking cache
        $version = isset($_SESSION['school_id']) ? 's' . $_SESSION['school_id'] . '-' . date('Ymd') : 'global-' . date('Ymd');
        define('BRANDING_VERSION', $version);
    }
}

function isSuperAdmin() {
    // Check if we are generating manifest for super admin
    if (isset($_GET['start']) && $_GET['start'] === 'super-admin') {
        return true;
    }
    // Check if we are currently in the Super admin directory
    if (strpos($_SERVER['REQUEST_URI'], '/Super admin/') !== false || strpos($_SERVER['REQUEST_URI'], '/Super%20admin/') !== false) {
        return true;
    }
    return false;
}

function getSchoolName() {
    if (isSuperAdmin()) {
        return "SchoolOS";
    }
    return !empty($_SESSION['school_name']) ? htmlspecialchars($_SESSION['school_name']) : "SchoolOS";
}

function getShortName() {
    $name = getSchoolName();
    return (strlen($name) > 12) ? trim(substr($name, 0, 12)) : $name;
}

function getSchoolLogo() {
    if (isSuperAdmin() || empty($_SESSION['school_id']) || empty($_SESSION['school_logo'])) {
        return "/schoolos/assets/images/schoolos-logo.png?v=" . BRANDING_VERSION;
    }
    return "/schoolos/uploads/school_" . $_SESSION['school_id'] . "/logos/" . htmlspecialchars($_SESSION['school_logo']) . "?v=" . BRANDING_VERSION;
}

function getThemeColor() {
    if (isSuperAdmin()) {
        return "#2563eb";
    }
    return !empty($_SESSION['theme_color']) ? htmlspecialchars($_SESSION['theme_color']) : "#4f46e5";
}

function getFavicon() {
    if (isSuperAdmin() || empty($_SESSION['school_id']) || empty($_SESSION['school_logo'])) {
        return "/schoolos/assets/images/default-logo.png?v=" . BRANDING_VERSION;
    }
    return "/schoolos/uploads/school_" . $_SESSION['school_id'] . "/logos/" . htmlspecialchars($_SESSION['school_logo']) . "?v=" . BRANDING_VERSION;
}

function getManifestUrl($role = 'school-admin') {
    $schoolIdParam = isset($_SESSION['school_id']) ? "&school_id=" . urlencode($_SESSION['school_id']) : "";
    return "/schoolos/manifest.php?start=" . urlencode($role) . "&v=" . BRANDING_VERSION . $schoolIdParam;
}
?>
