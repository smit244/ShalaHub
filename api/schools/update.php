<?php
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Methods: PUT, OPTIONS");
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

if ($_SERVER['REQUEST_METHOD'] !== 'PUT') {
    ApiResponse::error("Method not allowed", [], 405);
}

$user = authenticate();
if ($user['role'] !== 'super_admin') {
    ApiResponse::error("Unauthorized access", [], 403);
}

$data = json_decode(file_get_contents("php://input"));
$validator = new Validator();

$rules = [
    'id' => 'required|numeric',
    'school_name' => 'required',
    'email' => 'required|email'
];

if (!$validator->validate($data, $rules)) {
    ApiResponse::error("Validation failed", $validator->getErrors(), 400);
}

$database = new Database();
$db = $database->getConnection();

$id = (int)$data->id;
$schoolName = Validator::sanitize($data->school_name);
$email = Validator::sanitize($data->email);
$phone = isset($data->phone) ? Validator::sanitize($data->phone) : null;
$address = isset($data->address) ? Validator::sanitize($data->address) : null;
$customDomain = isset($data->custom_domain) ? Validator::sanitize($data->custom_domain) : null;
$subdomain = isset($data->subdomain) ? Validator::sanitize($data->subdomain) : null;
$features = isset($data->features) ? Validator::sanitize($data->features) : null;
$themeColor = isset($data->theme_color) ? Validator::sanitize($data->theme_color) : null;

// Check if email is used by another school
$stmt = $db->prepare("SELECT id FROM schools WHERE email = :email AND id != :id LIMIT 1");
$stmt->execute(['email' => $email, 'id' => $id]);
if ($stmt->rowCount() > 0) {
    ApiResponse::error("Email already exists for another school.", [], 400);
}

try {
    $query = "UPDATE schools SET school_name = :school_name, email = :email, phone = :phone, address = :address, custom_domain = :custom_domain, subdomain = :subdomain, features = :features, theme_color = :theme_color WHERE id = :id";
    $stmt = $db->prepare($query);
    
    $stmt->bindParam(":id", $id);
    $stmt->bindParam(":school_name", $schoolName);
    $stmt->bindParam(":email", $email);
    $stmt->bindParam(":phone", $phone);
    $stmt->bindParam(":address", $address);
    $stmt->bindParam(":custom_domain", $customDomain);
    $stmt->bindParam(":subdomain", $subdomain);
    $stmt->bindParam(":features", $features);
    $stmt->bindParam(":theme_color", $themeColor);

    if ($stmt->execute()) {
        if ($stmt->rowCount() > 0) {
            ApiResponse::success("School updated successfully.");
        } else {
            ApiResponse::error("No changes made or school not found.", [], 404);
        }
    } else {
        ApiResponse::error("Failed to update school.", [], 500);
    }
} catch (Exception $e) {
    ApiResponse::error("Failed to update school: " . $e->getMessage(), [], 500);
}
?>
