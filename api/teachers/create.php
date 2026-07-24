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
if ($user['role'] !== 'admin' && $user['role'] !== 'school_admin' && $user['role'] !== 'super_admin') {
    ApiResponse::error("Unauthorized access", [], 403);
}

$data = json_decode(file_get_contents("php://input"));
$validator = new Validator();

$rules = [
    'first_name' => 'required',
    'last_name' => 'required',
    'email' => 'required|email',
    'employee_id' => 'required'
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
$employeeId = Validator::sanitize($data->employee_id);
$departmentId = isset($data->department_id) ? (int)$data->department_id : null;

// Check if teacher exists
$stmt = $db->prepare("SELECT id FROM teachers WHERE email = :email OR employee_id = :employee_id LIMIT 1");
$stmt->execute(['email' => $email, 'employee_id' => $employeeId]);
if ($stmt->rowCount() > 0) {
    ApiResponse::error("Teacher with this email or Employee ID already exists.", [], 400);
}

try {
    $db->beginTransaction();
    
    // Create user account first
    $password = password_hash('password123', PASSWORD_BCRYPT);
    $userStmt = $db->prepare("INSERT INTO users (name, email, password, role) VALUES (:name, :email, :password, 'teacher')");
    $userStmt->execute([
        'name' => $firstName . ' ' . $lastName,
        'email' => $email,
        'password' => $password
    ]);
    
    $userId = $db->lastInsertId();
    
    // Create teacher record
    $query = "INSERT INTO teachers (user_id, first_name, last_name, email, phone, employee_id, department_id) 
              VALUES (:user_id, :first_name, :last_name, :email, :phone, :employee_id, :department_id)";
    $stmt = $db->prepare($query);
    
    $stmt->bindParam(":user_id", $userId);
    $stmt->bindParam(":first_name", $firstName);
    $stmt->bindParam(":last_name", $lastName);
    $stmt->bindParam(":email", $email);
    $stmt->bindParam(":phone", $phone);
    $stmt->bindParam(":employee_id", $employeeId);
    $stmt->bindParam(":department_id", $departmentId);

    if ($stmt->execute()) {
        $db->commit();
        ApiResponse::success("Teacher created successfully.", ["id" => $db->lastInsertId()], 201);
    } else {
        $db->rollBack();
        ApiResponse::error("Failed to create teacher.", [], 500);
    }
} catch (Exception $e) {
    $db->rollBack();
    ApiResponse::error("Failed to create teacher: " . $e->getMessage(), [], 500);
}
?>
