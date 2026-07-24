<?php
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Methods: POST, OPTIONS");
header("Access-Control-Max-Age: 3600");
header("Access-Control-Allow-Headers: Content-Type, Access-Control-Allow-Headers, Authorization, X-Requested-With");

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

require_once '../config/response.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    Response::json(["success" => false, "message" => "Method not allowed"], 405);
}

$headers = apache_request_headers();
if (!isset($headers['Authorization'])) {
    Response::json(["success" => false, "message" => "Authorization header is missing"], 401);
}

// Since JWT is stateless, logout is typically handled on the client-side
// by deleting the token. We just return a success response here.
// If you want to invalidate tokens before they expire, you'd need to store blacklisted tokens in the database.

Response::json([
    "success" => true,
    "message" => "Logged out successfully. Please remove the token from the client."
], 200);
?>
