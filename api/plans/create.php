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
    'plan_name' => 'required',
    'billing_type' => 'required'
];

if (!$validator->validate($data, $rules)) {
    ApiResponse::error("Validation failed", $validator->getErrors(), 400);
}

$database = new Database();
$db = $database->getConnection();

$planName = Validator::sanitize($data->plan_name);
$billingType = Validator::sanitize($data->billing_type);
$schoolId = isset($data->school_id) ? (int)$data->school_id : null;
$monthlyPrice = isset($data->monthly_price) ? (float)$data->monthly_price : 0.00;
$yearlyPrice = isset($data->yearly_price) ? (float)$data->yearly_price : 0.00;
$perStudentPrice = isset($data->per_student_price) ? (float)$data->per_student_price : 0.00;
$perTeacherPrice = isset($data->per_teacher_price) ? (float)$data->per_teacher_price : 0.00;
$maxStudents = isset($data->max_students) ? (int)$data->max_students : null;
$maxTeachers = isset($data->max_teachers) ? (int)$data->max_teachers : null;
$extraStudentPrice = isset($data->extra_student_price) ? (float)$data->extra_student_price : 0.00;
$extraTeacherPrice = isset($data->extra_teacher_price) ? (float)$data->extra_teacher_price : 0.00;
$features = isset($data->features) ? Validator::sanitize($data->features) : null;
$status = isset($data->status) ? Validator::sanitize($data->status) : 'active';

try {
    $query = "INSERT INTO plans (school_id, plan_name, billing_type, monthly_price, yearly_price, per_student_price, per_teacher_price, max_students, max_teachers, extra_student_price, extra_teacher_price, features, status) 
              VALUES (:school_id, :plan_name, :billing_type, :monthly_price, :yearly_price, :per_student_price, :per_teacher_price, :max_students, :max_teachers, :extra_student_price, :extra_teacher_price, :features, :status)";
    $stmt = $db->prepare($query);
    
    $stmt->bindParam(":school_id", $schoolId);
    $stmt->bindParam(":plan_name", $planName);
    $stmt->bindParam(":billing_type", $billingType);
    $stmt->bindParam(":monthly_price", $monthlyPrice);
    $stmt->bindParam(":yearly_price", $yearlyPrice);
    $stmt->bindParam(":per_student_price", $perStudentPrice);
    $stmt->bindParam(":per_teacher_price", $perTeacherPrice);
    $stmt->bindParam(":max_students", $maxStudents);
    $stmt->bindParam(":max_teachers", $maxTeachers);
    $stmt->bindParam(":extra_student_price", $extraStudentPrice);
    $stmt->bindParam(":extra_teacher_price", $extraTeacherPrice);
    $stmt->bindParam(":features", $features);
    $stmt->bindParam(":status", $status);

    if ($stmt->execute()) {
        ApiResponse::success("Plan created successfully.", ["id" => $db->lastInsertId()], 201);
    } else {
        ApiResponse::error("Failed to create plan.", [], 500);
    }
} catch (Exception $e) {
    ApiResponse::error("Failed to create plan: " . $e->getMessage(), [], 500);
}
?>
