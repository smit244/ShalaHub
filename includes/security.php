<?php
// security.php

// 1. Session Security Configuration
// Enforce strong session cookie parameters BEFORE starting the session.
$session_params = session_get_cookie_params();
session_set_cookie_params([
    'lifetime' => $session_params['lifetime'],
    'path' => '/',
    'domain' => $_SERVER['HTTP_HOST'],
    'secure' => isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on', // Only send over HTTPS if enabled
    'httponly' => true, // Prevent JavaScript access to session cookie
    'samesite' => 'Lax' // Mitigate CSRF attacks
]);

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
?>
