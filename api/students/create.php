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
if ($user['role'] !== 'admin' && $user['role'] !== 'school_admin' && $user['role'] !== 'office_executive' && $user['role'] !== 'super_admin') {
    ApiResponse::error("Unauthorized access", [], 403);
}

$data = json_decode(file_get_contents("php://input"));
$validator = new Validator();

$rules = [
    'first_name' => 'required',
    'last_name' => 'required',
    'email' => 'required|email',
    'roll_no' => 'required',
    'gr_number' => 'required',
    'class_id' => 'required|numeric',
    'section_id' => 'required|numeric'
];

if (!$validator->validate($data, $rules)) {
    ApiResponse::error("Validation failed", $validator->getErrors(), 400);
}

$database = new Database();
$db = $database->getConnection();

$firstName = Validator::sanitize($data->first_name);
$lastName = Validator::sanitize($data->last_name);
$email = Validator::sanitize($data->email);
$phone = isset($data->phone) ? Validator::sanitize($data->phone) : null;
$rollNo = Validator::sanitize($data->roll_no);
$grNumber = Validator::sanitize($data->gr_number);
$classId = (int) $data->class_id;
$sectionId = (int) $data->section_id;

// Check if student exists
$stmt = $db->prepare("SELECT id FROM students WHERE email = :email OR gr_number = :gr_number LIMIT 1");
$stmt->execute(['email' => $email, 'gr_number' => $grNumber]);
if ($stmt->rowCount() > 0) {
    ApiResponse::error("Student with this email or GR number already exists.", [], 400);
}

try {
    $db->beginTransaction();
    
    // Create user account first
    $password = password_hash('password123', PASSWORD_BCRYPT);
    $userStmt = $db->prepare("INSERT INTO users (name, email, password, role) VALUES (:name, :email, :password, 'student')");
    $userStmt->execute([
        'name' => $firstName . ' ' . $lastName,
        'email' => $email,
        'password' => $password
    ]);
    
    $userId = $db->lastInsertId();
    
    // Create student record
    $query = "INSERT INTO students (user_id, first_name, last_name, email, phone, roll_no, gr_number, class_id, section_id) 
              VALUES (:user_id, :first_name, :last_name, :email, :phone, :roll_no, :gr_number, :class_id, :section_id)";
    $stmt = $db->prepare($query);
    
    $stmt->bindParam(":user_id", $userId);
    $stmt->bindParam(":first_name", $firstName);
    $stmt->bindParam(":last_name", $lastName);
    $stmt->bindParam(":email", $email);
    $stmt->bindParam(":phone", $phone);
    $stmt->bindParam(":roll_no", $rollNo);
    $stmt->bindParam(":gr_number", $grNumber);
    $stmt->bindParam(":class_id", $classId);
    $stmt->bindParam(":section_id", $sectionId);

    if ($stmt->execute()) {
        $db->commit();
        ApiResponse::success("Student created successfully.", ["id" => $db->lastInsertId()], 201);
    } else {
        $db->rollBack();
        ApiResponse::error("Failed to create student.", [], 500);
    }
} catch (Exception $e) {
    $db->rollBack();
    ApiResponse::error("Failed to create student: " . $e->getMessage(), [], 500);
}
?>
