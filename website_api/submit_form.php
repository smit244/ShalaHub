<?php
require_once __DIR__ . '/../api/config/database.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(["status" => "error", "message" => "Method not allowed"]);
    exit;
}

$database = new Database();
$conn = $database->getConnection();

$school_id = $_POST['school_id'] ?? 0;
$name = trim($_POST['name'] ?? '');
$email = trim($_POST['email'] ?? '');
$phone = trim($_POST['phone'] ?? '');
$message = trim($_POST['message'] ?? '');
$source_page = trim($_POST['source_page'] ?? 'Contact Form');

if (empty($school_id) || empty($name) || empty($email) || empty($message)) {
    http_response_code(400);
    echo json_encode(["status" => "error", "message" => "Required fields are missing"]);
    exit;
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    http_response_code(400);
    echo json_encode(["status" => "error", "message" => "Invalid email format"]);
    exit;
}

try {
    $stmt = $conn->prepare("INSERT INTO website_leads (school_id, name, email, phone, message, source_page) VALUES (:sid, :name, :email, :phone, :msg, :src)");
    $stmt->execute([
        ':sid' => $school_id,
        ':name' => $name,
        ':email' => $email,
        ':phone' => $phone,
        ':msg' => $message,
        ':src' => $source_page
    ]);
    
    echo json_encode(["status" => "success", "message" => "Your message has been sent successfully!"]);
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(["status" => "error", "message" => "An error occurred while processing your request."]);
}
?>
