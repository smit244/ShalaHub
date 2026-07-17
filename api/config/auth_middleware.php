<?php
require_once __DIR__ . '/jwt.php';
require_once __DIR__ . '/response.php';
require_once __DIR__ . '/database.php';

function authenticate() {
    $headers = null;
    
    // Get Authorization header in different environments
    if (isset($_SERVER['Authorization'])) {
        $headers = trim($_SERVER["Authorization"]);
    } else if (isset($_SERVER['HTTP_AUTHORIZATION'])) {
        $headers = trim($_SERVER["HTTP_AUTHORIZATION"]);
    } elseif (function_exists('apache_request_headers')) {
        $requestHeaders = apache_request_headers();
        $requestHeaders = array_combine(array_map('ucwords', array_keys($requestHeaders)), array_values($requestHeaders));
        if (isset($requestHeaders['Authorization'])) {
            $headers = trim($requestHeaders['Authorization']);
        }
    }
    
    if (empty($headers)) {
        Response::json(["success" => false, "message" => "Authorization header missing"], 401);
    }
    
    $parts = explode(" ", $headers);
    if (count($parts) != 2 || strcasecmp($parts[0], 'Bearer') != 0) {
        Response::json(["success" => false, "message" => "Invalid Authorization header format. Use 'Bearer <token>'"], 401);
    }
    
    $token = $parts[1];
    $decoded = JWT::decode($token);
    
    if (!$decoded) {
        Response::json(["success" => false, "message" => "Invalid or signature mismatch token"], 401);
    }
    
    if (isset($decoded['exp']) && $decoded['exp'] < time()) {
        Response::json(["success" => false, "message" => "Token has expired"], 401);
    }
    
    if (!isset($decoded['data'])) {
        Response::json(["success" => false, "message" => "Invalid token payload"], 401);
    }
    
    return $decoded['data'];
}
?>
