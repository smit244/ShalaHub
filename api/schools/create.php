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

require_once '../config/database.php';
require_once '../config/auth_middleware.php';
require_once '../helpers/ApiResponse.php';
require_once '../helpers/Validator.php';
require_once '../helpers/ErrorHandler.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    ApiResponse::error("Method not allowed", [], 405);
}

$user = authenticate();
if ($user['role'] !== 'super_admin') {
    ApiResponse::error("Unauthorized access", [], 403);
}

$data = json_decode(file_get_contents("php://input"));
$validator = new Validator();

$rules = [
    'school_name' => 'required',
    'school_code' => 'required',
    'email' => 'required|email'
];

if (!$validator->validate($data, $rules)) {
    ApiResponse::error("Validation failed", $validator->getErrors(), 400);
}

$database = new Database();
$db = $database->getConnection();

$schoolName = Validator::sanitize($data->school_name);
$schoolCode = Validator::sanitize($data->school_code);
$email = Validator::sanitize($data->email);
$phone = isset($data->phone) ? Validator::sanitize($data->phone) : null;
$address = isset($data->address) ? Validator::sanitize($data->address) : null;
$customDomain = isset($data->custom_domain) ? Validator::sanitize($data->custom_domain) : null;
$subdomain = isset($data->subdomain) ? Validator::sanitize($data->subdomain) : null;
$features = isset($data->features) ? Validator::sanitize($data->features) : null;
$themeColor = isset($data->theme_color) ? Validator::sanitize($data->theme_color) : null;

// Check if school_code or email exists
$stmt = $db->prepare("SELECT id FROM schools WHERE school_code = :school_code OR email = :email LIMIT 1");
$stmt->execute(['school_code' => $schoolCode, 'email' => $email]);
if ($stmt->rowCount() > 0) {
    ApiResponse::error("School with this code or email already exists.", [], 400);
}

try {
    $query = "INSERT INTO schools (school_name, school_code, email, phone, address, custom_domain, subdomain, features, theme_color) 
              VALUES (:school_name, :school_code, :email, :phone, :address, :custom_domain, :subdomain, :features, :theme_color)";
    $stmt = $db->prepare($query);
    
    $stmt->bindParam(":school_name", $schoolName);
    $stmt->bindParam(":school_code", $schoolCode);
    $stmt->bindParam(":email", $email);
    $stmt->bindParam(":phone", $phone);
    $stmt->bindParam(":address", $address);
    $stmt->bindParam(":custom_domain", $customDomain);
    $stmt->bindParam(":subdomain", $subdomain);
    $stmt->bindParam(":features", $features);
    $stmt->bindParam(":theme_color", $themeColor);

    if ($stmt->execute()) {
        ApiResponse::success("School created successfully.", ["id" => $db->lastInsertId()], 201);
    } else {
        ApiResponse::error("Failed to create school.", [], 500);
    }
} catch (Exception $e) {
    ApiResponse::error("Failed to create school: " . $e->getMessage(), [], 500);
}
?>
