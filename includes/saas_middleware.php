<?php
// saas_middleware.php
require_once $_SERVER['DOCUMENT_ROOT'] . '/schoolos/Super admin/config/database.php';

$database = new Database();
$conn = $database->getConnection();

$http_host = $_SERVER['HTTP_HOST'];
$is_super_admin_route = strpos(urldecode($_SERVER['REQUEST_URI']), '/Super admin/') !== false;

// Cache the SaaS check for 2 seconds to improve performance
$cache_key = 'saas_check_time';
$force_check = isset($_GET['school']) || isset($_GET['school_id']);
if ($force_check || !isset($_SESSION[$cache_key]) || time() - $_SESSION[$cache_key] > 2) {
    
    $host_no_port = explode(':', $http_host)[0];
    $is_main_domain = ($host_no_port === 'localhost' || $host_no_port === 'schoolos.com' || $host_no_port === 'www.schoolos.com' || $host_no_port === 'schoolos.mandaliyatechnologies.in' || filter_var($host_no_port, FILTER_VALIDATE_IP) || strpos($host_no_port, 'trycloudflare.com') !== false || strpos($host_no_port, 'ngrok-free.app') !== false);

    $school = null;

    // 0. Explicit School ID or Subdomain in URL
    if (isset($_GET['school'])) {
        try {
            $stmt = $conn->prepare("SELECT id, school_name, logo, theme_color, trial_ends_at, status, features, email, phone FROM schools WHERE subdomain = :subdomain AND status = 'active' LIMIT 1");
            $stmt->bindParam(':subdomain', $_GET['school']);
            $stmt->execute();
            $school = $stmt->fetch(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {}
    } elseif (isset($_GET['school_id'])) {
        try {
            $stmt = $conn->prepare("SELECT id, school_name, logo, theme_color, trial_ends_at, status, features, email, phone FROM schools WHERE id = :id AND status = 'active' LIMIT 1");
            $stmt->bindParam(':id', $_GET['school_id']);
            $stmt->execute();
            $school = $stmt->fetch(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {}
    }

    // 1. Detect Custom Domain (if not main domain)
    if (!$school && !$is_main_domain) {
        try {
            $stmt = $conn->prepare("SELECT id, school_name, logo, theme_color, trial_ends_at, status, features, email, phone FROM schools WHERE custom_domain = :domain AND status = 'active' LIMIT 1");
            $stmt->bindParam(':domain', $host_no_port);
            $stmt->execute();
            $school = $stmt->fetch(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {}

        // 1.5 Detect Subdomain if custom domain not found
        if (!$school) {
            $is_subdomain_format = false;
            $parsed_subdomain = null;
            
            if (preg_match('/^([a-zA-Z0-9\-]+)\.localhost$/i', $host_no_port, $matches)) {
                $is_subdomain_format = true;
                $parsed_subdomain = $matches[1];
            } elseif (preg_match('/^([a-zA-Z0-9\-]+)\.schoolos\.com$/i', $host_no_port, $matches)) {
                $is_subdomain_format = true;
                $parsed_subdomain = $matches[1];
            } elseif (preg_match('/^([a-zA-Z0-9\-]+)\.schoolos\.mandaliyatechnologies\.in$/i', $host_no_port, $matches)) {
                $is_subdomain_format = true;
                $parsed_subdomain = $matches[1];
            }

            if ($is_subdomain_format && $parsed_subdomain !== 'www') {
                try {
                    $stmt = $conn->prepare("SELECT id, school_name, logo, theme_color, trial_ends_at, status, features, email, phone FROM schools WHERE subdomain = :subdomain AND status = 'active' LIMIT 1");
                    $stmt->bindParam(':subdomain', $parsed_subdomain);
                    $stmt->execute();
                    $school = $stmt->fetch(PDO::FETCH_ASSOC);
                } catch (PDOException $e) {}
                
                if (!$school) {
                    http_response_code(404);
                    die("<!DOCTYPE html><html><head><title>School Not Found</title><style>body{font-family:sans-serif;text-align:center;padding:50px;background:#f8fafc;} .box{background:#fff;padding:40px;border-radius:10px;box-shadow:0 4px 6px rgba(0,0,0,0.1);max-width:500px;margin:auto;} h1{color:#e11d48;}</style></head><body><div class='box'><h1>404 - School Not Found</h1><p>The school domain <b>{$host_no_port}</b> does not exist or has been deactivated.</p></div></body></html>");
                }
            } else {
                // It's a custom domain that wasn't found in DB
                http_response_code(404);
                die("<!DOCTYPE html><html><head><title>Domain Not Found</title><style>body{font-family:sans-serif;text-align:center;padding:50px;background:#f8fafc;} .box{background:#fff;padding:40px;border-radius:10px;box-shadow:0 4px 6px rgba(0,0,0,0.1);max-width:500px;margin:auto;} h1{color:#e11d48;}</style></head><body><div class='box'><h1>404 - Domain Not Found</h1><p>This domain is not linked to any active school in SchoolOS.</p></div></body></html>");
            }
        }
    }

    // If custom domain matches, force school context in session (if not already set or different)
    if ($school) {
        $_SESSION['school_id'] = $school['id'];
        $_SESSION['school_name'] = $school['school_name'] ?? 'SchoolOS';
        $_SESSION['school_logo'] = $school['logo'];
        $_SESSION['theme_color'] = $school['theme_color'] ?? '#4f46e5';
        $_SESSION['trial_ends_at'] = $school['trial_ends_at'];
        $_SESSION['school_status'] = $school['status'];
        $all_possible_features = ['student_management', 'hr_payroll', 'exams', 'fees', 'digital_locker', 'homework', 'study_materials', 'attendance', 'timetable', 'communication', 'reports', 'teachers', 'office_executives', 'academics'];
        if ($school['features'] === null || $school['features'] === '') {
            $_SESSION['school_features'] = $all_possible_features;
        } else {
            $_SESSION['school_features'] = json_decode($school['features'], true) ?: [];
        }
        $_SESSION['school_email'] = $school['email'] ?? '';
        $_SESSION['school_phone'] = $school['phone'] ?? '';
    } else {
        // If no custom domain, check if we have a school_id in session and fetch theme
        if (isset($_SESSION['school_id'])) {
            try {
                $stmt = $conn->prepare("SELECT school_name, logo, theme_color, trial_ends_at, status, features, email, phone FROM schools WHERE id = :id LIMIT 1");
                $stmt->bindParam(':id', $_SESSION['school_id']);
                $stmt->execute();
                $s = $stmt->fetch(PDO::FETCH_ASSOC);
                if ($s) {
                    $_SESSION['school_name'] = $s['school_name'] ?? 'SchoolOS';
                    $_SESSION['school_logo'] = $s['logo'];
                    $_SESSION['theme_color'] = $s['theme_color'] ?? '#4e46e5ff';
                    $_SESSION['trial_ends_at'] = $s['trial_ends_at'];
                    $_SESSION['school_status'] = $s['status'];
                    $all_possible_features = ['student_management', 'hr_payroll', 'exams', 'fees', 'digital_locker', 'homework', 'study_materials', 'attendance', 'timetable', 'communication', 'reports', 'teachers', 'office_executives', 'academics'];
                    if ($s['features'] === null || $s['features'] === '') {
                        $_SESSION['school_features'] = $all_possible_features;
                    } else {
                        $_SESSION['school_features'] = json_decode($s['features'], true) ?: [];
                    }
                    $_SESSION['school_email'] = $s['email'] ?? '';
                    $_SESSION['school_phone'] = $s['phone'] ?? '';
                }
            } catch (PDOException $e) {}
        } else {
            // Default to the first active school for IP/localhost testing if no school is set
            if ($is_main_domain) {
                try {
                    $stmt = $conn->prepare("SELECT id, school_name, logo, theme_color, trial_ends_at, status, features, email, phone FROM schools WHERE status = 'active' ORDER BY id ASC LIMIT 1");
                    $stmt->execute();
                    $s = $stmt->fetch(PDO::FETCH_ASSOC);
                    if ($s) {
                        $_SESSION['school_id'] = $s['id'];
                        $_SESSION['school_name'] = $s['school_name'] ?? 'SchoolOS';
                        $_SESSION['school_logo'] = $s['logo'];
                        $_SESSION['theme_color'] = $s['theme_color'] ?? '#4f46e5';
                        $_SESSION['trial_ends_at'] = $s['trial_ends_at'];
                        $_SESSION['school_status'] = $s['status'];
                        $all_possible_features = ['student_management', 'hr_payroll', 'exams', 'fees', 'digital_locker', 'homework', 'study_materials', 'attendance', 'timetable', 'communication', 'reports', 'teachers', 'office_executives', 'academics'];
                        if ($s['features'] === null || $s['features'] === '') {
                            $_SESSION['school_features'] = $all_possible_features;
                        } else {
                            $_SESSION['school_features'] = json_decode($s['features'], true) ?: [];
                        }
                        $_SESSION['school_email'] = $s['email'] ?? '';
                        $_SESSION['school_phone'] = $s['phone'] ?? '';
                    }
                } catch (PDOException $e) {}
            }
            
            if (!isset($_SESSION['school_id'])) {
                $_SESSION['theme_color'] = '#4f46e5';
                $_SESSION['school_status'] = 'active'; // Default
                $_SESSION['school_features'] = [];
            }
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
    
    // Exception: Allow School Admin to access the billing page to pay!
    $is_billing_route = strpos($_SERVER['REQUEST_URI'], '/school-admin/subscription/') !== false;
    // Exception: Allow logout and login
    $is_auth_route = strpos($_SERVER['REQUEST_URI'], 'logout.php') !== false || 
                     strpos($_SERVER['REQUEST_URI'], 'login.php') !== false ||
                     strpos($_SERVER['REQUEST_URI'], 'AuthController.php') !== false;

    if (isset($_SESSION['school_status']) && $_SESSION['school_status'] !== 'active') {
        if (!$is_auth_route) {
            header("Location: /schoolos/account_suspended.php?reason=inactive");
            exit;
        }
    }

    if (!$is_billing_route && !$is_auth_route) {
        $trial_ends_at = $_SESSION['trial_ends_at'] ?? null;
        $is_trial_expired = false;
        
        if ($trial_ends_at && strtotime($trial_ends_at) < time()) {
            $is_trial_expired = true;
        }

        if ($is_trial_expired && empty($_SESSION['has_active_sub'])) {
            header("Location: /schoolos/account_suspended.php?reason=expired");
            exit;
        }
    }
}

// 3. Feature Enforcement Middleware
if (!function_exists('has_feature')) {
    function has_feature($feature_name) {
        // If not logged into a school context yet, allow UI to load
        if (!isset($_SESSION['school_id'])) {
            return true;
        }
        
        // If it's a completely un-fetched session, fallback to true. 
        if (!isset($_SESSION['school_features'])) {
            return true;
        }

        return in_array($feature_name, (array)$_SESSION['school_features']);
    }
}

// Intercept URLs for Disabled Features
if (!$is_super_admin_route && isset($_SESSION['school_id'])) {
    $uri = $_SERVER['REQUEST_URI'];
    
    $feature_routes = [
        '/academic-years/' => 'academics',
        '/classes/' => 'academics',
        '/subjects/' => 'academics',
        '/students/' => 'student_management',
        '/student-complaints/' => 'student_management',
        '/teachers/' => 'teachers',
        '/timetable/' => 'timetable',
        '/hr-payroll/' => 'hr_payroll',
        '/my-hr/' => 'hr_payroll',
        '/staff-attendance/' => 'hr_payroll',
        '/exams/' => 'exams',
        '/fees/' => 'fees',
        '/digital-locker/' => 'digital_locker',
        '/certificates/' => 'digital_locker',
        '/document-templates/' => 'digital_locker',
        '/documents/' => 'digital_locker',
        '/homework/' => 'homework',
        '/study-materials/' => 'study_materials',
        '/attendance/' => 'attendance',
        '/office-executives/' => 'office_executives',
        '/reports/' => 'reports',
        '/communication/' => 'communication'
    ];

    foreach ($feature_routes as $route => $feature_key) {
        if (strpos($uri, $route) !== false) {
            if (!has_feature($feature_key)) {
                // Feature is disabled, block access
                header("Location: /schoolos/locked_feature.php?feature=" . urlencode($feature_key));
                exit;
            }
            break; // Stop checking once we match a route
        }
    }
}
?>
