<?php
// saas_middleware.php
require_once $_SERVER['DOCUMENT_ROOT'] . '/shalahub/Super admin/config/database.php';

$database = new Database();
$conn = $database->getConnection();

$http_host = $_SERVER['HTTP_HOST'];
$is_super_admin_route = strpos(urldecode($_SERVER['REQUEST_URI']), '/Super admin/') !== false;

// Cache the SaaS check for 60 seconds to improve performance
if (!isset($_SESSION['saas_check_time']) || time() - $_SESSION['saas_check_time'] > 60) {
    
    // 1. Detect Custom Domain (if not localhost or main domain)
    $school = null;
    try {
        $stmt = $conn->prepare("SELECT * FROM schools WHERE custom_domain = :domain AND status = 'active' LIMIT 1");
        $stmt->bindParam(':domain', $http_host);
        $stmt->execute();
        $school = $stmt->fetch(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {}

    // If custom domain matches, force school context in session (if not already set or different)
    if ($school) {
        $_SESSION['school_id'] = $school['id'];
        $_SESSION['school_logo'] = $school['logo'];
        $_SESSION['theme_color'] = $school['theme_color'] ?? '#4f46e5';
        $_SESSION['trial_ends_at'] = $school['trial_ends_at'];
        $_SESSION['school_status'] = $school['status'];
    } else {
        // If no custom domain, check if we have a school_id in session and fetch theme
        if (isset($_SESSION['school_id'])) {
            try {
                $stmt = $conn->prepare("SELECT theme_color, trial_ends_at, status FROM schools WHERE id = :id LIMIT 1");
                $stmt->bindParam(':id', $_SESSION['school_id']);
                $stmt->execute();
                $s = $stmt->fetch(PDO::FETCH_ASSOC);
                if ($s) {
                    $_SESSION['theme_color'] = $s['theme_color'] ?? '#4f46e5';
                    $_SESSION['trial_ends_at'] = $s['trial_ends_at'];
                    $_SESSION['school_status'] = $s['status'];
                }
            } catch (PDOException $e) {}
        } else {
            $_SESSION['theme_color'] = '#4f46e5';
            $_SESSION['school_status'] = 'active'; // Default
        }
    }
    
    // Check Active Subscription
    if (isset($_SESSION['school_id'])) {
        $has_active_sub = false;
        try {
            $subStmt = $conn->prepare("SELECT id FROM subscriptions WHERE school_id = :sid AND status = 'active' AND end_date >= CURDATE() LIMIT 1");
            $subStmt->bindParam(':sid', $_SESSION['school_id']);
            $subStmt->execute();
            if ($subStmt->fetch()) {
                $has_active_sub = true;
            }
        } catch (PDOException $e) {}
        $_SESSION['has_active_sub'] = $has_active_sub;
    }
    
    $_SESSION['saas_check_time'] = time();
}

// 2. Trial & Subscription Enforcement
if (!$is_super_admin_route && isset($_SESSION['school_id'])) {
    
    if (isset($_SESSION['school_status']) && $_SESSION['school_status'] !== 'active') {
        header("Location: /shalahub/account_suspended.php?reason=inactive");
        exit;
    }
    
    // Exception: Allow School Admin to access the billing page to pay!
    $is_billing_route = strpos($_SERVER['REQUEST_URI'], '/school-admin/subscription/') !== false;
    // Exception: Allow logout and login
    $is_auth_route = strpos($_SERVER['REQUEST_URI'], 'logout.php') !== false || strpos($_SERVER['REQUEST_URI'], 'login.php') !== false;

    if (!$is_billing_route && !$is_auth_route) {
        $trial_ends_at = $_SESSION['trial_ends_at'] ?? null;
        $is_trial_expired = false;
        
        if ($trial_ends_at && strtotime($trial_ends_at) < time()) {
            $is_trial_expired = true;
        }

        if ($is_trial_expired && empty($_SESSION['has_active_sub'])) {
            header("Location: /shalahub/account_suspended.php?reason=expired");
            exit;
        }
    }
}
?>
