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
    'id' => 'required|numeric'
];

if (!$validator->validate($data, $rules)) {
    ApiResponse::error("Validation failed", $validator->getErrors(), 400);
}

$database = new Database();
$db = $database->getConnection();

$id = (int)$data->id;
$schoolId = isset($data->school_id) ? (int)$data->school_id : null;
$planName = isset($data->plan_name) ? Validator::sanitize($data->plan_name) : null;
$studentCapacity = isset($data->student_capacity) ? (int)$data->student_capacity : null;
$extraStudents = isset($data->extra_students) ? (int)$data->extra_students : null;
$startDate = isset($data->start_date) ? Validator::sanitize($data->start_date) : null;
$endDate = isset($data->end_date) ? Validator::sanitize($data->end_date) : null;
$amount = isset($data->amount) ? (float)$data->amount : null;
$gatewayName = isset($data->gateway_name) ? Validator::sanitize($data->gateway_name) : null;
$gatewaySubscriptionId = isset($data->gateway_subscription_id) ? Validator::sanitize($data->gateway_subscription_id) : null;
$status = isset($data->status) ? Validator::sanitize($data->status) : null;

try {
    // Dynamic update query building
    $updateFields = [];
    $params = [':id' => $id];
    
    if ($schoolId !== null) { $updateFields[] = "school_id = :school_id"; $params[':school_id'] = $schoolId; }
    if ($planName !== null) { $updateFields[] = "plan_name = :plan_name"; $params[':plan_name'] = $planName; }
    if ($studentCapacity !== null) { $updateFields[] = "student_capacity = :student_capacity"; $params[':student_capacity'] = $studentCapacity; }
    if ($extraStudents !== null) { $updateFields[] = "extra_students = :extra_students"; $params[':extra_students'] = $extraStudents; }
    if ($startDate !== null) { $updateFields[] = "start_date = :start_date"; $params[':start_date'] = $startDate; }
    if ($endDate !== null) { $updateFields[] = "end_date = :end_date"; $params[':end_date'] = $endDate; }
    if ($amount !== null) { $updateFields[] = "amount = :amount"; $params[':amount'] = $amount; }
    if ($gatewayName !== null) { $updateFields[] = "gateway_name = :gateway_name"; $params[':gateway_name'] = $gatewayName; }
    if ($gatewaySubscriptionId !== null) { $updateFields[] = "gateway_subscription_id = :gateway_subscription_id"; $params[':gateway_subscription_id'] = $gatewaySubscriptionId; }
    if ($status !== null) { $updateFields[] = "status = :status"; $params[':status'] = $status; }
    
    if (empty($updateFields)) {
        ApiResponse::error("No fields to update.", [], 400);
    }
    
    $query = "UPDATE subscriptions SET " . implode(", ", $updateFields) . " WHERE id = :id";
    $stmt = $db->prepare($query);
    
    if ($stmt->execute($params)) {
        if ($stmt->rowCount() > 0) {
            ApiResponse::success("Subscription updated successfully.");
        } else {
            ApiResponse::error("No changes made or subscription not found.", [], 404);
        }
    } else {
        ApiResponse::error("Failed to update subscription.", [], 500);
    }
} catch (Exception $e) {
    ApiResponse::error("Failed to update subscription: " . $e->getMessage(), [], 500);
}
?>
