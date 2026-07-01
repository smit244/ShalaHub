<?php
require_once $_SERVER['DOCUMENT_ROOT'] . '/schoolos/includes/security.php';
require_once __DIR__ . '/../config/database.php';
// require_once __DIR__ . '/../config/whatsapp.php'; // Optional for actual API integration (e.g. Meta Graph API)

if (!isset($_SESSION['admin_id'])) {
    header("Location: ../login.php");
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: whatsapp.php");
    exit;
}

$database = new Database();
$conn = $database->getConnection();

$message = $_POST['message'] ?? '';
$recipientType = $_POST['recipient_type'] ?? 'all';
$schoolIds = $_POST['school_ids'] ?? [];

if (empty($message)) {
    $_SESSION['error_msg'] = "Message body cannot be empty.";
    header("Location: whatsapp.php");
    exit;
}

$recipients = [];

try {
    if ($recipientType === 'all') {
        $stmt = $conn->query("SELECT phone, school_name FROM schools WHERE status = 'active' AND phone IS NOT NULL AND phone != ''");
        $recipients = $stmt->fetchAll(PDO::FETCH_ASSOC);
    } else {
        if (empty($schoolIds)) {
            $_SESSION['error_msg'] = "Please select at least one school.";
            header("Location: whatsapp.php");
            exit;
        }
        
        $placeholders = str_repeat('?,', count($schoolIds) - 1) . '?';
        $stmt = $conn->prepare("SELECT phone, school_name FROM schools WHERE id IN ($placeholders) AND phone IS NOT NULL AND phone != ''");
        $stmt->execute($schoolIds);
        $recipients = $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    if (count($recipients) === 0) {
        $_SESSION['error_msg'] = "No valid phone numbers found for the selected recipients.";
        header("Location: whatsapp.php");
        exit;
    }

    $successCount = 0;
    
    // Simulate API calls to WhatsApp Business API
    foreach ($recipients as $r) {
        $phone = $r['phone'];
        // TODO: Integrate actual cURL request to WhatsApp API here
        // if(send_whatsapp_api($phone, $message)) { $successCount++; }
        
        // Simulating success
        $successCount++;
    }

    $_SESSION['success_msg'] = "WhatsApp message successfully queued for $successCount recipient(s).";
    header("Location: whatsapp.php");
    exit;

} catch (PDOException $e) {
    $_SESSION['error_msg'] = "Database error: " . $e->getMessage();
    header("Location: whatsapp.php");
    exit;
}
?>
