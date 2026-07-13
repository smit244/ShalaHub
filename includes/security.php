<?php
// security.php

// 1. Session Security Configuration
// Enforce strong session cookie parameters BEFORE starting the session.
$sessionLifetime = 315360000; // 10 years (Always keep login)
ini_set('session.gc_maxlifetime', $sessionLifetime);

// Get domain without port if any
$host_no_port = explode(':', $_SERVER['HTTP_HOST'])[0];

// Handle secure flag for reverse proxies (like Cloudflare, Load Balancers)
$is_secure = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on') || 
             (isset($_SERVER['HTTP_X_FORWARDED_PROTO']) && $_SERVER['HTTP_X_FORWARDED_PROTO'] === 'https');

session_set_cookie_params([
    'lifetime' => $sessionLifetime,
    'path' => '/',
    'domain' => '', // Always let browser handle domain to support IP addresses and ports natively
    'secure' => $is_secure, 
    'httponly' => true, 
    'samesite' => 'Lax' 
]);

// Define Application Secret for crypto/hashes
if (!defined('APP_SECRET')) {
    define('APP_SECRET', 'SCHOOLOS_SECURE_QR_VERIFY_2026_KEY_998234');
}

// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// 2. Security Headers
// Prevent Clickjacking
header("X-Frame-Options: SAMEORIGIN");
// Enable XSS Filtering in browser
header("X-XSS-Protection: 1; mode=block");
// Prevent MIME-sniffing
header("X-Content-Type-Options: nosniff");

// 5. Global POST Request CSRF Check 
// TEMPORARILY DISABLED: Enforcing this globally breaks many legacy forms and AJAX requests 
// that do not currently pass the 'csrf_token'. 
/*
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Exclude specific paths if needed, e.g., API endpoints or webhooks
    $excluded_paths = ['/api/webhook.php'];
    if (!in_array($_SERVER['PHP_SELF'], $excluded_paths)) {
        $csrf_token = $_POST['csrf_token'] ?? '';
        
        // If not in POST, check if it's in a JSON payload
        if (empty($csrf_token) && isset($_SERVER['CONTENT_TYPE']) && strpos($_SERVER['CONTENT_TYPE'], 'application/json') !== false) {
            $input = json_decode(file_get_contents('php://input'), true);
            $csrf_token = $input['csrf_token'] ?? '';
        }
        
        if (empty($csrf_token) || !verify_csrf_token($csrf_token)) {
            die("CSRF Token Validation Failed. Please go back, refresh the page and try again.");
        }
    }
}
*/

// 3. CSRF Token Management
function generate_csrf_token() {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function verify_csrf_token($token) {
    if (empty($_SESSION['csrf_token']) || empty($token)) {
        return false;
    }
    return hash_equals($_SESSION['csrf_token'], $token);
}

// Ensure token is generated for the current session
generate_csrf_token();

// 4. Global Input Sanitization Helpers
function sanitize_input($data) {
    if (is_array($data)) {
        foreach ($data as $key => $value) {
            $data[$key] = sanitize_input($value);
        }
        return $data;
    }
    $data = trim($data);
    $data = stripslashes($data);
    $data = htmlspecialchars($data, ENT_QUOTES, 'UTF-8');
    return $data;
}

// 5. Global SaaS Middleware
require_once __DIR__ . '/saas_middleware.php';

// Include Centralized SMTP Configuration globally
require_once __DIR__ . '/../Super admin/config/smtp.php';
?>
