<?php
// saas_middleware.php
require_once $_SERVER['DOCUMENT_ROOT'] . '/shalahub/Super admin/config/database.php';

$database = new Database();
$conn = $database->getConnection();

$http_host = $_SERVER['HTTP_HOST'];
$is_super_admin_route = strpos(urldecode($_SERVER['REQUEST_URI']), '/Super admin/') !== false;

// 1. Detect Custom Domain (if not localhost or main domain)
// Note: for local testing, we might not match custom domains, but logic is here.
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
                if ($s['status'] !== 'active' && !$is_super_admin_route) {
                    header("Location: /shalahub/account_suspended.php?reason=inactive");
                    exit;
                }
            }
        } catch (PDOException $e) {}
    } else {
        $_SESSION['theme_color'] = '#4f46e5';
    }
}

// 2. Trial & Subscription Enforcement
if (!$is_super_admin_route && isset($_SESSION['school_id'])) {
    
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

        if ($is_trial_expired) {
            // Check for active subscription
            $has_active_sub = false;
            try {
                $subStmt = $conn->prepare("SELECT id FROM subscriptions WHERE school_id = :sid AND status = 'active' AND end_date >= CURDATE() LIMIT 1");
                $subStmt->bindParam(':sid', $_SESSION['school_id']);
                $subStmt->execute();
                if ($subStmt->fetch()) {
                    $has_active_sub = true;
                }
            } catch (PDOException $e) {}

            if (!$has_active_sub) {
                // If school admin, let them see suspended page with link to billing.
                // If others, just suspended page.
                header("Location: /shalahub/account_suspended.php?reason=expired");
                exit;
            }
        }
    }
}
?>
