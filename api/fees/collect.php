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

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    ApiResponse::error("Method not allowed", [], 405);
}

$user = authenticate();
if ($user['role'] !== 'admin' && $user['role'] !== 'school_admin' && $user['role'] !== 'office_executive' && $user['role'] !== 'accountant' && $user['role'] !== 'super_admin') {
    ApiResponse::error("Unauthorized access", [], 403);
}

$data = json_decode(file_get_contents("php://input"));
$validator = new Validator();

$rules = [
    'student_id' => 'required|numeric',
    'fee_type' => 'required',
    'amount_paid' => 'required|numeric',
    'payment_method' => 'required'
];

if (!$validator->validate($data, $rules)) {
    ApiResponse::error("Validation failed", $validator->getErrors(), 400);
}

$db = (new Database())->getConnection();

$studentId = (int) $data->student_id;
$feeType = Validator::sanitize($data->fee_type);
$amountPaid = (float) $data->amount_paid;
$paymentMethod = Validator::sanitize($data->payment_method);
$transactionId = isset($data->transaction_id) ? Validator::sanitize($data->transaction_id) : 'TXN' . time() . rand(100, 999);
$remarks = isset($data->remarks) ? Validator::sanitize($data->remarks) : null;
$collectedBy = $user['id'];
$date = date('Y-m-d H:i:s');
$receiptNumber = 'REC' . time();

try {
    $db->beginTransaction();
    
    $query = "INSERT INTO fee_collections (student_id, fee_type, amount_paid, payment_method, transaction_id, collected_by, collection_date, receipt_number, remarks) 
              VALUES (:sid, :type, :amount, :method, :txnid, :cb, :date, :receipt, :remarks)";
    $stmt = $db->prepare($query);
    
    $stmt->execute([
        ':sid' => $studentId,
        ':type' => $feeType,
        ':amount' => $amountPaid,
        ':method' => $paymentMethod,
        ':txnid' => $transactionId,
        ':cb' => $collectedBy,
        ':date' => $date,
        ':receipt' => $receiptNumber,
        ':remarks' => $remarks
    ]);
    
    // In a real scenario, you'd update a 'fees' table to reduce pending amount.
    // Assuming simple log for now based on typical structure.
    
    $db->commit();
    ApiResponse::success("Fee collected successfully.", ["receipt_number" => $receiptNumber, "id" => $db->lastInsertId()], 201);
} catch (Exception $e) {
    $db->rollBack();
    ApiResponse::error("Failed to collect fee: " . $e->getMessage(), [], 500);
}
?>
