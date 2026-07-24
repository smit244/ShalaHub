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
    'school_id' => 'required|numeric',
    'plan_name' => 'required',
    'start_date' => 'required',
    'end_date' => 'required',
    'amount' => 'required'
];

if (!$validator->validate($data, $rules)) {
    ApiResponse::error("Validation failed", $validator->getErrors(), 400);
}

$database = new Database();
$db = $database->getConnection();

$schoolId = (int)$data->school_id;
$planName = Validator::sanitize($data->plan_name);
$studentCapacity = isset($data->student_capacity) ? (int)$data->student_capacity : 0;
$extraStudents = isset($data->extra_students) ? (int)$data->extra_students : 0;
$startDate = Validator::sanitize($data->start_date);
$endDate = Validator::sanitize($data->end_date);
$amount = (float)$data->amount;
$gatewayName = isset($data->gateway_name) ? Validator::sanitize($data->gateway_name) : 'offline';
$gatewaySubscriptionId = isset($data->gateway_subscription_id) ? Validator::sanitize($data->gateway_subscription_id) : null;
$status = isset($data->status) ? Validator::sanitize($data->status) : 'active';

try {
    $query = "INSERT INTO subscriptions (school_id, plan_name, student_capacity, extra_students, start_date, end_date, amount, gateway_name, gateway_subscription_id, status) 
              VALUES (:school_id, :plan_name, :student_capacity, :extra_students, :start_date, :end_date, :amount, :gateway_name, :gateway_subscription_id, :status)";
    $stmt = $db->prepare($query);
    
    $stmt->bindParam(":school_id", $schoolId);
    $stmt->bindParam(":plan_name", $planName);
    $stmt->bindParam(":student_capacity", $studentCapacity);
    $stmt->bindParam(":extra_students", $extraStudents);
    $stmt->bindParam(":start_date", $startDate);
    $stmt->bindParam(":end_date", $endDate);
    $stmt->bindParam(":amount", $amount);
    $stmt->bindParam(":gateway_name", $gatewayName);
    $stmt->bindParam(":gateway_subscription_id", $gatewaySubscriptionId);
    $stmt->bindParam(":status", $status);

    if ($stmt->execute()) {
        ApiResponse::success("Subscription created successfully.", ["id" => $db->lastInsertId()], 201);
    } else {
        ApiResponse::error("Failed to create subscription.", [], 500);
    }
} catch (Exception $e) {
    ApiResponse::error("Failed to create subscription: " . $e->getMessage(), [], 500);
}
?>
